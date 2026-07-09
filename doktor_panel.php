<?php
/**
 * doktor_panel.php
 * Doktora özel panel — sadece doktor rolü görebilir.
 * Doktor kendi randevularını ve hastalarını görür.
 */

session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'doktor') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

// Doktorun kendi kaydını çek
$doktor_id = $_SESSION['doktor_id'] ?? null;

if (!$doktor_id) {
    // doktor_id session'da yoksa veritabanından çek
    $stmt = $pdo->prepare('SELECT doktor_id FROM kullanicilar WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['kullanici_id']]);
    $row = $stmt->fetch();
    $doktor_id = $row['doktor_id'] ?? null;
    $_SESSION['doktor_id'] = $doktor_id;
}

// Doktor bilgilerini çek
$doktor = null;
if ($doktor_id) {
    $stmt = $pdo->prepare('SELECT * FROM doktorlar WHERE id = :id');
    $stmt->execute(['id' => $doktor_id]);
    $doktor = $stmt->fetch();
}

$bugun = date('Y-m-d');

// Bugünkü randevular
$stmt = $pdo->prepare(
    'SELECT r.*, h.ad AS hasta_adi, h.telefon AS hasta_tel
     FROM randevular r
     JOIN hastalar h ON r.hasta_id = h.id
     WHERE r.doktor_id = :doktor_id AND r.tarih = :bugun
     ORDER BY r.saat ASC'
);
$stmt->execute(['doktor_id' => $doktor_id, 'bugun' => $bugun]);
$bugunki = $stmt->fetchAll();

// Tüm randevular
$stmt = $pdo->prepare(
    'SELECT r.*, h.ad AS hasta_adi, h.telefon AS hasta_tel
     FROM randevular r
     JOIN hastalar h ON r.hasta_id = h.id
     WHERE r.doktor_id = :doktor_id
     ORDER BY r.tarih DESC, r.saat ASC'
);
$stmt->execute(['doktor_id' => $doktor_id]);
$tum_randevular = $stmt->fetchAll();

// İstatistikler
$toplam     = count($tum_randevular);
$bekleyen   = count(array_filter($tum_randevular, fn($r) => $r['durum'] === 'bekliyor'));
$tamamlanan = count(array_filter($tum_randevular, fn($r) => $r['durum'] === 'tamamlandi'));

// Durum güncelleme
if (isset($_GET['durum'])) {
    $stmt = $pdo->prepare(
        'UPDATE randevular SET durum = :durum WHERE id = :id AND doktor_id = :doktor_id'
    );
    $stmt->execute(['durum' => $_GET['durum'], 'id' => $_GET['id'], 'doktor_id' => $doktor_id]);
    header('Location: doktor_panel.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Doktor Paneli</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="doktor_panel.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="doktor_panel.php" class="active">Panelim</a>
            <a href="musaitlik.php">Müsaitlik</a>
            <span class="user-info">👨‍⚕️ <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">

        <!-- Doktor bilgi kartı -->
        <?php if ($doktor): ?>
        <div class="bk-card mb-4">
            <div class="bk-card-body d-flex align-items-center gap-3">
                <div style="width:60px;height:60px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:24px;color:#fff;flex-shrink:0;">👨‍⚕️</div>
                <div>
                    <h5 class="mb-0"><?= guvenli($doktor['ad']) ?></h5>
                    <span class="text-muted"><?= guvenli($doktor['uzmanlik']) ?></span>
                    <?php if ($doktor['telefon']): ?>
                        <span class="text-muted ms-3">📞 <?= guvenli($doktor['telefon']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- İstatistikler -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-number"><?= count($bugunki) ?></div>
                    <div class="stat-label">Bugünkü Randevu</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-number"><?= $bekleyen ?></div>
                    <div class="stat-label">Bekleyen Randevu</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-number"><?= $tamamlanan ?></div>
                    <div class="stat-label">Tamamlanan</div>
                </div>
            </div>
        </div>

        <!-- Bugünkü randevular -->
        <div class="bk-card mb-4">
            <div class="bk-card-header">📅 Bugünkü Randevular — <?= date('d.m.Y') ?></div>
            <?php if (count($bugunki) === 0): ?>
                <div class="bk-card-body text-muted">Bugün için randevunuz bulunmuyor.</div>
            <?php else: ?>
                <table class="table bk-table mb-0">
                    <thead><tr><th>Saat</th><th>Hasta</th><th>Telefon</th><th>Durum</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($bugunki as $r): ?>
                            <tr>
                                <td><strong><?= guvenli($r['saat']) ?></strong></td>
                                <td>
                                    <a href="doktor_hasta.php?id=<?= $r['hasta_id'] ?>" style="color:var(--primary)">
                                        <?= guvenli($r['hasta_adi']) ?>
                                    </a>
                                </td>
                                <td><?= guvenli($r['hasta_tel']) ?></td>
                                <td>
                                    <?php $renk = match($r['durum']) { 'bekliyor'=>'warning','tamamlandi'=>'success','iptal'=>'danger',default=>'secondary' }; ?>
                                    <span class="badge bg-<?= $renk ?>"><?= guvenli($r['durum']) ?></span>
                                </td>
                                <td style="white-space:nowrap;">
                                    <?php if ($r['durum'] === 'bekliyor'): ?>
                                        <a href="doktor_panel.php?durum=tamamlandi&id=<?= $r['id'] ?>" class="btn btn-success btn-sm">✓ Tamamlandı</a>
                                        <a href="doktor_panel.php?durum=iptal&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✕ İptal</a>
                                    <?php endif; ?>
                                    <a href="muayene.php?randevu_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">📝 Muayene Notu</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Tüm randevular -->
        <div class="bk-card">
            <div class="bk-card-header">📋 Tüm Randevularım (<?= $toplam ?>)</div>
            <?php if (count($tum_randevular) === 0): ?>
                <div class="bk-card-body text-muted">Henüz randevunuz bulunmuyor.</div>
            <?php else: ?>
                <table class="table bk-table mb-0">
                    <thead><tr><th>Tarih</th><th>Saat</th><th>Hasta</th><th>Durum</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($tum_randevular as $r): ?>
                            <tr>
                                <td><?= guvenli($r['tarih']) ?></td>
                                <td><?= guvenli($r['saat']) ?></td>
                                <td>
                                    <a href="doktor_hasta.php?id=<?= $r['hasta_id'] ?>" style="color:var(--primary)">
                                        <?= guvenli($r['hasta_adi']) ?>
                                    </a>
                                </td>
                                <td>
                                    <?php $renk = match($r['durum']) { 'bekliyor'=>'warning','tamamlandi'=>'success','iptal'=>'danger',default=>'secondary' }; ?>
                                    <span class="badge bg-<?= $renk ?>"><?= guvenli($r['durum']) ?></span>
                                </td>
                                <td style="white-space:nowrap;">
                                    <?php if ($r['durum'] === 'bekliyor'): ?>
                                        <a href="doktor_panel.php?durum=tamamlandi&id=<?= $r['id'] ?>" class="btn btn-success btn-sm">✓</a>
                                        <a href="doktor_panel.php?durum=iptal&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✕</a>
                                    <?php endif; ?>
                                    <a href="muayene.php?randevu_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">📝</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</body>
</html>