<?php
session_start();
if (isset($_SESSION['kullanici_id'])) { header('Location: dashboard.php'); exit; }
require 'db.php';

$hata   = '';
$basari = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad           = trim($_POST['ad'] ?? '');
    $telefon      = trim($_POST['telefon'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $sifre        = trim($_POST['sifre'] ?? '');
    $sifre_tekrar = trim($_POST['sifre_tekrar'] ?? '');

    if ($ad === '' || $telefon === '' || $email === '' || $sifre === '') {
        $hata = 'Tüm alanlar zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir email adresi girin.';
    } elseif (strlen($sifre) < 8) {
        $hata = 'Şifre en az 8 karakter olmalıdır.';
    } elseif (!preg_match('/[A-Z]/', $sifre)) {
        $hata = 'Şifre en az bir büyük harf içermelidir.';
    } elseif (!preg_match('/[0-9]/', $sifre)) {
        $hata = 'Şifre en az bir rakam içermelidir.';
    } elseif ($sifre !== $sifre_tekrar) {
        $hata = 'Şifreler eşleşmiyor.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM kullanicilar WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $hata = 'Bu email adresi zaten kayıtlı.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO hastalar (ad, telefon, tarih) VALUES (:ad, :telefon, :tarih)');
            $stmt->execute(['ad' => $ad, 'telefon' => $telefon, 'tarih' => date('Y-m-d')]);
            $hasta_id = $pdo->lastInsertId();

            $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO kullanicilar (ad, email, sifre, rol, hasta_id) VALUES (:ad, :email, :sifre, "hasta", :hasta_id)');
            $stmt->execute(['ad' => $ad, 'email' => $email, 'sifre' => $sifre_hash, 'hasta_id' => $hasta_id]);

            $basari = 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Hasta Kaydı</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .strength-bar {
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s;
            margin-top: 6px;
        }
        .req-item {
            font-size: 12px;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
            transition: color 0.2s;
        }
        .req-item.ok { color: #10b981; }
        .req-item .dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #e2e8f0;
            flex-shrink: 0;
            transition: background 0.2s;
        }
        .req-item.ok .dot { background: #10b981; }
    </style>
</head>
<body class="auth-page">
    <div class="auth-box" style="max-width:460px;">
        <a href="anasayfa.php" style="display:inline-block; margin-bottom:16px; font-size:13px; color:var(--text-muted); text-decoration:none;">&larr; Ana Sayfaya Dön</a>
        <div class="logo">
            <h1>🏥 BulutKlinik2</h1>
            <p>Hasta Kayıt Formu</p>
        </div>

        <?php if ($hata): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($hata) ?></div>
        <?php endif; ?>
        <?php if ($basari): ?>
            <div class="alert alert-success"><?= htmlspecialchars($basari) ?></div>
        <?php endif; ?>

        <form method="post" id="kayitForm">
            <div class="mb-3">
                <label class="form-label">Ad Soyad *</label>
                <input type="text" name="ad" class="form-control" placeholder="Adınızı girin" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Telefon *</label>
                <input type="text" name="telefon" class="form-control" placeholder="0555 123 45 67" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" placeholder="Email adresiniz" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Şifre *</label>
                <input type="password" name="sifre" class="form-control" id="sifre"
                       placeholder="En az 8 karakter" required
                       oninput="sifreKontrol(this.value)">
                <!-- Güç göstergesi -->
                <div class="strength-bar" id="strengthBar" style="background:#e2e8f0;width:0%;"></div>
                <!-- Kurallar -->
                <div class="mt-2">
                    <div class="req-item" id="req-uzunluk"><div class="dot"></div> En az 8 karakter</div>
                    <div class="req-item" id="req-buyuk"><div class="dot"></div> En az 1 büyük harf (A-Z)</div>
                    <div class="req-item" id="req-rakam"><div class="dot"></div> En az 1 rakam (0-9)</div>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Şifre Tekrar *</label>
                <input type="password" name="sifre_tekrar" class="form-control" id="sifreTekrar"
                       placeholder="Şifreyi tekrar girin" required
                       oninput="sifreTekrarKontrol()">
                <div class="req-item mt-2" id="req-eslesen"><div class="dot"></div> Şifreler eşleşiyor</div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Kayıt Ol</button>
        </form>

        <p class="text-center mt-3" style="font-size:13px;">
            Zaten hesabın var mı? <a href="login.php">Giriş Yap</a>
        </p>
        <p class="text-center" style="font-size:12px;color:#94a3b8;">
            Personel girişi için sistem yöneticinizle iletişime geçin.
        </p>
    </div>

    <script>
    function sifreKontrol(val) {
        const uzunluk = val.length >= 8;
        const buyuk   = /[A-Z]/.test(val);
        const rakam   = /[0-9]/.test(val);

        // Kuralları güncelle
        toggleReq('req-uzunluk', uzunluk);
        toggleReq('req-buyuk',   buyuk);
        toggleReq('req-rakam',   rakam);

        // Güç hesapla
        const puan = [uzunluk, buyuk, rakam].filter(Boolean).length;
        const renkler = ['#ef4444', '#f59e0b', '#10b981'];
        const genislik = ['33%', '66%', '100%'];
        const bar = document.getElementById('strengthBar');
        if (val.length === 0) {
            bar.style.width = '0%';
        } else {
            bar.style.background = renkler[puan - 1] || '#ef4444';
            bar.style.width = genislik[puan - 1] || '10%';
        }

        sifreTekrarKontrol();
    }

    function toggleReq(id, ok) {
        const el = document.getElementById(id);
        if (ok) el.classList.add('ok');
        else el.classList.remove('ok');
    }

    function sifreTekrarKontrol() {
        const s1 = document.getElementById('sifre').value;
        const s2 = document.getElementById('sifreTekrar').value;
        toggleReq('req-eslesen', s1 === s2 && s2.length > 0);
    }
    </script>
</body>
</html>