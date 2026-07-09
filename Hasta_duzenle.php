<?php
/**
 * hasta_duzenle.php
 * Hasta kendi bilgilerini düzenleyebilir.
 * Sadece hasta rolü ve sadece kendi bilgileri.
 */

session_start();

if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }

// Sadece hasta rolü bu sayfayı kullanabilir
if ($_SESSION['kullanici_rol'] !== 'hasta') {
    header('Location: index.php');
    exit;
}

require 'db.php';
require 'functions.php';

$hasta_id = $_SESSION['hasta_id'];
$hata     = '';
$basari   = '';

// Kendi bilgilerini çek
$hasta = hasta_bul($hasta_id);
if (!$hasta) { header('Location: logout.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telefon      = trim($_POST['telefon'] ?? '');
    $sikayet      = trim($_POST['sikayet'] ?? '');
    $dogum_tarihi = trim($_POST['dogum_tarihi'] ?? '');
    $cinsiyet     = trim($_POST['cinsiyet'] ?? '');
    $adres        = trim($_POST['adres'] ?? '');
    $kan_grubu    = trim($_POST['kan_grubu'] ?? '');

    if ($telefon === '') {
        $hata = 'Telefon zorunludur.';
    } else {
        $stmt = $pdo->prepare(
            'UPDATE hastalar SET telefon=:telefon, sikayet=:sikayet, dogum_tarihi=:dogum_tarihi,
             cinsiyet=:cinsiyet, adres=:adres, kan_grubu=:kan_grubu WHERE id=:id'
        );
        $stmt->execute([
            'telefon'      => $telefon,
            'sikayet'      => $sikayet,
            'dogum_tarihi' => $dogum_tarihi ?: null,
            'cinsiyet'     => $cinsiyet ?: null,
            'adres'        => $adres,
            'kan_grubu'    => $kan_grubu,
            'id'           => $hasta_id,
        ]);
        $basari = 'Bilgileriniz güncellendi.';
        $hasta  = hasta_bul($hasta_id); // güncel veriyi tekrar çek
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Bilgilerimi Düzenle</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="hasta_detay.php?id=<?= $hasta_id ?>" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="hasta_detay.php?id=<?= $hasta_id ?>">Profilim</a>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container" style="max-width:600px;">
        <a href="hasta_detay.php?id=<?= $hasta_id ?>" class="btn btn-outline-secondary btn-sm mb-3">← Profile Dön</a>

        <div class="bk-card">
            <div class="bk-card-header">✏️ Bilgilerimi Düzenle</div>
            <div class="bk-card-body">

                <?php if ($hata): ?>
                    <div class="alert alert-danger"><?= guvenli($hata) ?></div>
                <?php endif; ?>
                <?php if ($basari): ?>
                    <div class="alert alert-success"><?= guvenli($basari) ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Ad Soyad</label>
                        <input type="text" class="form-control" value="<?= guvenli($hasta['ad']) ?>" disabled>
                        <small class="text-muted">Ad değişikliği için klinikle iletişime geçin.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon *</label>
                        <input type="text" name="telefon" class="form-control"
                               value="<?= guvenli($hasta['telefon']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Doğum Tarihi</label>
                        <input type="date" name="dogum_tarihi" class="form-control"
                               value="<?= guvenli($hasta['dogum_tarihi'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cinsiyet</label>
                        <select name="cinsiyet" class="form-select">
                            <option value="">Seçin...</option>
                            <option value="Erkek"  <?= ($hasta['cinsiyet'] ?? '') === 'Erkek'  ? 'selected' : '' ?>>Erkek</option>
                            <option value="Kadın"  <?= ($hasta['cinsiyet'] ?? '') === 'Kadın'  ? 'selected' : '' ?>>Kadın</option>
                            <option value="Diğer"  <?= ($hasta['cinsiyet'] ?? '') === 'Diğer'  ? 'selected' : '' ?>>Diğer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kan Grubu</label>
                        <select name="kan_grubu" class="form-select">
                            <option value="">Seçin...</option>
                            <?php foreach (['A+','A-','B+','B-','AB+','AB-','0+','0-'] as $kg): ?>
                                <option value="<?= $kg ?>" <?= ($hasta['kan_grubu'] ?? '') === $kg ? 'selected' : '' ?>><?= $kg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adres</label>
                        <textarea name="adres" class="form-control" rows="2"><?= guvenli($hasta['adres'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Şikayet / Not</label>
                        <textarea name="sikayet" class="form-control" rows="2"><?= guvenli($hasta['sikayet'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Bilgileri Kaydet</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>