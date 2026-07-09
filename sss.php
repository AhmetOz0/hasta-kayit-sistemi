<?php session_start(); ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Sıkça Sorulan Sorular</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .sss-item {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            margin-bottom: 10px;
            overflow: hidden;
            transition: border-color 0.2s;
        }
        .sss-item:hover { border-color: #bae6fd; }
        .sss-soru {
            padding: 16px 20px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #0f172a;
            user-select: none;
        }
        .sss-soru:hover { color: #0ea5e9; }
        .sss-ok { font-size: 18px; transition: transform 0.2s; color: #0ea5e9; }
        .sss-cevap {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s;
            font-size: 13px;
            color: #475569;
            line-height: 1.7;
        }
        .sss-cevap.acik {
            max-height: 300px;
            padding: 0 20px 16px;
        }
        .sss-ok.acik { transform: rotate(45deg); }
        .kategori-baslik {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #0ea5e9;
            margin: 28px 0 12px;
        }
    </style>
</head>
<body>
<?php
$aktif_sayfa = 'sss';
require 'navbar.php';
?>

    <div class="container" style="max-width:760px;">
        <div class="text-center mb-5">
            <h2 style="font-weight:800;color:#0f172a;">Sıkça Sorulan Sorular</h2>
            <p class="text-muted">BulutKlinik2 hakkında merak ettikleriniz</p>
        </div>

        <!-- Hasta SSS -->
        <div class="kategori-baslik">🙋 Hastalar İçin</div>

        <?php
        $sorular = [
            'Hasta' => [
                ['s' => 'Nasıl kayıt olabilirim?',
                 'c' => 'Ana sayfadaki "Hasta Kaydı" butonuna tıklayarak ad, telefon, email ve şifrenizi girerek ücretsiz kayıt olabilirsiniz. Kayıt işlemi sadece birkaç dakika sürer.'],
                ['s' => 'Randevu nasıl alabilirim?',
                 'c' => 'Sisteme giriş yaptıktan sonra profilinizden "Randevu Al" bölümüne gidin. İsterseniz "Doktor Bul" özelliğiyle şikayetinize göre uygun doktoru bulup randevu alabilirsiniz.'],
                ['s' => 'Randevumu iptal edebilir miyim?',
                 'c' => 'Şu an randevu iptali için doktorunuzla veya klinik personeliyle iletişime geçmeniz gerekmektedir. Yakında otomatik iptal özelliği eklenecektir.'],
                ['s' => 'Reçeteme nasıl ulaşabilirim?',
                 'c' => 'Randevunuz tamamlandıktan sonra profilinizde "Muayene Notları & Reçeteler" bölümünde doktorunuzun yazdığı reçeteyi ve muayene notlarını görebilirsiniz.'],
                ['s' => 'Şifremi unuttum, ne yapmalıyım?',
                 'c' => 'Şu an şifre sıfırlama özelliği geliştirme aşamasındadır. Bu süreçte klinikle iletişime geçerek şifrenizi sıfırlayabilirsiniz.'],
                ['s' => 'Doktoru nasıl değerlendirebilirim?',
                 'c' => 'Randevunuz "Tamamlandı" durumuna geçtikten sonra profilinizdeki randevu listesinde "⭐ Değerlendir" butonu belirecektir. 1-5 yıldız puan ve yorum bırakabilirsiniz.'],
            ],
            'Doktor' => [
                ['s' => 'Doktor olarak sisteme nasıl dahil olabilirim?',
                 'c' => 'Doktor hesapları klinik yöneticisi (admin) tarafından oluşturulmaktadır. Klinikle iletişime geçerek sisteme eklenmenizi talep edebilirsiniz.'],
                ['s' => 'Çalışma saatlerimi nasıl ayarlayabilirim?',
                 'c' => 'Doktor panelinizde "Müsaitlik" sekmesine girerek hangi günler ve saatler arasında çalıştığınızı belirtebilirsiniz. Hastalar bu saatler içinde randevu alabilecektir.'],
                ['s' => 'Muayene notu ve reçete nasıl yazarım?',
                 'c' => 'Doktor panelinizde randevunun yanındaki "📝 Muayene Notu" butonuna tıklayarak tanı, reçete ve ek notlarınızı girebilirsiniz. Hasta bu bilgilere kendi profilinden erişebilir.'],
            ],
            'Genel' => [
                ['s' => 'Kişisel bilgilerimi kimler görebilir?',
                 'c' => 'Sağlık bilgileriniz yalnızca siz ve randevu aldığınız doktor tarafından görülebilir. Diğer hastalar hiçbir şekilde bilgilerinize erişemez.'],
                ['s' => 'Sistem ücretsiz mi?',
                 'c' => 'Evet, BulutKlinik2\'ye hasta olarak kayıt olmak ve randevu almak tamamen ücretsizdir.'],
                ['s' => 'Mobil cihazdan kullanabilir miyim?',
                 'c' => 'Evet, BulutKlinik2 tüm cihazlarda (telefon, tablet, bilgisayar) sorunsuz çalışacak şekilde tasarlanmıştır.'],
            ],
        ];

        $kategoriler = ['Hasta' => '🙋 Hastalar İçin', 'Doktor' => '👨‍⚕️ Doktorlar İçin', 'Genel' => '❓ Genel'];
        $i = 0;
        foreach ($sorular as $kat => $liste):
            if ($kat !== 'Hasta'):
        ?>
                <div class="kategori-baslik"><?= $kategoriler[$kat] ?></div>
        <?php
            endif;
            foreach ($liste as $item):
                $i++;
        ?>
            <div class="sss-item">
                <div class="sss-soru" onclick="toggle(<?= $i ?>)">
                    <?= htmlspecialchars($item['s']) ?>
                    <span class="sss-ok" id="ok-<?= $i ?>">+</span>
                </div>
                <div class="sss-cevap" id="cevap-<?= $i ?>">
                    <?= htmlspecialchars($item['c']) ?>
                </div>
            </div>
        <?php
            endforeach;
        endforeach;
        ?>

        <div class="text-center mt-5 mb-4">
            <p class="text-muted">Sorunuzu bulamadınız mı?</p>
            <a href="iletisim.php" class="btn btn-primary">📞 Bize Ulaşın</a>
        </div>
    </div>

    <script>
    function toggle(id) {
        const cevap = document.getElementById('cevap-' + id);
        const ok    = document.getElementById('ok-' + id);
        cevap.classList.toggle('acik');
        ok.classList.toggle('acik');
    }
    </script>
</body>
</html>