<?php
/**
 * doktorlar_liste.php
 * Herkese açık doktor listesi — branş filtresi ile.
 */

session_start();
require 'db.php';

// Branş filtresi
$brans = trim($_GET['brans'] ?? '');

// Tüm branşları çek (filtre için)
$tum_branslar = $pdo->query('SELECT DISTINCT uzmanlik FROM doktorlar ORDER BY uzmanlik ASC')->fetchAll(PDO::FETCH_COLUMN);

// Doktorları çek
if ($brans !== '') {
    $stmt = $pdo->prepare('SELECT * FROM doktorlar WHERE uzmanlik = :brans ORDER BY puan DESC');
    $stmt->execute(['brans' => $brans]);
} else {
    $stmt = $pdo->query('SELECT * FROM doktorlar ORDER BY puan DESC');
}
$doktorlar = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Doktorlarımız</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .doktor-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 24px;
            height: 100%;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .doktor-card:hover {
            border-color: #bae6fd;
            box-shadow: 0 8px 24px rgba(14,165,233,0.1);
            transform: translateY(-3px);
            color: inherit;
        }
        .doktor-avatar {
            width: 70px; height: 70px;
            background: #e0f2fe;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 30px;
            margin: 0 auto 14px;
        }
        .brans-btn {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #475569;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-block;
            margin: 4px;
        }
        .brans-btn:hover, .brans-btn.active {
            background: #0ea5e9;
            border-color: #0ea5e9;
            color: #fff;
        }
    </style>
</head>
<body>
<?php
$aktif_sayfa = 'doktorlar';
require 'navbar.php';
?>

    <div class="container">
        <h4 class="mb-1">👨‍⚕️ Uzman Doktorlarımız</h4>
        <p class="text-muted mb-4">Alanında uzman doktorlarımızla tanışın ve randevu alın.</p>

        <!-- Branş filtresi -->
        <div class="mb-4">
            <a href="doktorlar_liste.php" class="brans-btn <?= $brans === '' ? 'active' : '' ?>">Tümü</a>
            <?php foreach ($tum_branslar as $b): ?>
                <a href="doktorlar_liste.php?brans=<?= urlencode($b) ?>"
                   class="brans-btn <?= $brans === $b ? 'active' : '' ?>">
                    <?= htmlspecialchars($b) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Sonuç sayısı -->
        <p class="text-muted mb-3" style="font-size:13px;">
            <?= count($doktorlar) ?> doktor bulundu
            <?php if ($brans): ?> — <strong><?= htmlspecialchars($brans) ?></strong> branşında<?php endif; ?>
        </p>

        <!-- Doktor kartları -->
        <?php if (count($doktorlar) === 0): ?>
            <div class="bk-card">
                <div class="bk-card-body text-muted text-center">Bu branşta henüz doktor bulunmuyor.</div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($doktorlar as $d): ?>
                    <div class="col-md-4">
                        <a href="doktor_profil.php?id=<?= $d['id'] ?>" class="doktor-card">
                            <div class="doktor-avatar">👨‍⚕️</div>
                            <h5 class="text-center mb-1" style="font-size:16px;"><?= htmlspecialchars($d['ad']) ?></h5>
                            <p class="text-center mb-2">
                                <span style="background:#e0f2fe;color:#0284c7;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:600;">
                                    <?= htmlspecialchars($d['uzmanlik']) ?>
                                </span>
                            </p>
                            <?php if ($d['deneyim_yil']): ?>
                                <p class="text-center text-muted mb-2" style="font-size:12px;">⏱️ <?= $d['deneyim_yil'] ?> yıl deneyim</p>
                            <?php endif; ?>
                            <div class="text-center mb-2">
                                <span style="color:#f59e0b;font-size:14px;">
                                    <?php
                                    $puan = round($d['puan']);
                                    for ($i = 1; $i <= 5; $i++) echo $i <= $puan ? '★' : '☆';
                                    ?>
                                </span>
                                <span style="font-size:12px;color:#64748b;margin-left:4px;">(<?= $d['yorum_sayisi'] ?>)</span>
                            </div>
                            <?php if ($d['telefon']): ?>
                                <p class="text-center text-muted mb-0" style="font-size:12px;">📞 <?= htmlspecialchars($d['telefon']) ?></p>
                            <?php endif; ?>
                            <div class="text-center mt-3">
                                <span style="background:var(--primary);color:#fff;padding:6px 20px;border-radius:8px;font-size:13px;font-weight:500;">
                                    Profili Gör →
                                </span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>