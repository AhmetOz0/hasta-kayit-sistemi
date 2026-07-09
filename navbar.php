<?php
/**
 * navbar.php
 * Tüm sayfalarda kullanılan ortak navbar.
 * Her sayfada: require 'navbar.php';
 * Aktif linki belirtmek için: $aktif_sayfa = 'anasayfa'; (örnek)
 */
$aktif = $aktif_sayfa ?? '';
?>
<nav class="bk-navbar">
    <a href="anasayfa.php" class="brand">🏥 BulutKlinik2</a>
    <div class="nav-links">
        <a href="anasayfa.php"          class="<?= $aktif === 'anasayfa'   ? 'active' : '' ?>">Ana Sayfa</a>
        <a href="doktorlar_liste.php"   class="<?= $aktif === 'doktorlar'  ? 'active' : '' ?>">👨‍⚕️ Doktorlarımız</a>
        <a href="sss.php"               class="<?= $aktif === 'sss'        ? 'active' : '' ?>">SSS</a>
        <a href="iletisim.php"          class="<?= $aktif === 'iletisim'   ? 'active' : '' ?>">İletişim</a>

        <?php if (isset($_SESSION['kullanici_id'])): ?>
            <?php if ($_SESSION['kullanici_rol'] === 'hasta'): ?>
                <a href="hasta_detay.php?id=<?= $_SESSION['hasta_id'] ?>"
                   class="<?= $aktif === 'profil' ? 'active' : '' ?>">Profilim</a>
                <a href="sikayet_doktor.php"
                   class="<?= $aktif === 'doktor_bul' ? 'active' : '' ?>">🔍 Doktor Bul</a>
            <?php elseif ($_SESSION['kullanici_rol'] === 'doktor'): ?>
                <a href="doktor_panel.php"
                   class="<?= $aktif === 'panel' ? 'active' : '' ?>">Panelim</a>
            <?php else: ?>
                <a href="dashboard.php"
                   class="<?= $aktif === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <?php endif; ?>
            <span class="user-info">
                👤 <?= htmlspecialchars($_SESSION['kullanici_ad']) ?>
                | <a href="logout.php">Çıkış</a>
            </span>
        <?php else: ?>
            <a href="login.php" style="margin-left:8px;padding:6px 14px;border:1px solid #e2e8f0;border-radius:8px;color:#475569;text-decoration:none;font-size:13px;">Giriş Yap</a>
            <a href="kayit.php" style="margin-left:6px;padding:6px 14px;background:var(--primary);color:#fff;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">Hasta Kaydı</a>
        <?php endif; ?>
    </div>
</nav>