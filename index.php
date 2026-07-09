<?php
session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }

// Hasta rolü bu sayfaya giremez
if ($_SESSION['kullanici_rol'] === 'hasta') {
    header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
    exit;
}
require 'functions.php';

$hata = '';
$basari = '';

if (isset($_GET['sil'])) {
    hasta_sil($_GET['sil']);
    header('Location: index.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = trim($_POST['id'] ?? '');
    $ad      = trim($_POST['ad'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $tarih   = trim($_POST['tarih'] ?? '');
    $sikayet = trim($_POST['sikayet'] ?? '');

    if ($ad === '' || $telefon === '' || $tarih === '') {
        $hata = 'Ad, telefon ve tarih zorunludur.';
    } elseif ($id !== '') {
        hasta_guncelle($id, $ad, $telefon, $tarih, $sikayet);
        $basari = 'Hasta bilgileri güncellendi.';
    } else {
        hasta_ekle($ad, $telefon, $tarih, $sikayet);
        $basari = 'Hasta başarıyla kaydedildi.';
    }
}

$duzenlenen = null;
if (isset($_GET['duzenle'])) {
    $duzenlenen = hasta_bul($_GET['duzenle']);
}

$hastalar = hastalari_getir();
$arama = trim($_GET['ara'] ?? '');

if ($arama !== '') {
    $arama_kucuk = mb_strtolower($arama, 'UTF-8');
    $hastalar = array_filter($hastalar, function ($h) use ($arama_kucuk) {
        $birlesik = mb_strtolower($h['ad'] . ' ' . $h['telefon'] . ' ' . $h['sikayet'], 'UTF-8');
        return str_contains($birlesik, $arama_kucuk);
    });
    $hastalar = array_values($hastalar);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Hastalar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="dashboard.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="index.php" class="active">Hastalar</a>
            <a href="doktorlar.php">Doktorlar</a>
            <a href="randevular.php">Randevular</a>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">
        <div class="row">

            <!-- Sol: Form -->
            <div class="col-md-4">
                <div class="bk-card">
                    <div class="bk-card-header"><?= $duzenlenen ? '✏️ Hasta Düzenle' : '➕ Yeni Hasta Ekle' ?></div>
                    <div class="bk-card-body">
                        <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
                        <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

                        <form method="post" action="index.php">
                            <input type="hidden" name="id" value="<?= $duzenlenen ? guvenli($duzenlenen['id']) : '' ?>">
                            <div class="mb-3">
                                <label class="form-label">Ad Soyad *</label>
                                <input type="text" name="ad" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['ad']) : '' ?>"
                                       placeholder="Ayşe Yılmaz">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Telefon *</label>
                                <input type="text" name="telefon" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['telefon']) : '' ?>"
                                       placeholder="0555 123 45 67">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Randevu Tarihi *</label>
                                <input type="date" name="tarih" class="form-control"
                                       value="<?= $duzenlenen ? guvenli($duzenlenen['tarih']) : '' ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şikayet / Not</label>
                                <textarea name="sikayet" class="form-control" rows="2"
                                          placeholder="Baş ağrısı..."><?= $duzenlenen ? guvenli($duzenlenen['sikayet']) : '' ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><?= $duzenlenen ? 'Güncelle' : 'Kaydet' ?></button>
                            <?php if ($duzenlenen): ?>
                                <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">İptal</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sağ: Liste -->
            <div class="col-md-8">
                <!-- Arama -->
                <form method="get" class="d-flex gap-2 mb-3">
                    <input type="text" name="ara" class="form-control"
                           placeholder="İsim, telefon veya şikayete göre ara..."
                           value="<?= guvenli($arama) ?>">
                    <button type="submit" class="btn btn-primary">Ara</button>
                    <?php if ($arama): ?>
                        <a href="index.php" class="btn btn-outline-secondary">Temizle</a>
                    <?php endif; ?>
                </form>

                <div class="bk-card">
                    <div class="bk-card-header">
                        👥 Kayıtlı Hastalar (<?= count($hastalar) ?>)
                        <?php if ($arama): ?>
                            <span class="text-muted" style="font-size:13px; font-weight:400;">— "<?= guvenli($arama) ?>" için sonuçlar</span>
                        <?php endif; ?>
                    </div>
                    <?php if (count($hastalar) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz hasta kaydı yok.</div>
                    <?php else: ?>
                        <table class="table bk-table mb-0">
                            <thead><tr><th>Ad Soyad</th><th>Telefon</th><th>Tarih</th><th>Şikayet</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($hastalar as $hasta): ?>
                                    <tr>
                                        <td>
                                            <a href="hasta_detay.php?id=<?= guvenli($hasta['id']) ?>" style="color:var(--primary)">
                                                <?= guvenli($hasta['ad']) ?>
                                            </a>
                                        </td>
                                        <td><?= guvenli($hasta['telefon']) ?></td>
                                        <td><?= guvenli($hasta['tarih']) ?></td>
                                        <td><?= guvenli($hasta['sikayet']) ?></td>
                                        <td style="white-space:nowrap;">
                                            <a href="index.php?duzenle=<?= guvenli($hasta['id']) ?>" class="btn btn-warning btn-sm">Düzenle</a>
                                            <a href="index.php?sil=<?= guvenli($hasta['id']) ?>" class="btn btn-danger btn-sm"
                                               onclick="return confirm('Bu hastayı silmek istiyor musun?')">Sil</a>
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