<?php
/**
 * navbar_panel.php
 * Admin / resepsiyon paneli için ortak navbar.
 * Kullanım: $aktif_sayfa = 'dashboard'; require 'navbar_panel.php';
 */
$aktif = $aktif_sayfa ?? '';
?>
<nav class="bk-navbar">
    <a href="anasayfa.php" class="brand">🏥 BulutKlinik2</a>
    <div class="nav-links">
        <a href="dashboard.php"  class="<?= $aktif === 'dashboard'   ? 'active' : '' ?>">Dashboard</a>
        <a href="index.php"      class="<?= $aktif === 'hastalar'     ? 'active' : '' ?>">Hastalar</a>
        <a href="doktorlar.php"  class="<?= $aktif === 'doktorlar'    ? 'active' : '' ?>">Doktorlar</a>
        <a href="randevular.php" class="<?= $aktif === 'randevular'   ? 'active' : '' ?>">Randevular</a>
        <?php if (isset($_SESSION['kullanici_rol']) && $_SESSION['kullanici_rol'] === 'admin'): ?>
            <a href="kullanicilar.php" class="<?= $aktif === 'kullanicilar' ? 'active' : '' ?>">Kullanıcılar</a>
        <?php endif; ?>
        <span class="user-info">
            👤 <?= isset($_SESSION['kullanici_ad']) ? htmlspecialchars($_SESSION['kullanici_ad']) : '' ?>
            | <a href="logout.php">Çıkış</a>
        </span>
    </div>
</nav>