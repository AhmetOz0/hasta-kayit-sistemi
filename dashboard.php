<?php
session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }

if ($_SESSION['kullanici_rol'] === 'hasta') {
    header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
    exit;
}
require 'db.php';
require 'functions.php';

$toplam_hasta   = $pdo->query('SELECT COUNT(*) FROM hastalar')->fetchColumn();
$toplam_doktor  = $pdo->query('SELECT COUNT(*) FROM doktorlar')->fetchColumn();
$toplam_randevu = $pdo->query('SELECT COUNT(*) FROM randevular')->fetchColumn();
$bekleyen       = $pdo->query('SELECT COUNT(*) FROM randevular WHERE durum = "bekliyor"')->fetchColumn();

$bugun = date('Y-m-d');
$stmt  = $pdo->prepare(
    'SELECT r.*, h.ad AS hasta_adi, d.ad AS doktor_adi, d.uzmanlik
     FROM randevular r
     JOIN hastalar h  ON r.hasta_id  = h.id
     JOIN doktorlar d ON r.doktor_id = d.id
     WHERE r.tarih = :bugun ORDER BY r.saat ASC'
);
$stmt->execute(['bugun' => $bugun]);
$bugunki_randevular = $stmt->fetchAll();

$son_hastalar = $pdo->query('SELECT * FROM hastalar ORDER BY olusturulma_tarihi DESC LIMIT 5')->fetchAll();

function durumRenk($d) {
    return match($d) { 'bekliyor' => 'bekliyor', 'tamamlandi' => 'tamamlandi', 'iptal' => 'iptal', default => '' };
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="dashboard.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="index.php">Hastalar</a>
            <a href="doktorlar.php">Doktorlar</a>
            <a href="randevular.php">Randevular</a>
            <?php if ($_SESSION['kullanici_rol'] === 'admin'): ?>
                <a href="kullanicilar.php">Kullanıcılar</a>
            <?php endif; ?>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">
        <h5 class="mb-4">Hoş geldin, <?= guvenli($_SESSION['kullanici_ad']) ?>! 👋</h5>

        <!-- İstatistik kartları -->
        <div class="row mb-4">
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?= $toplam_hasta ?></div>
                    <div class="stat-label">Toplam Hasta</div>
                    <a href="index.php" class="stat-link">Hastaları Gör →</a>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">👨‍⚕️</div>
                    <div class="stat-number"><?= $toplam_doktor ?></div>
                    <div class="stat-label">Toplam Doktor</div>
                    <a href="doktorlar.php" class="stat-link">Doktorları Gör →</a>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-number"><?= $toplam_randevu ?></div>
                    <div class="stat-label">Toplam Randevu</div>
                    <a href="randevular.php" class="stat-link">Randevuları Gör →</a>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-number"><?= $bekleyen ?></div>
                    <div class="stat-label">Bekleyen Randevu</div>
                    <a href="randevular.php" class="stat-link">Görüntüle →</a>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Bugünkü randevular -->
            <div class="col-md-7">
                <div class="bk-card">
                    <div class="bk-card-header">📅 Bugünkü Randevular — <?= date('d.m.Y') ?></div>
                    <?php if (count($bugunki_randevular) === 0): ?>
                        <div class="bk-card-body text-muted">Bugün için randevu yok.</div>
                    <?php else: ?>
                        <table class="table bk-table mb-0">
                            <thead><tr><th>Saat</th><th>Hasta</th><th>Doktor</th><th>Durum</th></tr></thead>
                            <tbody>
                                <?php foreach ($bugunki_randevular as $r): ?>
                                    <tr>
                                        <td><?= guvenli($r['saat']) ?></td>
                                        <td><?= guvenli($r['hasta_adi']) ?></td>
                                        <td><?= guvenli($r['doktor_adi']) ?><br><small class="text-muted"><?= guvenli($r['uzmanlik']) ?></small></td>
                                        <td><span class="bk-badge badge-<?= durumRenk($r['durum']) ?>"><?= guvenli($r['durum']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Son hastalar -->
            <div class="col-md-5">
                <div class="bk-card">
                    <div class="bk-card-header">🆕 Son Eklenen Hastalar</div>
                    <?php if (count($son_hastalar) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz hasta eklenmemiş.</div>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($son_hastalar as $h): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="hasta_detay.php?id=<?= guvenli($h['id']) ?>" style="color:var(--primary)">
                                            <?= guvenli($h['ad']) ?>
                                        </a><br>
                                        <small class="text-muted"><?= guvenli($h['telefon']) ?></small>
                                    </div>
                                    <small class="text-muted"><?= guvenli($h['tarih']) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>