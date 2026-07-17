<?php
session_start();
require 'db.php';

$hata = '';

if (isset($_SESSION['kullanici_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');

    if ($email === '' || $sifre === '') {
        $hata = 'Email ve şifre zorunludur.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM kullanicilar WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $kullanici = $stmt->fetch();

        if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
            $_SESSION['kullanici_id']  = $kullanici['id'];
            $_SESSION['kullanici_ad']  = $kullanici['ad'];
            $_SESSION['kullanici_rol'] = $kullanici['rol'];
            $_SESSION['hasta_id']      = $kullanici['hasta_id'];
            $_SESSION['doktor_id']     = $kullanici['doktor_id'] ?? null;

            // Role göre yönlendir
            if ($kullanici['rol'] === 'hasta' && !empty($kullanici['hasta_id'])) {
                header('Location: hasta_detay.php'); // id yok, session'dan alınacak
            } elseif ($kullanici['rol'] === 'doktor') {
                header('Location: doktor_panel.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $hata = 'Email veya şifre hatalı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Giriş</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-box">
        <a href="anasayfa.php" style="display:inline-block; margin-bottom:16px; font-size:13px; color:var(--text-muted); text-decoration:none;">&larr; Ana Sayfaya Dön</a>
        <div class="logo">
            <h1>🏥 BulutKlinik2</h1>
            <p>Klinik Yönetim Sistemi</p>
        </div>

        <?php if ($hata): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($hata) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="Email adresiniz">
            </div>
            <div class="mb-3">
                <label class="form-label">Şifre</label>
                <input type="password" name="sifre" class="form-control" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
        </form>

        <p class="text-center mt-3" style="font-size:13px;">
            Hesabın yok mu? <a href="kayit.php">Kayıt Ol</a>
        </p>
    </div>
</body>
</html>