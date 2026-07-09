<?php
session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }

if ($_SESSION['kullanici_rol'] === 'hasta') {
    header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
    exit;
}

require 'db.php';
require 'functions.php';

$hata = '';
$basari = '';

if (isset($_GET['sil'])) {
    $stmt = $pdo->prepare('DELETE FROM randevular WHERE id = :id');
    $stmt->execute(['id' => $_GET['sil']]);
    header('Location: randevular.php'); exit;
}

if (isset($_GET['durum'])) {
    $stmt = $pdo->prepare('UPDATE randevular SET durum = :durum WHERE id = :id');
    $stmt->execute(['durum' => $_GET['durum'], 'id' => $_GET['id']]);
    header('Location: randevular.php'); exit;
}

$duzenlenen = null;
if (isset($_GET['duzenle'])) {
    $stmt = $pdo->prepare('SELECT * FROM randevular WHERE id = :id');
    $stmt->execute(['id' => $_GET['duzenle']]);
    $duzenlenen = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = trim($_POST['id'] ?? '');
    $hasta_id  = trim($_POST['hasta_id'] ?? '');
    $doktor_id = trim($_POST['doktor_id'] ?? '');
    $tarih     = trim($_POST['tarih'] ?? '');
    $saat      = trim($_POST['saat'] ?? '');
    $notlar    = trim($_POST['notlar'] ?? '');

    if ($hasta_id === '' || $doktor_id === '' || $tarih === '' || $saat === '') {
        $hata = 'Hasta, doktor, tarih ve saat zorunludur.';
    } elseif ($id !== '') {
        $stmt = $pdo->prepare('UPDATE randevular SET hasta_id=:hasta_id, doktor_id=:doktor_id, tarih=:tarih, saat=:saat, notlar=:notlar WHERE id=:id');
        $stmt->execute(['id'=>$id,'hasta_id'=>$hasta_id,'doktor_id'=>$doktor_id,'tarih'=>$tarih,'saat'=>$saat,'notlar'=>$notlar]);
        $basari = 'Randevu güncellendi.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO randevular (hasta_id, doktor_id, tarih, saat, notlar) VALUES (:hasta_id, :doktor_id, :tarih, :saat, :notlar)');
        $stmt->execute(['hasta_id'=>$hasta_id,'doktor_id'=>$doktor_id,'tarih'=>$tarih,'saat'=>$saat,'notlar'=>$notlar]);
        $basari = 'Randevu oluşturuldu.';
    }
    $duzenlenen = null;
}

$hastalar  = $pdo->query('SELECT id, ad FROM hastalar ORDER BY ad ASC')->fetchAll();
$doktorlar = $pdo->query('SELECT id, ad, uzmanlik FROM doktorlar ORDER BY ad ASC')->fetchAll();
$randevular = $pdo->query(
    'SELECT r.*, h.ad AS hasta_adi, d.ad AS doktor_adi, d.uzmanlik
     FROM randevular r
     JOIN hastalar h  ON r.hasta_id  = h.id
     JOIN doktorlar d ON r.doktor_id = d.id
     ORDER BY r.tarih ASC, r.saat ASC'
)->fetchAll();

function durumRenk($d) {
    return match($d) { 'bekliyor'=>'bekliyor', 'tamamlandi'=>'tamamlandi', 'iptal'=>'iptal', default=>'' };
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Randevular</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="bk-navbar">
        <a href="dashboard.php" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="index.php">Hastalar</a>
            <a href="doktorlar.php">Doktorlar</a>
            <a href="randevular.php" class="active">Randevular</a>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <div class="bk-card">
                    <div class="bk-card-header"><?= $duzenlenen ? '✏️ Randevu Düzenle' : '➕ Yeni Randevu' ?></div>
                    <div class="bk-card-body">
                        <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
                        <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

                        <?php if (count($hastalar) === 0 || count($doktorlar) === 0): ?>
                            <div class="alert alert-warning">
                                Önce en az bir
                                <?= count($hastalar) === 0 ? '<a href="index.php">hasta</a>' : '' ?>
                                <?= count($doktorlar) === 0 ? '<a href="doktorlar.php">doktor</a>' : '' ?>
                                ekleyin.
                            </div>
                        <?php else: ?>
                        <form method="post" action="randevular.php">
                            <input type="hidden" name="id" value="<?= $duzenlenen ? guvenli($duzenlenen['id']) : '' ?>">
                            <div class="mb-3">
                                <label class="form-label">Hasta *</label>
                                <select name="hasta_id" class="form-select">
                                    <option value="">Hasta seçin...</option>
                                    <?php foreach ($hastalar as $h): ?>
                                        <option value="<?= $h['id'] ?>" <?= ($duzenlenen && $duzenlenen['hasta_id'] == $h['id']) ? 'selected' : '' ?>>
                                            <?= guvenli($h['ad']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Doktor *</label>
                                <select name="doktor_id" class="form-select">
                                    <option value="">Doktor seçin...</option>
                                    <?php foreach ($doktorlar as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= ($duzenlenen && $duzenlenen['doktor_id'] == $d['id']) ? 'selected' : '' ?>>
                                            <?= guvenli($d['ad']) ?> — <?= guvenli($d['uzmanlik']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tarih *</label>
                                <input type="date" name="tarih" class="form-control" value="<?= $duzenlenen ? guvenli($duzenlenen['tarih']) : '' ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Saat *</label>
                                <input type="time" name="saat" class="form-control" value="<?= $duzenlenen ? guvenli($duzenlenen['saat']) : '' ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notlar</label>
                                <textarea name="notlar" class="form-control" rows="2"><?= $duzenlenen ? guvenli($duzenlenen['notlar']) : '' ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><?= $duzenlenen ? 'Güncelle' : 'Randevu Oluştur' ?></button>
                            <?php if ($duzenlenen): ?>
                                <a href="randevular.php" class="btn btn-outline-secondary w-100 mt-2">İptal</a>
                            <?php endif; ?>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="bk-card">
                    <div class="bk-card-header">📅 Randevu Listesi (<?= count($randevular) ?>)</div>
                    <?php if (count($randevular) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz randevu oluşturulmamış.</div>
                    <?php else: ?>
                        <table class="table bk-table mb-0">
                            <thead><tr><th>Hasta</th><th>Doktor</th><th>Tarih / Saat</th><th>Durum</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($randevular as $r): ?>
                                    <tr>
                                        <td><?= guvenli($r['hasta_adi']) ?></td>
                                        <td><?= guvenli($r['doktor_adi']) ?><br><small class="text-muted"><?= guvenli($r['uzmanlik']) ?></small></td>
                                        <td><?= guvenli($r['tarih']) ?><br><small><?= guvenli($r['saat']) ?></small></td>
                                        <td><span class="bk-badge badge-<?= durumRenk($r['durum']) ?>"><?= guvenli($r['durum']) ?></span></td>
                                        <td style="white-space:nowrap;">
                                            <?php if ($r['durum'] === 'bekliyor'): ?>
                                                <a href="randevular.php?durum=tamamlandi&id=<?= $r['id'] ?>" class="btn btn-success btn-sm">✓</a>
                                                <a href="randevular.php?durum=iptal&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✕</a>
                                            <?php endif; ?>
                                            <a href="randevular.php?duzenle=<?= $r['id'] ?>" class="btn btn-warning btn-sm">Düzenle</a>
                                            <a href="randevular.php?sil=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Silmek istiyor musun?')">Sil</a>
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