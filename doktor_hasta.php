<?php
/**
 * doktor_hasta.php
 * Doktorun bir hastanın tıbbi bilgilerini görüntülediği sayfa.
 * Sadece doktor rolü. Randevu alma vs. yok, sadece görüntüleme + muayene geçmişi.
 */

session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'doktor') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

$doktor_id = $_SESSION['doktor_id'] ?? null;
$hasta_id  = $_GET['id'] ?? null;
if (!$hasta_id) { header('Location: doktor_panel.php'); exit; }

$hasta = hasta_bul($hasta_id);
if (!$hasta) { header('Location: doktor_panel.php'); exit; }

// Bu hastanın bu doktorla randevusu var mı? (güvenlik — sadece kendi hastasını görsün)
$stmt = $pdo->prepare('SELECT COUNT(*) FROM randevular WHERE hasta_id = :h AND doktor_id = :d');
$stmt->execute(['h' => $hasta_id, 'd' => $doktor_id]);
if ($stmt->fetchColumn() == 0) {
    // Bu doktorun hastası değil
    header('Location: doktor_panel.php');
    exit;
}

// Bu hastanın bu doktorla olan randevuları
$stmt = $pdo->prepare(
    'SELECT * FROM randevular WHERE hasta_id = :h AND doktor_id = :d ORDER BY tarih DESC, saat DESC'
);
$stmt->execute(['h' => $hasta_id, 'd' => $doktor_id]);
$randevular = $stmt->fetchAll();

// Bu hastaya bu doktorun yazdığı muayene notları
$stmt = $pdo->prepare(
    'SELECT * FROM muayene_notlari WHERE hasta_id = :h AND doktor_id = :d ORDER BY olusturulma_tarihi DESC'
);
$stmt->execute(['h' => $hasta_id, 'd' => $doktor_id]);
$notlar = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — <?= guvenli($hasta['ad']) ?></title>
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

    <div class="container">
        <a href="doktor_panel.php" class="btn btn-outline-secondary btn-sm mb-3">← Panele Dön</a>

        <div class="row">
            <!-- Sol: Hasta bilgileri -->
            <div class="col-md-4">
                <div class="bk-card">
                    <div class="bk-card-body text-center">
                        <div style="width:80px;height:80px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:32px;color:#fff;">👤</div>
                        <h4><?= guvenli($hasta['ad']) ?></h4>
                        <?php if ($hasta['kan_grubu']): ?>
                            <span class="badge" style="background:var(--primary);"><?= guvenli($hasta['kan_grubu']) ?></span>
                        <?php endif; ?>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><small class="text-muted d-block">Telefon</small><?= guvenli($hasta['telefon']) ?></li>
                        <li class="list-group-item"><small class="text-muted d-block">Cinsiyet</small><?= guvenli($hasta['cinsiyet'] ?? '—') ?></li>
                        <li class="list-group-item"><small class="text-muted d-block">Doğum Tarihi</small><?= $hasta['dogum_tarihi'] ? guvenli($hasta['dogum_tarihi']) : '—' ?></li>
                        <li class="list-group-item"><small class="text-muted d-block">Adres</small><?= guvenli($hasta['adres'] ?? '—') ?></li>
                    </ul>
                </div>
            </div>

            <!-- Sağ -->
            <div class="col-md-8">
                <!-- Hastanın şikayeti -->
                <div class="bk-card mb-3">
                    <div class="bk-card-header">📋 Hasta Şikayeti</div>
                    <div class="bk-card-body">
                        <?php if ($hasta['sikayet']): ?>
                            <p class="mb-0"><?= guvenli($hasta['sikayet']) ?></p>
                        <?php else: ?>
                            <p class="text-muted mb-0">Şikayet notu yok.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Randevular + muayene notu yaz -->
                <div class="bk-card mb-3">
                    <div class="bk-card-header">📅 Randevular</div>
                    <table class="table bk-table mb-0">
                        <thead><tr><th>Tarih</th><th>Saat</th><th>Durum</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($randevular as $r): ?>
                                <tr>
                                    <td><?= guvenli($r['tarih']) ?></td>
                                    <td><?= guvenli($r['saat']) ?></td>
                                    <td>
                                        <?php $renk = match($r['durum']) { 'bekliyor'=>'warning','tamamlandi'=>'success','iptal'=>'danger',default=>'secondary' }; ?>
                                        <span class="badge bg-<?= $renk ?>"><?= guvenli($r['durum']) ?></span>
                                    </td>
                                    <td>
                                        <a href="muayene.php?randevu_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">📝 Muayene Notu</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Geçmiş muayene notları -->
                <div class="bk-card">
                    <div class="bk-card-header">🗒️ Geçmiş Muayene Notları</div>
                    <?php if (count($notlar) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz muayene notu yazılmamış.</div>
                    <?php else: ?>
                        <?php foreach ($notlar as $n): ?>
                            <div class="bk-card-body" style="border-bottom:1px solid #e5e7eb;">
                                <small class="text-muted"><?= guvenli($n['olusturulma_tarihi']) ?></small>
                                <?php if ($n['tani']): ?><p class="mb-1"><strong>🔍 Tanı:</strong> <?= guvenli($n['tani']) ?></p><?php endif; ?>
                                <?php if ($n['recete']): ?><p class="mb-1"><strong>💊 Reçete:</strong> <?= guvenli($n['recete']) ?></p><?php endif; ?>
                                <?php if ($n['notlar']): ?><p class="mb-0"><strong>📌 Notlar:</strong> <?= guvenli($n['notlar']) ?></p><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>