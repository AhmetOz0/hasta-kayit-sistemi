<?php
session_start();
if (isset($_SESSION['kullanici_id'])) {
    if ($_SESSION['kullanici_rol'] === 'hasta') {
        header('Location: hasta_detay.php?id=' . $_SESSION['hasta_id']);
    } elseif ($_SESSION['kullanici_rol'] === 'doktor') {
        header('Location: doktor_panel.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

// Gerçek istatistikler
require 'db.php';
$toplam_hasta   = $pdo->query('SELECT COUNT(*) FROM hastalar')->fetchColumn();
$toplam_doktor  = $pdo->query('SELECT COUNT(*) FROM doktorlar')->fetchColumn();
$toplam_randevu = $pdo->query('SELECT COUNT(*) FROM randevular')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulutKlinik2 — Dijital Klinik Yönetim Sistemi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Landing page özel stilleri */
        .landing-body {
            background: #f0f9ff;
        }

        /* Navbar */
        .landing-nav {
            padding: 16px 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 100;
            transition: background 0.3s;
            background: rgba(240,249,255,0.9);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #e0f2fe;
        }
        .landing-nav.scrolled {
            background: rgba(255,255,255,0.97);
            box-shadow: 0 2px 12px rgba(14,165,233,0.08);
        }
        .nav-brand {
            font-size: 20px;
            font-weight: 700;
            color: #0ea5e9;
            text-decoration: none;
        }
        .nav-btn {
            padding: 8px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }
        .nav-btn-outline {
            border: 1px solid #cbd5e1;
            color: #475569;
            margin-right: 8px;
        }
        .nav-btn-outline:hover { border-color: #0ea5e9; color: #0ea5e9; }
        .nav-btn-primary { background: #0ea5e9; color: #fff; }
        .nav-btn-primary:hover { background: #0284c7; color: #fff; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(14,165,233,0.3); }

        /* Hero */
        .hero {
            min-height: 90vh;
            display: flex;
            align-items: center;
            padding: 60px 0;
        }
        .hero-badge {
            display: inline-block;
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            color: #0284c7;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 24px;
        }
        .hero h1 {
            font-size: clamp(36px, 5vw, 60px);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -1px;
            color: #0f172a;
            margin-bottom: 20px;
        }
        .hero h1 span { color: #0ea5e9; }
        .hero p {
            font-size: 17px;
            color: #475569;
            line-height: 1.7;
            margin-bottom: 36px;
            max-width: 480px;
        }
        .hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-hero-primary {
            padding: 14px 28px;
            background: #3b82f6;
            color: #fff;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
        }
        .btn-hero-primary:hover { background: #2563eb; color: #fff; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(59,130,246,0.3); }
        .btn-hero-secondary {
            padding: 14px 28px;
            background: transparent;
            color: #f1f5f9;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid rgba(255,255,255,0.15);
            transition: all 0.2s;
        }
        .btn-hero-secondary:hover { border-color: rgba(255,255,255,0.4); color: #fff; }

        /* Hero kart */
        .hero-card {
            background: #ffffff;
            border: 1px solid #e0f2fe;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 32px rgba(14,165,233,0.12);
        }
        .hero-card-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f0f9ff;
        }
        .dot { width: 10px; height: 10px; border-radius: 50%; }
        .dot-red { background: #ef4444; }
        .dot-yellow { background: #f59e0b; }
        .dot-green { background: #22c55e; }
        .mini-stat {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 14px;
            text-align: center;
        }
        .mini-stat .num { font-size: 24px; font-weight: 700; color: #0ea5e9; }
        .mini-stat .lbl { font-size: 11px; color: #64748b; margin-top: 2px; }
        .mini-randevu {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }
        .mini-randevu:last-child { margin-bottom: 0; }
        .tag-bekliyor { background: #fef3c7; color: #92400e; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .tag-tamam    { background: #d1fae5; color: #065f46; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }

        /* Özellikler */
        .features { padding: 80px 0; background: #ffffff; }
        .section-badge {
            display: inline-block;
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            color: #0284c7;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .section-title {
            font-size: clamp(28px, 4vw, 42px);
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
            margin-bottom: 12px;
        }
        .section-sub { color: #64748b; font-size: 16px; max-width: 500px; margin: 0 auto 50px; }
        .feat-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 28px;
            height: 100%;
            transition: border-color 0.2s, transform 0.2s, box-shadow 0.2s;
        }
        .feat-card:hover { border-color: #bae6fd; transform: translateY(-4px); box-shadow: 0 8px 24px rgba(14,165,233,0.1); }
        .feat-icon {
            width: 48px; height: 48px;
            background: #e0f2fe;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            margin-bottom: 16px;
        }
        .feat-card h5 { font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
        .feat-card p  { font-size: 13px; color: #64748b; line-height: 1.6; margin: 0; }

        /* Roller */
        .roles { padding: 80px 0; background: #f0f9ff; }
        .role-card {
            background: #ffffff;
            border: 1px solid #e0f2fe;
            border-radius: 14px;
            padding: 32px;
            height: 100%;
            text-align: center;
            transition: all 0.2s;
        }
        .role-card:hover { border-color: #7dd3fc; transform: translateY(-4px); box-shadow: 0 8px 24px rgba(14,165,233,0.1); }
        .role-icon { font-size: 40px; margin-bottom: 16px; }
        .role-card h5 { font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 10px; }
        .role-card ul { list-style: none; padding: 0; text-align: left; }
        .role-card ul li { font-size: 13px; color: #475569; padding: 5px 0; padding-left: 20px; position: relative; }
        .role-card ul li::before { content: "✓"; position: absolute; left: 0; color: #10b981; font-weight: 700; }

        /* CTA */
        .cta { padding: 80px 0; text-align: center; background: #ffffff; }
        .cta-box {
            background: linear-gradient(135deg, #e0f2fe 0%, #ecfdf5 100%);
            border: 1px solid #bae6fd;
            border-radius: 20px;
            padding: 60px 40px;
        }
        .cta h2 { font-size: 36px; font-weight: 800; color: #0f172a; margin-bottom: 12px; }
        .cta p  { color: #475569; font-size: 16px; margin-bottom: 28px; }

        /* Footer */
        footer {
            border-top: 1px solid #e2e8f0;
            padding: 28px 0;
            text-align: center;
            background: #f8fafc;
            color: #64748b;
            font-size: 13px;
        }
    </style>
</head>
<body class="landing-body">

    <!-- Navbar -->
    <?php $aktif_sayfa = 'anasayfa'; require 'navbar.php'; ?>

    <!-- Hero -->
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="hero-badge">✨ Modern Klinik Yönetimi</div>
                    <h1>Sağlığınızı <span>Dijital</span> Ortama Taşıyın</h1>
                    <p>BulutKlinik2 ile randevularınızı kolayca yönetin, doktorlarınızla bağlantıda kalın ve sağlık geçmişinize her yerden erişin.</p>
                    <div class="hero-btns">
                        <a href="kayit.php" class="btn-hero-primary">Ücretsiz Başlayın →</a>
                        <a href="login.php" class="btn-hero-secondary">Giriş Yap</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <!-- Sahte Dashboard Önizlemesi -->
                    <div class="hero-card">
                        <div class="hero-card-header">
                            <div class="dot dot-red"></div>
                            <div class="dot dot-yellow"></div>
                            <div class="dot dot-green"></div>
                            <span style="color:#475569; font-size:12px; margin-left:8px;">BulutKlinik2 Dashboard</span>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-4">
                                <div class="mini-stat">
                                    <div class="num"><?= $toplam_hasta ?>+</div>
                                    <div class="lbl">Kayıtlı Hasta</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mini-stat">
                                    <div class="num"><?= $toplam_doktor ?>+</div>
                                    <div class="lbl">Uzman Doktor</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mini-stat">
                                    <div class="num">7/24</div>
                                    <div class="lbl">Online Erişim</div>
                                </div>
                            </div>
                        </div>
                        <div style="font-size:11px; color:#64748b; margin-bottom:12px; text-transform:uppercase; letter-spacing:0.8px;">Neler Yapabilirsiniz?</div>
                        <div class="mini-randevu">
                            <span style="color:#475569;">📅 Online randevu alın</span>
                            <span class="tag-tamam">Kolay</span>
                        </div>
                        <div class="mini-randevu">
                            <span style="color:#475569;">💊 Reçetelerinizi görün</span>
                            <span class="tag-tamam">Güvenli</span>
                        </div>
                        <div class="mini-randevu">
                            <span style="color:#475569;">👨‍⚕️ Şikayete göre doktor seçin</span>
                            <span class="tag-bekliyor">Akıllı</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Özellikler -->
    <section class="features">
        <div class="container">
            <div class="text-center">
                <div class="section-badge">Özellikler</div>
                <h2 class="section-title">Her İhtiyacınız İçin Bir Çözüm</h2>
                <p class="section-sub">Modern klinik yönetiminin tüm araçları tek bir platformda.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feat-card">
                        <div class="feat-icon">📅</div>
                        <h5>Akıllı Randevu Sistemi</h5>
                        <p>Doktor müsaitliğine göre online randevu alın. Çakışma kontrolü otomatik yapılır.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feat-card">
                        <div class="feat-icon">💊</div>
                        <h5>Dijital Reçete</h5>
                        <p>Doktorunuzun yazdığı reçete ve muayene notlarına hesabınızdan anında erişin.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feat-card">
                        <div class="feat-icon">🔒</div>
                        <h5>Güvenli & Gizli</h5>
                        <p>Sağlık bilgileriniz şifrelenmiş olarak saklanır. Sadece siz ve doktorunuz görebilir.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feat-card">
                        <div class="feat-icon">👨‍⚕️</div>
                        <h5>Doktor Paneli</h5>
                        <p>Doktorlar kendi hasta listelerini, randevularını ve muayene geçmişlerini kolayca yönetir.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feat-card">
                        <div class="feat-icon">📊</div>
                        <h5>Admin Dashboard</h5>
                        <p>Klinik yöneticileri tüm sistemi tek ekrandan izler, kullanıcı ve doktor yönetimi yapar.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feat-card">
                        <div class="feat-icon">📱</div>
                        <h5>Her Cihazda Çalışır</h5>
                        <p>Telefon, tablet veya bilgisayardan aynı kolaylıkla erişin. Tam responsive tasarım.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Roller -->
    <section class="roles">
        <div class="container">
            <div class="text-center">
                <div class="section-badge">Kullanıcı Rolleri</div>
                <h2 class="section-title">Herkes İçin Özel Panel</h2>
                <p class="section-sub">Her kullanıcı sadece kendi yetkisindeki bilgilere erişir.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="role-card">
                        <div class="role-icon">🙋</div>
                        <h5>Hasta</h5>
                        <ul>
                            <li>Online randevu al</li>
                            <li>Randevularını görüntüle</li>
                            <li>Reçete ve muayene notlarını gör</li>
                            <li>Kişisel bilgilerini güncelle</li>
                            <li>Doktor listesini incele</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="role-card">
                        <div class="role-icon">👨‍⚕️</div>
                        <h5>Doktor</h5>
                        <ul>
                            <li>Günlük randevu takibi</li>
                            <li>Hasta bilgilerini görüntüle</li>
                            <li>Muayene notu ve reçete yaz</li>
                            <li>Çalışma saatlerini ayarla</li>
                            <li>Randevu onayla / iptal et</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="role-card">
                        <div class="role-icon">⚙️</div>
                        <h5>Admin</h5>
                        <ul>
                            <li>Tüm sistemi yönet</li>
                            <li>Doktor ve personel ekle</li>
                            <li>Kullanıcı rollerini ayarla</li>
                            <li>Randevu yönetimi</li>
                            <li>Hasta ve doktor listesi</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="container">
            <div class="cta-box">
                <h2>Hemen Başlayın</h2>
                <p>Ücretsiz hasta hesabı oluşturun, dakikalar içinde randevu alın.</p>
                <a href="kayit.php" class="btn-hero-primary" style="display:inline-block;">Hasta Kaydı Oluştur →</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>© 2026 BulutKlinik2 — Dijital Klinik Yönetim Sistemi</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>