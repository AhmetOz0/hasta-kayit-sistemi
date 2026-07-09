<?php
session_start();
if (!isset($_SESSION['kullanici_id'])) { header('Location: login.php'); exit; }
require 'db.php';
require 'functions.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: index.php'); exit; }

$hasta = hasta_bul($id);
if (!$hasta) { header('Location: index.php'); exit; }

// Hasta rolündeyse sadece kendi sayfasını görebilir
if ($_SESSION['kullanici_rol'] === 'hasta') {
    if (empty($_SESSION['hasta_id'])) { header('Location: logout.php'); exit; }
    if ($_SESSION['hasta_id'] != $id) {
        header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
        exit;
    }
}

$hata   = '';
$basari = '';

// ---- HASTA KENDİ RANDEVUSUNU ALABİLSİN ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['randevu_al'])) {
    $doktor_id = trim($_POST['doktor_id'] ?? '');
    $tarih     = trim($_POST['tarih'] ?? '');
    $saat      = trim($_POST['saat'] ?? '');

    if ($doktor_id === '' || $tarih === '' || $saat === '') {
        $hata = 'Doktor, tarih ve saat zorunludur.';
    } else {
        // Çakışma kontrolü — aynı doktor aynı tarih ve saatte başka randevusu var mı?
        $stmt = $pdo->prepare(
            'SELECT id FROM randevular 
             WHERE doktor_id = :d AND tarih = :t AND saat = :s AND durum != "iptal"'
        );
        $stmt->execute(['d' => $doktor_id, 't' => $tarih, 's' => $saat]);
        if ($stmt->fetch()) {
            $hata = 'Bu doktor seçtiğiniz tarih ve saatte başka bir randevusu var. Lütfen farklı bir saat seçin.';
        } else {
            // Müsaitlik kontrolü — sadece doktor müsaitlik girmişse kontrol et
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM doktor_musaitlik WHERE doktor_id = :d'
            );
            $stmt->execute(['d' => $doktor_id]);
            $musaitlikVar = $stmt->fetchColumn() > 0;

            if ($musaitlikVar) {
                $gunAdi = ['Monday'=>'Pazartesi','Tuesday'=>'Salı','Wednesday'=>'Çarşamba',
                           'Thursday'=>'Perşembe','Friday'=>'Cuma','Saturday'=>'Cumartesi','Sunday'=>'Pazar'];
                $gun = $gunAdi[date('l', strtotime($tarih))];

                $stmt = $pdo->prepare(
                    'SELECT id FROM doktor_musaitlik 
                     WHERE doktor_id = :d AND gun = :gun AND baslangic <= :saat AND bitis > :saat'
                );
                $stmt->execute(['d'=>$doktor_id,'gun'=>$gun,'saat'=>$saat]);
                if (!$stmt->fetch()) {
                    $hata = 'Doktor seçtiğiniz tarih ve saatte müsait değil. Çalışma saatlerine göre randevu alın.';
                }
            }

            if ($hata === '') {
                $stmt = $pdo->prepare(
                    'INSERT INTO randevular (hasta_id, doktor_id, tarih, saat) 
                     VALUES (:hasta_id, :doktor_id, :tarih, :saat)'
                );
                $stmt->execute([
                    'hasta_id'  => $hasta['id'],
                    'doktor_id' => $doktor_id,
                    'tarih'     => $tarih,
                    'saat'      => $saat,
                ]);
                $basari = 'Randevunuz başarıyla oluşturuldu!';
            }
        }
    }
}

// Doktorları çek
$doktorlar = $pdo->query('SELECT * FROM doktorlar ORDER BY ad ASC')->fetchAll();

// Hastanın randevularını çek
$stmt = $pdo->prepare(
    'SELECT r.*, d.ad AS doktor_adi, d.uzmanlik
     FROM randevular r
     JOIN doktorlar d ON r.doktor_id = d.id
     WHERE r.hasta_id = :hasta_id
     ORDER BY r.tarih DESC, r.saat DESC'
);
$stmt->execute(['hasta_id' => $hasta['id']]);
$randevular = $stmt->fetchAll();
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
        <a href="<?= $_SESSION['kullanici_rol'] === 'hasta' ? 'hasta_detay.php?id='.$_SESSION['hasta_id'] : 'dashboard.php' ?>" class="brand">🏥 BulutKlinik2</a>
        <div class="nav-links">
            <?php if ($_SESSION['kullanici_rol'] !== 'hasta'): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="index.php">Hastalar</a>
                <a href="doktorlar.php">Doktorlar</a>
                <a href="randevular.php">Randevular</a>
            <?php else: ?>
                <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="active">Profilim</a>
                <a href="sikayet_doktor.php">🔍 Doktor Bul</a>
                <a href="doktorlar_liste.php">Doktorlarımız</a>
            <?php endif; ?>
            <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
        </div>
    </nav>

    <div class="container">
        <?php if ($_SESSION['kullanici_rol'] !== 'hasta'): ?>
            <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">← Hasta Listesine Dön</a>
        <?php endif; ?>

        <?php if ($hata): ?><div class="alert alert-danger"><?= guvenli($hata) ?></div><?php endif; ?>
        <?php if ($basari): ?><div class="alert alert-success"><?= guvenli($basari) ?></div><?php endif; ?>

        <div class="row">
            <!-- Sol: Hasta kartı -->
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
                        <li class="list-group-item"><small class="text-muted d-block">Kayıt Tarihi</small><?= guvenli($hasta['olusturulma_tarihi']) ?></li>
                    </ul>
                    <div class="bk-card-body">
                        <?php if ($_SESSION['kullanici_rol'] === 'hasta'): ?>
                            <a href="hasta_duzenle.php" class="btn btn-warning w-100">✏️ Bilgilerimi Düzenle</a>
                        <?php else: ?>
                            <a href="index.php?duzenle=<?= guvenli($hasta['id']) ?>" class="btn btn-warning w-100">✏️ Bilgileri Düzenle</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Doktorlar listesi (hasta için) -->
                <?php if ($_SESSION['kullanici_rol'] === 'hasta' && count($doktorlar) > 0): ?>
                <div class="bk-card mt-3">
                    <div class="bk-card-header">👨‍⚕️ Doktorlarımız</div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($doktorlar as $d): ?>
                            <?php
                            // Doktorun müsaitliklerini çek
                            $stmt = $pdo->prepare(
                                'SELECT * FROM doktor_musaitlik WHERE doktor_id = :id 
                                 ORDER BY FIELD(gun,"Pazartesi","Salı","Çarşamba","Perşembe","Cuma","Cumartesi","Pazar")'
                            );
                            $stmt->execute(['id' => $d['id']]);
                            $m = $stmt->fetchAll();
                            ?>
                            <li class="list-group-item">
                                <strong><?= guvenli($d['ad']) ?></strong><br>
                                <small class="text-muted"><?= guvenli($d['uzmanlik']) ?></small>
                                <?php if ($d['telefon']): ?>
                                    <br><small>📞 <?= guvenli($d['telefon']) ?></small>
                                <?php endif; ?>
                                <?php if (count($m) > 0): ?>
                                    <br><small class="text-success">
                                        🕐 <?= implode(', ', array_map(fn($x) => $x['gun'].' '.substr($x['baslangic'],0,5).'-'.substr($x['bitis'],0,5), $m)) ?>
                                    </small>
                                <?php else: ?>
                                    <br><small class="text-muted">Müsaitlik bilgisi girilmemiş</small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sağ -->
            <div class="col-md-8">

                <!-- Şikayet -->
                <div class="bk-card mb-3">
                    <div class="bk-card-header">📋 Şikayet / Notlar</div>
                    <div class="bk-card-body">
                        <?php if ($hasta['sikayet']): ?>
                            <p class="mb-0"><?= guvenli($hasta['sikayet']) ?></p>
                        <?php else: ?>
                            <p class="text-muted mb-0">Henüz not eklenmemiş.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Muayene notları -->
                <?php
                $stmt = $pdo->prepare(
                    'SELECT m.*, d.ad AS doktor_adi, d.uzmanlik
                     FROM muayene_notlari m
                     JOIN doktorlar d ON m.doktor_id = d.id
                     WHERE m.hasta_id = :hasta_id
                     ORDER BY m.olusturulma_tarihi DESC'
                );
                $stmt->execute(['hasta_id' => $hasta['id']]);
                $notlar = $stmt->fetchAll();
                ?>
                <?php if (count($notlar) > 0): ?>
                <div class="bk-card mb-3">
                    <div class="bk-card-header">📋 Muayene Notları & Reçeteler</div>
                    <?php foreach ($notlar as $n): ?>
                        <div class="bk-card-body" style="border-bottom:1px solid #e5e7eb;">
                            <div class="d-flex justify-content-between mb-2">
                                <strong>👨‍⚕️ <?= guvenli($n['doktor_adi']) ?></strong>
                                <small class="text-muted"><?= guvenli($n['olusturulma_tarihi']) ?></small>
                            </div>
                            <?php if ($n['tani']): ?>
                                <p class="mb-1"><strong>🔍 Tanı:</strong> <?= guvenli($n['tani']) ?></p>
                            <?php endif; ?>
                            <?php if ($n['recete']): ?>
                                <p class="mb-1"><strong>💊 Reçete:</strong> <?= guvenli($n['recete']) ?></p>
                            <?php endif; ?>
                            <?php if ($n['notlar']): ?>
                                <p class="mb-0"><strong>📌 Notlar:</strong> <?= guvenli($n['notlar']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Randevu alma formu (sadece hasta için) -->
                <?php if ($_SESSION['kullanici_rol'] === 'hasta'): ?>
                <div class="bk-card mb-3">
                    <div class="bk-card-header">➕ Randevu Al</div>
                    <div class="bk-card-body">
                        <?php if (count($doktorlar) === 0): ?>
                            <p class="text-muted">Henüz sistemde doktor bulunmuyor.</p>
                        <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="randevu_al" value="1">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">Doktor *</label>
                                    <select name="doktor_id" class="form-select">
                                        <option value="">Doktor seçin...</option>
                                        <?php foreach ($doktorlar as $d): ?>
                                            <option value="<?= $d['id'] ?>">
                                                <?= guvenli($d['ad']) ?> — <?= guvenli($d['uzmanlik']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Tarih *</label>
                                    <input type="date" name="tarih" class="form-control" min="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Saat *</label>
                                    <input type="time" name="saat" class="form-control">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-3">Randevu Al</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Randevular listesi -->
                <div class="bk-card">
                    <div class="bk-card-header">
                        <?= $_SESSION['kullanici_rol'] === 'hasta' ? '📅 Randevularım' : '📅 Hasta Randevuları' ?>
                    </div>
                    <?php if (count($randevular) === 0): ?>
                        <div class="bk-card-body text-muted">Henüz randevu bulunmuyor.</div>
                    <?php else: ?>
                        <table class="table bk-table mb-0">
                            <thead><tr><th>Tarih</th><th>Saat</th><th>Doktor</th><th>Durum</th></tr></thead>
                            <tbody>
                                <?php foreach ($randevular as $r): ?>
                                    <tr>
                                        <td><?= guvenli($r['tarih']) ?></td>
                                        <td><?= guvenli($r['saat']) ?></td>
                                        <td><?= guvenli($r['doktor_adi']) ?><br><small class="text-muted"><?= guvenli($r['uzmanlik']) ?></small></td>
                                        <td>
                                            <?php $renk = match($r['durum']) { 'bekliyor'=>'warning','tamamlandi'=>'success','iptal'=>'danger',default=>'secondary' }; ?>
                                            <span class="badge bg-<?= $renk ?>"><?= guvenli($r['durum']) ?></span>
                                            <?php if ($r['durum'] === 'tamamlandi' && $_SESSION['kullanici_rol'] === 'hasta'): ?>
                                                <?php
                                                // Daha önce yorum yapılmış mı?
                                                $kontrol = $pdo->prepare('SELECT id FROM yorumlar WHERE randevu_id = :id');
                                                $kontrol->execute(['id' => $r['id']]);
                                                $yorumYapildi = $kontrol->fetch();
                                                ?>
                                                <?php if (!$yorumYapildi): ?>
                                                    <a href="yorum_yap.php?randevu_id=<?= $r['id'] ?>"
                                                       class="btn btn-warning btn-sm ms-1" style="font-size:11px;">⭐ Değerlendir</a>
                                                <?php else: ?>
                                                    <span style="font-size:11px;color:#10b981;margin-left:6px;">✓ Değerlendirildi</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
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