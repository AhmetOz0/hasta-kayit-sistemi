<?php
/**
 * musaitlik.php
 * Doktor çalışma saatlerini ayarlar.
 * Sadece doktor rolü erişebilir.
 */

session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['kullanici_rol'] !== 'doktor') { header('Location: dashboard.php'); exit; }

require 'db.php';
require 'functions.php';

$doktor_id = $_SESSION['doktor_id'] ?? null;
if (!$doktor_id) { header('Location: doktor_panel.php'); exit; }

$hata   = '';
$basari = '';

$gunler = ['Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'];

// ---- SİLME ----
if (isset($_GET['sil'])) {
    $stmt = $pdo->prepare('DELETE FROM doktor_musaitlik WHERE id = :id AND doktor_id = :doktor_id');
    $stmt->execute(['id' => $_GET['sil'], 'doktor_id' => $doktor_id]);
    header('Location: musaitlik.php');
    exit;
}

// ---- EKLEME ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gun       = trim($_POST['gun'] ?? '');
    $baslangic = trim($_POST['baslangic'] ?? '');
    $bitis     = trim($_POST['bitis'] ?? '');

    if ($gun === '' || $baslangic === '' || $bitis === '') {
        $hata = 'Tüm alanlar zorunludur.';
    } elseif ($baslangic >= $bitis) {
        $hata = 'Bitiş saati başlangıç saatinden sonra olmalıdır.';
    } else {
        // Çakışma kontrolü — aynı gün için zaten kayıt var mı?
        $stmt = $pdo->prepare(
            'SELECT id FROM doktor_musaitlik WHERE doktor_id = :d AND gun = :gun
             AND ((baslangic <= :b AND bitis > :b) OR (baslangic < :bi AND bitis >= :bi)
             OR (baslangic >= :b AND bitis <= :bi))'
        );
        $stmt->execute(['d'=>$doktor_id,'gun'=>$gun,'b'=>$baslangic,'bi'=>$bitis]);
        if ($stmt->fetch()) {
            $hata = 'Bu gün ve saat aralığı mevcut bir müsaitlik kaydıyla çakışıyor.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO doktor_musaitlik (doktor_id, gun, baslangic, bitis) 
                 VALUES (:doktor_id, :gun, :baslangic, :bitis)'
            );
            $stmt->execute(['doktor_id'=>$doktor_id,'gun'=>$gun,'baslangic'=>$baslangic,'bitis'=>$bitis]);
            $basari = 'Müsaitlik kaydedildi.';
        }
    }
}

// Mevcut müsaitlikleri çek
$musaitlikler = $pdo->prepare('SELECT * FROM doktor_musaitlik WHERE doktor_id = :d ORDER BY FIELD(gun,"Pazartesi","Salı","Çarşamba","Perşembe","Cuma","Cumartesi","Pazar"), baslangic');
$musaitlikler->execute(['d' => $doktor_id]);
$musaitlikler = $musaitlikler->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Müsaitlik Ayarları</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="doktor_panel.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="doktor_panel.php">Panelim</a>
            <a href="musaitlik.php" class="active">Müsaitlik</a>
            <span class="user-info">👨‍⚕️ <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <!-- Sol: Form -->
            <div class="col-md-4">
                <div class="bk-card">
                    <div class="bk-card-header">➕ Müsaitlik Ekle</div>
                    <div class="bk-card-body">
                        <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
                        <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label">Gün *</label>
                                <select name="gun" class="form-select">
                                    <option value="">Seçin...</option>
                                    <?php foreach ($gunler as $g): ?>
                                        <option value="<?= $g ?>"><?= $g ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Başlangıç Saati *</label>
                                <input type="time" name="baslangic" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Bitiş Saati *</label>
                                <input type="time" name="bitis" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Ekle</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sağ: Mevcut müsaitlikler -->
            <div class="col-md-8">
                <div class="bk-card">
                    <div class="bk-card-header">📅 Çalışma Saatlerim</div>
                    <?php if (count($musaitlikler) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz müsaitlik eklenmemiş. Hastalar randevu alamaz.</div>
                    <?php else: ?>
                        <table class="table bk-table mb-0">
                            <thead><tr><th>Gün</th><th>Başlangıç</th><th>Bitiş</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($musaitlikler as $m): ?>
                                    <tr>
                                        <td><strong><?= guvenli($m['gun']) ?></strong></td>
                                        <td><?= guvenli($m['baslangic']) ?></td>
                                        <td><?= guvenli($m['bitis']) ?></td>
                                        <td>
                                            <a href="musaitlik.php?sil=<?= $m['id'] ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Bu müsaitliği silmek istiyor musun?')">Sil</a>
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