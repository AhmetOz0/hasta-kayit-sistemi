<?php
/**
 * muayene.php
 * Doktor bir randevuya muayene notu ve reçete yazar.
 * Sadece doktor rolü erişebilir.
 */

session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'doktor') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

$doktor_id = $_SESSION['doktor_id'] ?? null;
if (!$doktor_id) { header('Location: doktor_panel.php'); exit; }

$randevu_id = $_GET['randevu_id'] ?? null;
if (!$randevu_id) { header('Location: doktor_panel.php'); exit; }

// Randevuyu çek — bu doktora ait mi kontrol et
$stmt = $pdo->prepare(
    'SELECT r.*, h.ad AS hasta_adi, h.id AS hasta_id
     FROM randevular r
     JOIN hastalar h ON r.hasta_id = h.id
     WHERE r.id = :id AND r.doktor_id = :doktor_id'
);
$stmt->execute(['id' => $randevu_id, 'doktor_id' => $doktor_id]);
$randevu = $stmt->fetch();

if (!$randevu) { header('Location: doktor_panel.php'); exit; }

// Daha önce not yazılmış mı?
$stmt = $pdo->prepare('SELECT * FROM muayene_notlari WHERE randevu_id = :randevu_id');
$stmt->execute(['randevu_id' => $randevu_id]);
$mevcut_not = $stmt->fetch();

$hata   = '';
$basari = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tani   = trim($_POST['tani'] ?? '');
    $recete = trim($_POST['recete'] ?? '');
    $notlar = trim($_POST['notlar'] ?? '');

    if ($mevcut_not) {
        // Güncelle
        $stmt = $pdo->prepare(
            'UPDATE muayene_notlari SET tani=:tani, recete=:recete, notlar=:notlar WHERE id=:id'
        );
        $stmt->execute(['tani'=>$tani, 'recete'=>$recete, 'notlar'=>$notlar, 'id'=>$mevcut_not['id']]);
    } else {
        // Yeni ekle
        $stmt = $pdo->prepare(
            'INSERT INTO muayene_notlari (randevu_id, hasta_id, doktor_id, tani, recete, notlar)
             VALUES (:randevu_id, :hasta_id, :doktor_id, :tani, :recete, :notlar)'
        );
        $stmt->execute([
            'randevu_id' => $randevu_id,
            'hasta_id'   => $randevu['hasta_id'],
            'doktor_id'  => $doktor_id,
            'tani'       => $tani,
            'recete'     => $recete,
            'notlar'     => $notlar,
        ]);
    }

    // Randevuyu tamamlandı yap
    $stmt = $pdo->prepare('UPDATE randevular SET durum="tamamlandi" WHERE id=:id');
    $stmt->execute(['id' => $randevu_id]);

    $basari = 'Muayene notu kaydedildi.';

    // Güncel notu tekrar çek
    $stmt = $pdo->prepare('SELECT * FROM muayene_notlari WHERE randevu_id = :randevu_id');
    $stmt->execute(['randevu_id' => $randevu_id]);
    $mevcut_not = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Muayene Notu</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="doktor_panel.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="doktor_panel.php">Panelim</a>
            <span class="user-info">👨‍⚕️ <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container" style="max-width:700px;">
        <a href="doktor_panel.php" class="btn btn-outline-secondary btn-sm mb-3">← Panele Dön</a>

        <!-- Randevu bilgisi -->
        <div class="bk-card mb-4">
            <div class="bk-card-header">📋 Randevu Bilgisi</div>
            <div class="bk-card-body">
                <div class="row">
                    <div class="col-md-4">
                        <small class="text-muted d-block">Hasta</small>
                        <strong>
                            <a href="hasta_detay.php?id=<?= $randevu['hasta_id'] ?>" style="color:var(--primary)">
                                <?= guvenli($randevu['hasta_adi']) ?>
                            </a>
                        </strong>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">Tarih / Saat</small>
                        <strong><?= guvenli($randevu['tarih']) ?> — <?= guvenli($randevu['saat']) ?></strong>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">Durum</small>
                        <?php $renk = match($randevu['durum']) { 'bekliyor'=>'warning','tamamlandi'=>'success','iptal'=>'danger',default=>'secondary' }; ?>
                        <span class="badge bg-<?= $renk ?>"><?= guvenli($randevu['durum']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Muayene notu formu -->
        <div class="bk-card">
            <div class="bk-card-header">
                📝 <?= $mevcut_not ? 'Muayene Notunu Güncelle' : 'Muayene Notu Yaz' ?>
            </div>
            <div class="bk-card-body">

                <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
                <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">🔍 Tanı</label>
                        <textarea name="tani" class="form-control" rows="3"
                                  placeholder="Hastanın tanısını girin..."><?= $mevcut_not ? guvenli($mevcut_not['tani']) : '' ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">💊 Reçete / İlaçlar</label>
                        <textarea name="recete" class="form-control" rows="4"
                                  placeholder="Yazılan ilaçlar, dozaj ve kullanım talimatları..."><?= $mevcut_not ? guvenli($mevcut_not['recete']) : '' ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">📌 Ek Notlar</label>
                        <textarea name="notlar" class="form-control" rows="3"
                                  placeholder="Kontrol tarihi, öneriler, uyarılar..."><?= $mevcut_not ? guvenli($mevcut_not['notlar']) : '' ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <?= $mevcut_not ? '💾 Güncelle' : '💾 Kaydet' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>