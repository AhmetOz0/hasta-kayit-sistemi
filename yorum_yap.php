<?php
/**
 * yorum_yap.php
 * Hasta tamamlanmış randevusu için doktoru puanlayıp yorum yazar.
 */

session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'hasta') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

$randevu_id = $_GET['randevu_id'] ?? null;
if (!$randevu_id) { header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']); exit; }

// Randevuyu çek — bu hastaya ait ve tamamlanmış mı?
$stmt = $pdo->prepare(
    'SELECT r.*, d.ad AS doktor_adi, d.uzmanlik
     FROM randevular r
     JOIN doktorlar d ON r.doktor_id = d.id
     WHERE r.id = :id AND r.hasta_id = :hasta_id AND r.durum = "tamamlandi"'
);
$stmt->execute(['id' => $randevu_id, 'hasta_id' => $_SESSION['hasta_id']]);
$randevu = $stmt->fetch();

if (!$randevu) {
    header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
    exit;
}

// Daha önce yorum yapılmış mı?
$stmt = $pdo->prepare('SELECT id FROM yorumlar WHERE randevu_id = :id');
$stmt->execute(['id' => $randevu_id]);
$mevcut = $stmt->fetch();

$hata   = '';
$basari = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$mevcut) {
    $puan  = (int)($_POST['puan'] ?? 0);
    $yorum = trim($_POST['yorum'] ?? '');

    if ($puan < 1 || $puan > 5) {
        $hata = 'Lütfen 1-5 arasında bir puan seçin.';
    } else {
        // Yorumu ekle
        $stmt = $pdo->prepare(
            'INSERT INTO yorumlar (doktor_id, hasta_id, randevu_id, puan, yorum)
             VALUES (:doktor_id, :hasta_id, :randevu_id, :puan, :yorum)'
        );
        $stmt->execute([
            'doktor_id'  => $randevu['doktor_id'],
            'hasta_id'   => $_SESSION['hasta_id'],
            'randevu_id' => $randevu_id,
            'puan'       => $puan,
            'yorum'      => $yorum,
        ]);

        // Doktorun ortalama puanını güncelle
        $stmt = $pdo->prepare(
            'UPDATE doktorlar SET 
             puan = (SELECT AVG(puan) FROM yorumlar WHERE doktor_id = :d),
             yorum_sayisi = (SELECT COUNT(*) FROM yorumlar WHERE doktor_id = :d2)
             WHERE id = :id'
        );
        $stmt->execute([
            'd'  => $randevu['doktor_id'],
            'd2' => $randevu['doktor_id'],
            'id' => $randevu['doktor_id'],
        ]);

        $basari = 'Değerlendirmeniz için teşekkürler!';
        $mevcut = true;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Doktor Değerlendirme</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .star-rating { display: flex; flex-direction: row-reverse; justify-content: center; gap: 8px; margin: 16px 0; }
        .star-rating input { display: none; }
        .star-rating label {
            font-size: 40px;
            color: #e2e8f0;
            cursor: pointer;
            transition: color 0.2s;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label { color: #f59e0b; }
    </style>
</head>
<body>
    <nav class="bk-navbar">
        <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>">Profilim</a>
            <span class="user-info">👤 <?= htmlspecialchars($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container" style="max-width:560px;">
        <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="btn btn-outline-secondary btn-sm mb-3">← Profilime Dön</a>

        <div class="bk-card">
            <div class="bk-card-header">⭐ Doktor Değerlendirmesi</div>
            <div class="bk-card-body">

                <!-- Randevu bilgisi -->
                <div style="background:#f8fafc;border-radius:10px;padding:14px;margin-bottom:20px;">
                    <p class="mb-1"><strong>👨‍⚕️ <?= htmlspecialchars($randevu['doktor_adi']) ?></strong></p>
                    <p class="mb-1 text-muted" style="font-size:13px;"><?= htmlspecialchars($randevu['uzmanlik']) ?></p>
                    <p class="mb-0 text-muted" style="font-size:13px;">📅 <?= htmlspecialchars($randevu['tarih']) ?> — <?= htmlspecialchars($randevu['saat']) ?></p>
                </div>

                <?php if ($mevcut && !$basari): ?>
                    <div class="alert alert-success">Bu randevu için daha önce değerlendirme yaptınız.</div>
                    <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="btn btn-primary w-100">Profile Dön</a>
                <?php elseif ($basari): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($basari) ?></div>
                    <a href="doktor_profil.php?id=<?= $randevu['doktor_id'] ?>" class="btn btn-outline-secondary w-100 mb-2">Doktor Profilini Gör</a>
                    <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="btn btn-primary w-100">Profile Dön</a>
                <?php else: ?>
                    <?php if ($hata): ?><div class="alert alert-danger"><?= htmlspecialchars($hata) ?></div><?php endif; ?>

                    <form method="post">
                        <div class="text-center mb-3">
                            <p class="text-muted mb-2">Doktorunuzu nasıl değerlendiriyorsunuz?</p>
                            <!-- Yıldız puanlama -->
                            <div class="star-rating">
                                <input type="radio" name="puan" id="s5" value="5">
                                <label for="s5">★</label>
                                <input type="radio" name="puan" id="s4" value="4">
                                <label for="s4">★</label>
                                <input type="radio" name="puan" id="s3" value="3">
                                <label for="s3">★</label>
                                <input type="radio" name="puan" id="s2" value="2">
                                <label for="s2">★</label>
                                <input type="radio" name="puan" id="s1" value="1">
                                <label for="s1">★</label>
                            </div>
                            <small class="text-muted">Bir yıldıza tıklayarak puan verin</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Yorumunuz (isteğe bağlı)</label>
                            <textarea name="yorum" class="form-control" rows="4"
                                      placeholder="Deneyiminizi paylaşın..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Değerlendirmeyi Gönder</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>