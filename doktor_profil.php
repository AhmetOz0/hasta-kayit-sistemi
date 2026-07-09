<?php
/**
 * doktor_profil.php
 * Herkese açık doktor profil sayfası.
 * Hasta buradan doktoru inceleyip randevu alabilir.
 */

session_start();
require 'db.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: doktorlar_liste.php'); exit; }

// Doktor bilgilerini çek
$stmt = $pdo->prepare('SELECT * FROM doktorlar WHERE id = :id');
$stmt->execute(['id' => $id]);
$doktor = $stmt->fetch();
if (!$doktor) { header('Location: doktorlar_liste.php'); exit; }

// Doktorun müsaitliklerini çek
$stmt = $pdo->prepare(
    'SELECT * FROM doktor_musaitlik WHERE doktor_id = :id 
     ORDER BY FIELD(gun,"Pazartesi","Salı","Çarşamba","Perşembe","Cuma","Cumartesi","Pazar")'
);
$stmt->execute(['id' => $id]);
$musaitlikler = $stmt->fetchAll();

// Yorumları çek
$stmt = $pdo->prepare(
    'SELECT y.*, h.ad AS hasta_adi FROM yorumlar y
     JOIN hastalar h ON y.hasta_id = h.id
     WHERE y.doktor_id = :id AND y.gorunum = 1
     ORDER BY y.olusturulma_tarihi DESC'
);
$stmt->execute(['id' => $id]);
$yorumlar = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — <?= htmlspecialchars($doktor['ad']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php
$aktif_sayfa = 'doktorlar';
require 'navbar.php';
?>

    <div class="container" style="max-width:900px;">

        <!-- Doktor profil kartı -->
        <div class="bk-card mb-4">
            <div class="bk-card-body">
                <div class="row align-items-center g-4">
                    <div class="col-md-2 text-center">
                        <div style="width:90px;height:90px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:40px;margin:0 auto;">
                            👨‍⚕️
                        </div>
                    </div>
                    <div class="col-md-7">
                        <h3 class="mb-1"><?= htmlspecialchars($doktor['ad']) ?></h3>
                        <p class="text-muted mb-2">
                            <span style="background:var(--primary-light);color:var(--primary);padding:3px 12px;border-radius:20px;font-size:13px;font-weight:600;">
                                <?= htmlspecialchars($doktor['uzmanlik']) ?>
                            </span>
                        </p>
                        <?php if ($doktor['deneyim_yil']): ?>
                            <p class="text-muted mb-1" style="font-size:13px;">⏱️ <?= $doktor['deneyim_yil'] ?> yıl deneyim</p>
                        <?php endif; ?>
                        <?php if ($doktor['telefon']): ?>
                            <p class="text-muted mb-0" style="font-size:13px;">📞 <?= htmlspecialchars($doktor['telefon']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3 text-center">
                        <!-- Puan -->
                        <div style="font-size:36px;font-weight:800;color:var(--primary);">
                            <?= number_format($doktor['puan'], 1) ?>
                        </div>
                        <div style="color:#f59e0b;font-size:18px;">
                            <?php
                            $puan = round($doktor['puan']);
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $puan ? '★' : '☆';
                            }
                            ?>
                        </div>
                        <div style="font-size:12px;color:#64748b;"><?= $doktor['yorum_sayisi'] ?> değerlendirme</div>

                        <?php if (isset($_SESSION['kullanici_id']) && $_SESSION['kullanici_rol'] === 'hasta'): ?>
                            <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="btn btn-primary w-100 mt-3">Randevu Al</a>
                        <?php elseif (!isset($_SESSION['kullanici_id'])): ?>
                            <a href="kayit.php" class="btn btn-primary w-100 mt-3">Randevu Al</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Sol -->
            <div class="col-md-4">
                <!-- Biyografi -->
                <?php if ($doktor['biyografi']): ?>
                <div class="bk-card mb-4">
                    <div class="bk-card-header">👨‍⚕️ Hakkında</div>
                    <div class="bk-card-body">
                        <p style="font-size:13px;color:#475569;line-height:1.7;margin:0;">
                            <?= nl2br(htmlspecialchars($doktor['biyografi'])) ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Müsaitlik -->
                <div class="bk-card">
                    <div class="bk-card-header">📅 Çalışma Saatleri</div>
                    <?php if (count($musaitlikler) === 0): ?>
                        <div class="bk-card-body text-muted" style="font-size:13px;">Müsaitlik bilgisi girilmemiş.</div>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($musaitlikler as $m): ?>
                                <li class="list-group-item d-flex justify-content-between" style="font-size:13px;">
                                    <strong><?= htmlspecialchars($m['gun']) ?></strong>
                                    <span style="color:var(--primary);"><?= substr($m['baslangic'],0,5) ?> – <?= substr($m['bitis'],0,5) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sağ: Yorumlar -->
            <div class="col-md-8">
                <div class="bk-card">
                    <div class="bk-card-header">⭐ Hasta Değerlendirmeleri (<?= count($yorumlar) ?>)</div>
                    <?php if (count($yorumlar) === 0): ?>
                        <div class="bk-card-body text-muted" style="font-size:13px;">Henüz değerlendirme yapılmamış.</div>
                    <?php else: ?>
                        <?php foreach ($yorumlar as $y): ?>
                            <div class="bk-card-body" style="border-bottom:1px solid #f1f5f9;">
                                <div class="d-flex justify-content-between mb-1">
                                    <strong style="font-size:13px;">
                                        <?= htmlspecialchars(substr($y['hasta_adi'], 0, 1)) ?>*** 
                                    </strong>
                                    <span style="color:#f59e0b;">
                                        <?php for ($i = 1; $i <= 5; $i++) echo $i <= $y['puan'] ? '★' : '☆'; ?>
                                    </span>
                                </div>
                                <?php if ($y['yorum']): ?>
                                    <p style="font-size:13px;color:#475569;margin:0;"><?= htmlspecialchars($y['yorum']) ?></p>
                                <?php endif; ?>
                                <small style="color:#94a3b8;"><?= htmlspecialchars($y['olusturulma_tarihi']) ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>