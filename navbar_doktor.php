<?php
/**
 * navbar_doktor.php
 * Doktor rolü sayfaları için ortak navbar.
 * Kullanım: $aktif_sayfa = 'panel'; require 'navbar_doktor.php';
 * ($aktif_sayfa: panel | musaitlik)
 */
$aktif = $aktif_sayfa ?? '';
?>
<nav class="bk-navbar">
    <a href="doktor_panel.php" class="brand">🏥 BulutKlinik2</a>
    <div class="nav-links">
        <a href="doktor_panel.php" class="<?= $aktif === 'panel' ? 'active' : '' ?>">Panelim</a>
        <a href="musaitlik.php" class="<?= $aktif === 'musaitlik' ? 'active' : '' ?>">Müsaitlik</a>
        <span class="user-info">👨‍⚕️ <?= guvenli($_SESSION['kullanici_ad']) ?> | <a href="logout.php">Çıkış</a></span>
    </div>
</nav>
