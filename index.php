<?php
/**
 * index.php
 * Ana sayfa: hem formu gösterir, hem gelen veriyi işler, hem listeyi basar.
 */

require 'functions.php';   // yardımcı fonksiyonları içeri al

$hata   = '';   // varsa hata mesajı
$basari = '';   // varsa başarı mesajı


// ---- 1) SİLME İŞLEMİ (adres çubuğundan gelir: index.php?sil=ID) ----
// GET => adres çubuğundaki veriler ($_GET dizisinde durur)
if (isset($_GET['sil'])) {
    hasta_sil($_GET['sil']);
    // Silme sonrası sayfayı temiz adrese yönlendir.
    // Böylece kullanıcı sayfayı yenilerse aynı silme tekrar çalışmaz.
    header('Location: index.php');
    exit;
}


// ---- 2) EKLEME İŞLEMİ (form gönderildiğinde) ----
// Form "POST" ile gönderilir; veriler $_POST dizisinde gelir.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ?? '' => eğer o alan gönderilmediyse boş metin kullan (hata almamak için).
    // trim() => baştaki/sondaki boşlukları kırpar.
    $id      = trim($_POST['id'] ?? '');   // boşsa YENİ hasta, doluysa GÜNCELLEME
    $ad      = trim($_POST['ad'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $tarih   = trim($_POST['tarih'] ?? '');
    $sikayet = trim($_POST['sikayet'] ?? '');

    // Basit doğrulama: bazı alanlar zorunlu.
    if ($ad === '' || $telefon === '' || $tarih === '') {
        $hata = 'Ad, telefon ve tarih alanları zorunludur.';
    } elseif ($id !== '') {
        // Gizli "id" alanı doluysa, bu bir düzenleme işlemidir.
        hasta_guncelle($id, $ad, $telefon, $tarih, $sikayet);
        $basari = 'Hasta bilgileri güncellendi.';
    } else {
        hasta_ekle($ad, $telefon, $tarih, $sikayet);
        $basari = 'Hasta başarıyla kaydedildi.';
    }
}


// ---- 3) DÜZENLEME MODU (adres çubuğundan gelir: index.php?duzenle=ID) ----
// Bu, "şu an hangi hasta düzenleniyor" bilgisini tutar. Yoksa null (hiçbiri).
$duzenlenen = null;
if (isset($_GET['duzenle'])) {
    $duzenlenen = hasta_bul($_GET['duzenle']);
}


// ---- 4) Listeyi hazırla ----
$hastalar = hastalari_getir();

// ---- 5) ARAMA (adres çubuğundan gelir: index.php?ara=ayse) ----
// trim => boşlukları kırp, ?? '' => hiç gönderilmediyse boş metin kullan.
$arama = trim($_GET['ara'] ?? '');

if ($arama !== '') {
    // mb_strtolower: Türkçe karakterleri de doğru küçük harfe çevirir
    // (normal strtolower "İ" gibi harflerde hataya düşebilir).
    $arama_kucuk = mb_strtolower($arama, 'UTF-8');

    // array_filter: sadece koşulu sağlayan hastaları tutar.
    $hastalar = array_filter($hastalar, function ($h) use ($arama_kucuk) {
        // Ad, telefon ve şikayet alanlarının hepsini tek bir metinde birleştirip
        // aranan kelimenin içinde geçip geçmediğine bakıyoruz.
        $birlesik = mb_strtolower($h['ad'] . ' ' . $h['telefon'] . ' ' . $h['sikayet'], 'UTF-8');
        return str_contains($birlesik, $arama_kucuk);
    });

    // array_filter index'leri bozar (0,2,5 gibi), foreach için sorun değil
    // ama düzenli olsun diye yine de sıfırlayalım.
    $hastalar = array_values($hastalar);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasta Kayıt Sistemi</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; max-width: 800px; margin: 30px auto; padding: 0 16px; color: #1a1a1a; }
        h1 { font-size: 22px; }
        form { background: #f5f7fa; padding: 20px; border-radius: 10px; margin-bottom: 24px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 4px; }
        input, textarea { width: 100%; padding: 9px; border: 1px solid #cbd2d9; border-radius: 6px; font-size: 14px; }
        button { margin-top: 14px; background: #2563eb; color: #fff; border: 0; padding: 10px 18px; border-radius: 6px; font-size: 14px; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 9px; border-bottom: 1px solid #e5e9ef; font-size: 14px; }
        th { background: #f0f3f7; }
        .sil { color: #dc2626; text-decoration: none; font-weight: 600; }
        .mesaj { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .hata { background: #fee2e2; color: #991b1b; }
        .basari { background: #dcfce7; color: #166534; }
        .bos { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>

    <h1>🏥 Hasta Kayıt Sistemi</h1>

    <?php // Mesaj varsa göster ?>
    <?php if ($hata !== ''): ?>
        <div class="mesaj hata"><?= guvenli($hata) ?></div>
    <?php endif; ?>
    <?php if ($basari !== ''): ?>
        <div class="mesaj basari"><?= guvenli($basari) ?></div>
    <?php endif; ?>

    <!-- Yeni hasta / düzenleme formu. method="post" => veriyi $_POST ile gönderir.
         action="index.php" => submit ederken adres çubuğundaki ?duzenle=... kaybolsun,
         yoksa düzenleme moduna takılı kalırdık. -->
    <h2 style="margin-bottom:8px;">
        <?= $duzenlenen ? '✏️ Hasta Düzenle' : '➕ Yeni Hasta Ekle' ?>
    </h2>
    <form method="post" action="index.php">

        <!-- Gizli alan: düzenleme modundaysak hastanın id'sini taşır.
             Kullanıcı bunu görmez ama form gönderilince $_POST['id'] ile gelir.
             Boşsa (yeni ekleme) PHP tarafında "yeni hasta" olarak anlaşılır. -->
        <input type="hidden" name="id" value="<?= $duzenlenen ? guvenli($duzenlenen['id']) : '' ?>">

        <label>Ad Soyad *</label>
        <input type="text" name="ad" placeholder="Ör: Ayşe Yılmaz"
               value="<?= $duzenlenen ? guvenli($duzenlenen['ad']) : '' ?>">

        <label>Telefon *</label>
        <input type="text" name="telefon" placeholder="Ör: 0555 123 45 67"
               value="<?= $duzenlenen ? guvenli($duzenlenen['telefon']) : '' ?>">

        <label>Randevu Tarihi *</label>
        <input type="date" name="tarih"
               value="<?= $duzenlenen ? guvenli($duzenlenen['tarih']) : '' ?>">

        <label>Şikayet / Not</label>
        <textarea name="sikayet" rows="2" placeholder="Ör: Baş ağrısı"><?= $duzenlenen ? guvenli($duzenlenen['sikayet']) : '' ?></textarea>

        <button type="submit"><?= $duzenlenen ? 'Güncelle' : 'Kaydet' ?></button>
        <?php if ($duzenlenen): ?>
            <a href="index.php" style="margin-left:10px; font-size:13px; color:#6b7280;">İptal</a>
        <?php endif; ?>
    </form>

    <!-- Arama formu. method="get" => veriyi adres çubuğuna ekler (?ara=...) -->
    <form method="get" style="display:flex; gap:8px; margin-bottom:16px;">
        <input
            type="text"
            name="ara"
            placeholder="İsim, telefon veya şikayete göre ara..."
            value="<?= guvenli($arama) ?>"
            style="flex:1;">
        <button type="submit" style="margin-top:0;">Ara</button>
        <?php if ($arama !== ''): ?>
            <a href="index.php" style="align-self:center; font-size:13px; color:#6b7280;">Temizle</a>
        <?php endif; ?>
    </form>

    <h2>
        Kayıtlı Hastalar (<?= count($hastalar) ?>)
        <?php if ($arama !== ''): ?>
            <span style="font-size:13px; font-weight:400; color:#6b7280;">
                — "<?= guvenli($arama) ?>" için sonuçlar
            </span>
        <?php endif; ?>
    </h2>

    <?php if (count($hastalar) === 0): ?>
        <p class="bos">Henüz hasta kaydı yok.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Ad Soyad</th>
                <th>Telefon</th>
                <th>Tarih</th>
                <th>Şikayet</th>
                <th></th>
            </tr>
            <?php foreach ($hastalar as $hasta): ?>
                <tr>
                    <!-- Dikkat: kullanıcı verisini guvenli() ile basıyoruz -->
                    <td><?= guvenli($hasta['ad']) ?></td>
                    <td><?= guvenli($hasta['telefon']) ?></td>
                    <td><?= guvenli($hasta['tarih']) ?></td>
                    <td><?= guvenli($hasta['sikayet']) ?></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?duzenle=<?= guvenli($hasta['id']) ?>"
                           style="color:#2563eb; text-decoration:none; font-weight:600; margin-right:10px;">Düzenle</a>
                        <a class="sil"
                           href="index.php?sil=<?= guvenli($hasta['id']) ?>"
                           onclick="return confirm('Bu hastayı silmek istiyor musun?')">Sil</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

</body>
</html>