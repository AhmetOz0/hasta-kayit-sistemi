<?php
session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'admin') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

$hata   = '';
$basari = '';

// ---- SİLME ----
if (isset($_GET['sil'])) {
    if ($_GET['sil'] == $_SESSION['kullanici_id']) {
        $hata = 'Kendi hesabınızı silemezsiniz.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM kullanicilar WHERE id = :id');
        $stmt->execute(['id' => $_GET['sil']]);
        header('Location: kullanicilar.php');
        exit;
    }
}

// ---- ROL GÜNCELLEME ----
if (isset($_GET['rol'])) {
    if ($_GET['id'] == $_SESSION['kullanici_id']) {
        $hata = 'Kendi rolünüzü değiştiremezsiniz.';
    } else {
        $stmt = $pdo->prepare('UPDATE kullanicilar SET rol = :rol WHERE id = :id');
        $stmt->execute(['rol' => $_GET['rol'], 'id' => $_GET['id']]);
        $basari = 'Kullanıcı rolü güncellendi.';
    }
}

// ---- YENİ PERSONEL EKLE (doktor veya resepsiyon) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad        = trim($_POST['ad'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $sifre     = trim($_POST['sifre'] ?? '');
    $rol       = trim($_POST['rol'] ?? '');
    $doktor_id = trim($_POST['doktor_id'] ?? '');

    if ($ad === '' || $email === '' || $sifre === '' || $rol === '') {
        $hata = 'Tüm alanlar zorunludur.';
    } elseif (!in_array($rol, ['doktor', 'resepsiyon', 'admin'])) {
        $hata = 'Geçersiz rol.';
    } elseif ($rol === 'doktor' && $doktor_id === '') {
        $hata = 'Doktor rolü için sistemdeki doktor kaydını seçin.';
    } elseif (strlen($sifre) < 6) {
        $hata = 'Şifre en az 6 karakter olmalıdır.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM kullanicilar WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $hata = 'Bu email zaten kayıtlı.';
        } else {
            $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO kullanicilar (ad, email, sifre, rol, doktor_id) 
                 VALUES (:ad, :email, :sifre, :rol, :doktor_id)'
            );
            $stmt->execute([
                'ad'        => $ad,
                'email'     => $email,
                'sifre'     => $sifre_hash,
                'rol'       => $rol,
                'doktor_id' => $doktor_id ?: null,
            ]);
            $basari = $rol . ' hesabı başarıyla oluşturuldu.';
        }
    }
}

// Tüm kullanıcıları çek
$kullanicilar = $pdo->query('SELECT * FROM kullanicilar ORDER BY rol ASC, ad ASC')->fetchAll();
// Doktorlar listesi (henüz hesabı olmayan)
$doktorlar = $pdo->query(
    'SELECT d.* FROM doktorlar d
     LEFT JOIN kullanicilar k ON k.doktor_id = d.id
     WHERE k.id IS NULL
     ORDER BY d.ad ASC'
)->fetchAll();

function rolRenk($rol) {
    return match($rol) {
        'admin'      => 'danger',
        'doktor'     => 'primary',
        'resepsiyon' => 'success',
        'hasta'      => 'secondary',
        default      => 'secondary'
    };
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Kullanıcı Yönetimi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="dashboard.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="index.php">Hastalar</a>
            <a href="doktorlar.php">Doktorlar</a>
            <a href="randevular.php">Randevular</a>
            <a href="kullanicilar.php" class="active">Kullanıcılar</a>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">

        <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
        <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

        <div class="row">
            <!-- Sol: Personel ekleme formu -->
            <div class="col-md-4">
                <div class="bk-card">
                    <div class="bk-card-header">➕ Yeni Personel Ekle</div>
                    <div class="bk-card-body">
                        <p class="text-muted" style="font-size:13px;">Doktor, resepsiyon veya admin hesabı oluşturun. Hasta hesapları kayıt sayfasından oluşturulur.</p>
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label">Ad Soyad *</label>
                                <input type="text" name="ad" class="form-control" placeholder="Dr. Ahmet Yılmaz">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" placeholder="ahmet@klinik.com">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şifre *</label>
                                <input type="password" name="sifre" class="form-control" placeholder="En az 6 karakter">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Rol *</label>
                                <select name="rol" class="form-select" id="rolSecim"
                                        onchange="document.getElementById('doktorAlan').style.display = this.value === 'doktor' ? 'block' : 'none'">
                                    <option value="">Seçin...</option>
                                    <option value="doktor">👨‍⚕️ Doktor</option>
                                    <option value="resepsiyon">🗂️ Resepsiyon</option>
                                    <option value="admin">⚙️ Admin</option>
                                </select>
                            </div>

                            <!-- Sadece doktor seçilince görünür -->
                            <div class="mb-3" id="doktorAlan" style="display:none;">
                                <label class="form-label">Doktor Kaydını Seç *</label>
                                <select name="doktor_id" class="form-select">
                                    <option value="">Doktor seçin...</option>
                                    <?php foreach ($doktorlar as $d): ?>
                                        <option value="<?= $d['id'] ?>">
                                            <?= guvenli($d['ad']) ?> — <?= guvenli($d['uzmanlik']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (count($doktorlar) === 0): ?>
                                    <small class="text-muted">Tüm doktorların zaten hesabı var veya önce <a href="doktorlar.php">Doktorlar</a> sayfasından doktor ekleyin.</small>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Hesap Oluştur</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sağ: Kullanıcı listesi -->
            <div class="col-md-8">
                <div class="bk-card">
                    <div class="bk-card-header">👥 Tüm Kullanıcılar (<?= count($kullanicilar) ?>)</div>
                    <table class="table bk-table mb-0">
                        <thead>
                            <tr><th>Ad Soyad</th><th>Email</th><th>Rol</th><th>Rol Değiştir</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kullanicilar as $k): ?>
                                <tr>
                                    <td>
                                        <?= guvenli($k['ad']) ?>
                                        <?php if ($k['id'] == $_SESSION['kullanici_id']): ?>
                                            <span class="badge bg-secondary" style="font-size:10px;">Sen</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:13px;"><?= guvenli($k['email']) ?></td>
                                    <td><span class="badge bg-<?= rolRenk($k['rol']) ?>"><?= guvenli($k['rol']) ?></span></td>
                                    <td>
                                        <?php if ($k['id'] != $_SESSION['kullanici_id'] && $k['rol'] !== 'hasta'): ?>
                                            <select class="form-select form-select-sm" style="width:auto;"
                                                    onchange="window.location='kullanicilar.php?rol='+this.value+'&id=<?= $k['id'] ?>'">
                                                <option value="resepsiyon" <?= $k['rol']==='resepsiyon'?'selected':'' ?>>Resepsiyon</option>
                                                <option value="doktor"     <?= $k['rol']==='doktor'    ?'selected':'' ?>>Doktor</option>
                                                <option value="admin"      <?= $k['rol']==='admin'     ?'selected':'' ?>>Admin</option>
                                            </select>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:13px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($k['id'] != $_SESSION['kullanici_id']): ?>
                                            <a href="kullanicilar.php?sil=<?= $k['id'] ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Silmek istiyor musun?')">Sil</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>