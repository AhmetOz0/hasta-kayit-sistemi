<?php
session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }

if ($_SESSION['kullanici_rol'] === 'hasta') {
    header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
    exit;
}

// Doktor rolü sadece kendi paneline gidebilir
if ($_SESSION['kullanici_rol'] === 'doktor') {
    header('Location: doktor_panel.php');
    exit;
}

require 'db.php';
require 'functions.php';

$hata   = '';
$basari = '';

// ---- SİLME ----
if (isset($_GET['sil'])) {
    // Doktoru sil, bağlı kullanıcı hesabını da sil
    $stmt = $pdo->prepare('DELETE FROM kullanicilar WHERE doktor_id = :id');
    $stmt->execute(['id' => $_GET['sil']]);
    $stmt = $pdo->prepare('DELETE FROM doktorlar WHERE id = :id');
    $stmt->execute(['id' => $_GET['sil']]);
    header('Location: doktorlar.php');
    exit;
}

// ---- DÜZENLEME ----
$duzenlenen = null;
if (isset($_GET['duzenle'])) {
    $stmt = $pdo->prepare('SELECT * FROM doktorlar WHERE id = :id');
    $stmt->execute(['id' => $_GET['duzenle']]);
    $duzenlenen = $stmt->fetch();
}

// ---- EKLEME / GÜNCELLEME ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = trim($_POST['id'] ?? '');
    $ad       = trim($_POST['ad'] ?? '');
    $uzmanlik = trim($_POST['uzmanlik'] ?? '');
    $telefon  = trim($_POST['telefon'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $sifre    = trim($_POST['sifre'] ?? '');

    if ($ad === '' || $uzmanlik === '' || $email === '') {
        $hata = 'Ad, uzmanlık ve email zorunludur.';
    } elseif ($id !== '') {
        // Güncelleme — sadece doktor bilgilerini güncelle
        $stmt = $pdo->prepare('UPDATE doktorlar SET ad=:ad, uzmanlik=:uzmanlik, telefon=:telefon, email=:email WHERE id=:id');
        $stmt->execute(['id'=>$id,'ad'=>$ad,'uzmanlik'=>$uzmanlik,'telefon'=>$telefon,'email'=>$email]);
        // Kullanıcı adını da güncelle
        $stmt = $pdo->prepare('UPDATE kullanicilar SET ad=:ad, email=:email WHERE doktor_id=:doktor_id');
        $stmt->execute(['ad'=>$ad,'email'=>$email,'doktor_id'=>$id]);
        $basari = 'Doktor bilgileri güncellendi.';
    } else {
        // Yeni doktor ekle
        if ($sifre === '' || strlen($sifre) < 6) {
            $hata = 'Yeni doktor için şifre zorunludur (en az 6 karakter).';
        } else {
            // Email kayıtlı mı?
            $stmt = $pdo->prepare('SELECT id FROM kullanicilar WHERE email = :email');
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $hata = 'Bu email adresi zaten kayıtlı.';
            } else {
                // 1) Doktorlar tablosuna ekle
                $stmt = $pdo->prepare('INSERT INTO doktorlar (ad, uzmanlik, telefon, email) VALUES (:ad, :uzmanlik, :telefon, :email)');
                $stmt->execute(['ad'=>$ad,'uzmanlik'=>$uzmanlik,'telefon'=>$telefon,'email'=>$email]);
                $yeni_doktor_id = $pdo->lastInsertId();

                // 2) Otomatik kullanıcı hesabı oluştur
                $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO kullanicilar (ad, email, sifre, rol, doktor_id) VALUES (:ad, :email, :sifre, "doktor", :doktor_id)');
                $stmt->execute(['ad'=>$ad,'email'=>$email,'sifre'=>$sifre_hash,'doktor_id'=>$yeni_doktor_id]);

                $basari = 'Doktor eklendi ve giriş hesabı otomatik oluşturuldu.';
            }
        }
    }
    $duzenlenen = null;
}

// Doktorları kullanıcı bilgileriyle birlikte çek
$doktorlar = $pdo->query(
    'SELECT d.*, k.email AS login_email
     FROM doktorlar d
     LEFT JOIN kullanicilar k ON k.doktor_id = d.id
     ORDER BY d.ad ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Doktorlar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="dashboard.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="index.php">Hastalar</a>
            <a href="doktorlar.php" class="active">Doktorlar</a>
            <a href="randevular.php">Randevular</a>
            <?php if ($_SESSION['kullanici_rol'] === 'admin'): ?>
                <a href="kullanicilar.php">Kullanıcılar</a>
            <?php endif; ?>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <!-- Sol: Form -->
            <div class="col-md-4">
                <div class="bk-card">
                    <div class="bk-card-header"><?= $duzenlenen ? '✏️ Doktor Düzenle' : '➕ Yeni Doktor Ekle' ?></div>
                    <div class="bk-card-body">
                        <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
                        <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

                        <form method="post" action="doktorlar.php">
                            <input type="hidden" name="id" value="<?= $duzenlenen ? guvenli($duzenlenen['id']) : '' ?>">

                            <div class="mb-3">
                                <label class="form-label">Ad Soyad *</label>
                                <input type="text" name="ad" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['ad']) : '' ?>"
                                       placeholder="Dr. Ahmet Yılmaz">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Uzmanlık *</label>
                                <input type="text" name="uzmanlik" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['uzmanlik']) : '' ?>"
                                       placeholder="Kardiyoloji">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Telefon</label>
                                <input type="text" name="telefon" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['telefon']) : '' ?>"
                                       placeholder="0555 123 45 67">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email * <small class="text-muted">(giriş için kullanılır)</small></label>
                                <input type="email" name="email" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['email']) : '' ?>"
                                       placeholder="doktor@klinik.com">
                            </div>
                            <?php if (!$duzenlenen): ?>
                            <div class="mb-3">
                                <label class="form-label">Şifre * <small class="text-muted">(en az 6 karakter)</small></label>
                                <input type="password" name="sifre" class="form-control" placeholder="••••••••">
                                <small class="text-muted">Doktor bu şifreyle sisteme giriş yapacak.</small>
                            </div>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-primary w-100"><?= $duzenlenen ? 'Güncelle' : 'Ekle' ?></button>
                            <?php if ($duzenlenen): ?>
                                <a href="doktorlar.php" class="btn btn-outline-secondary w-100 mt-2">İptal</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sağ: Liste -->
            <div class="col-md-8">
                <div class="bk-card">
                    <div class="bk-card-header">👨‍⚕️ Doktor Listesi (<?= count($doktorlar) ?>)</div>
                    <?php if (count($doktorlar) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz doktor eklenmemiş.</div>
                    <?php else: ?>
                        <table class="table bk-table mb-0">
                            <thead>
                                <tr><th>Ad Soyad</th><th>Uzmanlık</th><th>Telefon</th><th>Giriş Email</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($doktorlar as $d): ?>
                                    <tr>
                                        <td><?= guvenli($d['ad']) ?></td>
                                        <td><?= guvenli($d['uzmanlik']) ?></td>
                                        <td><?= guvenli($d['telefon']) ?></td>
                                        <td style="font-size:13px;"><?= guvenli($d['login_email'] ?? '—') ?></td>
                                        <td style="white-space:nowrap;">
                                            <a href="doktorlar.php?duzenle=<?= $d['id'] ?>" class="btn btn-warning btn-sm">Düzenle</a>
                                            <a href="doktorlar.php?sil=<?= $d['id'] ?>" class="btn btn-danger btn-sm"
                                               onclick="return confirm('Doktoru ve hesabını silmek istiyor musun?')">Sil</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>