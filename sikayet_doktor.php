<?php
/**
 * sikayet_doktor.php
 * Hasta şikayetini girer, sistem uygun doktorları önerir.
 */

session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'hasta') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

// Tüm şikayetleri çek
$sikayetler = $pdo->query('SELECT DISTINCT sikayet FROM sikayet_uzmanlik ORDER BY sikayet ASC')->fetchAll(PDO::FETCH_COLUMN);

$arama      = trim($_GET['sikayet'] ?? '');
$uzmanliklar = [];
$doktorlar  = [];

if ($arama !== '') {
    // Şikayete uygun uzmanlıkları bul
    $stmt = $pdo->prepare(
        'SELECT DISTINCT uzmanlik FROM sikayet_uzmanlik 
         WHERE sikayet LIKE :s'
    );
    $stmt->execute(['s' => '%' . $arama . '%']);
    $uzmanliklar = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // O uzmanlıklardaki doktorları getir
    if (count($uzmanliklar) > 0) {
        $placeholders = implode(',', array_fill(0, count($uzmanliklar), '?'));
        $stmt = $pdo->prepare(
            "SELECT * FROM doktorlar WHERE uzmanlik IN ($placeholders) ORDER BY puan DESC"
        );
        $stmt->execute($uzmanliklar);
        $doktorlar = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Şikayetime Göre Doktor</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .sikayet-btn {
            display: inline-block;
            padding: 8px 16px;
            margin: 4px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #475569;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
        }
        .sikayet-btn:hover, .sikayet-btn.active {
            background: #0ea5e9;
            border-color: #0ea5e9;
            color: #fff;
        }
        .doktor-oneri-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .doktor-oneri-card:hover {
            border-color: #bae6fd;
            box-shadow: 0 4px 16px rgba(14,165,233,0.1);
            transform: translateY(-2px);
            color: inherit;
        }
    </style>
</head>
<body>
    <nav class="bk-navbar">
        <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>">Profilim</a>
            <a href="sikayet_doktor.php" class="active">Doktor Bul</a>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container" style="max-width:900px;">

        <div class="bk-card mb-4">
            <div class="bk-card-header">🔍 Şikayetime Göre Doktor Bul</div>
            <div class="bk-card-body">
                <p class="text-muted mb-3" style="font-size:13px;">Şikayetinizi seçin veya arama kutusuna yazın, size uygun uzman doktorları listeleyelim.</p>

                <!-- Arama formu -->
                <form method="get" class="d-flex gap-2 mb-4">
                    <input type="text" name="sikayet" class="form-control"
                           placeholder="Şikayetinizi yazın (örn: baş ağrısı, karın ağrısı...)"
                           value="<?= guvenli($arama) ?>">
                    <button type="submit" class="btn btn-primary" style="white-space:nowrap;">Doktor Bul</button>
                    <?php if ($arama): ?>
                        <a href="sikayet_doktor.php" class="btn btn-outline-secondary" style="white-space:nowrap;">Temizle</a>
                    <?php endif; ?>
                </form>

                <!-- Hazır şikayet butonları -->
                <div>
                    <p style="font-size:12px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:10px;">Sık Şikayetler</p>
                    <?php foreach ($sikayetler as $s): ?>
                        <a href="sikayet_doktor.php?sikayet=<?= urlencode($s) ?>"
                           class="sikayet-btn <?= $arama === $s ? 'active' : '' ?>">
                            <?= guvenli($s) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Sonuçlar -->
        <?php if ($arama !== ''): ?>
            <?php if (count($uzmanliklar) > 0): ?>
                <!-- Önerilen uzmanlıklar -->
                <div class="mb-3">
                    <p style="font-size:13px;color:#64748b;">
                        "<strong><?= guvenli($arama) ?></strong>" şikayeti için önerilen uzmanlık:
                        <?php foreach ($uzmanliklar as $u): ?>
                            <span style="background:#e0f2fe;color:#0284c7;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:600;margin:0 3px;">
                                <?= guvenli($u) ?>
                            </span>
                        <?php endforeach; ?>
                    </p>
                </div>

                <?php if (count($doktorlar) > 0): ?>
                    <div class="row g-3">
                        <?php foreach ($doktorlar as $d): ?>
                            <div class="col-md-4">
                                <a href="doktor_profil.php?id=<?= $d['id'] ?>" class="doktor-oneri-card">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <div style="width:50px;height:50px;background:#e0f2fe;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">
                                            👨‍⚕️
                                        </div>
                                        <div>
                                            <strong style="font-size:14px;"><?= guvenli($d['ad']) ?></strong><br>
                                            <span style="background:#e0f2fe;color:#0284c7;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">
                                                <?= guvenli($d['uzmanlik']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if ($d['deneyim_yil']): ?>
                                        <p class="text-muted mb-1" style="font-size:12px;">⏱️ <?= $d['deneyim_yil'] ?> yıl deneyim</p>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <span style="color:#f59e0b;font-size:14px;">
                                            <?php $p = round($d['puan']); for ($i=1;$i<=5;$i++) echo $i<=$p?'★':'☆'; ?>
                                            <span style="color:#64748b;font-size:12px;">(<?= $d['yorum_sayisi'] ?>)</span>
                                        </span>
                                        <span style="background:#0ea5e9;color:#fff;padding:4px 12px;border-radius:8px;font-size:12px;">
                                            Randevu Al →
                                        </span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bk-card">
                        <div class="bk-card-body text-center text-muted">
                            <p style="font-size:32px;">😔</p>
                            <p>Bu uzmanlık alanında henüz kayıtlı doktor bulunmuyor.</p>
                            <a href="doktorlar_liste.php" class="btn btn-primary">Tüm Doktorları Gör</a>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="bk-card">
                    <div class="bk-card-body text-center text-muted">
                        <p style="font-size:32px;">🔍</p>
                        <p>"<strong><?= guvenli($arama) ?></strong>" için eşleşen bir uzmanlık bulunamadı.</p>
                        <p style="font-size:13px;">Yukarıdaki hazır şikayetlerden birini seçin veya farklı bir kelime deneyin.</p>
                        <a href="doktorlar_liste.php" class="btn btn-primary">Tüm Doktorları Gör</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</body>
</html>