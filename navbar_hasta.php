<?php
/**
 * navbar_hasta.php
 * Hasta rolü sayfaları için ortak navbar.
 * Kullanım: $aktif_sayfa = 'profil'; require 'navbar_hasta.php';
 * ($aktif_sayfa: profil | doktor_bul | doktorlar)
 */
$aktif = $aktif_sayfa ?? '';
?>
<nav class="bk-navbar">
    <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="brand">🏥 BulutKlinik2</a>
    <div class="nav-links">
        <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>" class="<?= $aktif === 'profil' ? 'active' : '' ?>">Profilim</a>
        <a href="sikayet_doktor.php" class="<?= $aktif === 'doktor_bul' ? 'active' : '' ?>">🔍 Doktor Bul</a>
        <a href="doktorlar_liste.php" class="<?= $aktif === 'doktorlar' ? 'active' : '' ?>">Doktorlarımız</a>
        <span class="user-info">👤 <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
    </div>
</nav>
