-- database.sql
-- Bu dosyayı phpMyAdmin'den "Import" (İçe Aktar) ile çalıştıracaksın.

-- Veritabanını oluştur (varsa dokunma)
CREATE DATABASE IF NOT EXISTS klinik CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;

USE klinik;

-- Hastalar tablosu
CREATE TABLE IF NOT EXISTS hastalar (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    ad                  VARCHAR(255) NOT NULL,
    telefon             VARCHAR(50)  NOT NULL,
    tarih               DATE         NOT NULL,
    sikayet             TEXT         NULL,
    dogum_tarihi        DATE         NULL,
    cinsiyet            VARCHAR(20)  NULL,
    adres               TEXT         NULL,
    kan_grubu           VARCHAR(5)   NULL,
    olusturulma_tarihi  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Doktorlar tablosu
CREATE TABLE IF NOT EXISTS doktorlar (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    ad                  VARCHAR(255) NOT NULL,
    uzmanlik            VARCHAR(100) NOT NULL,
    telefon             VARCHAR(50)  NULL,
    email               VARCHAR(255) NOT NULL UNIQUE,
    deneyim_yil         INT          NULL,
    biyografi           TEXT         NULL,
    puan                DECIMAL(2,1) NOT NULL DEFAULT 0,
    yorum_sayisi        INT          NOT NULL DEFAULT 0,
    olusturulma_tarihi  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kullanıcılar tablosu (giriş hesapları: admin, resepsiyon, doktor, hasta)
CREATE TABLE IF NOT EXISTS kullanicilar (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    ad                  VARCHAR(255) NOT NULL,
    email               VARCHAR(255) NOT NULL UNIQUE,
    sifre               VARCHAR(255) NOT NULL,
    rol                 ENUM('admin','resepsiyon','doktor','hasta') NOT NULL,
    hasta_id            INT NULL,
    doktor_id           INT NULL,
    olusturulma_tarihi  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hasta_id)  REFERENCES hastalar(id)  ON DELETE CASCADE,
    FOREIGN KEY (doktor_id) REFERENCES doktorlar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Randevular tablosu
CREATE TABLE IF NOT EXISTS randevular (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    hasta_id            INT NOT NULL,
    doktor_id           INT NOT NULL,
    tarih               DATE NOT NULL,
    saat                TIME NOT NULL,
    notlar              TEXT NULL,
    durum               ENUM('bekliyor','tamamlandi','iptal') NOT NULL DEFAULT 'bekliyor',
    olusturulma_tarihi  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hasta_id)  REFERENCES hastalar(id)  ON DELETE CASCADE,
    FOREIGN KEY (doktor_id) REFERENCES doktorlar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Muayene notları / reçeteler
CREATE TABLE IF NOT EXISTS muayene_notlari (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    randevu_id          INT NOT NULL,
    hasta_id            INT NOT NULL,
    doktor_id           INT NOT NULL,
    tani                TEXT NULL,
    recete              TEXT NULL,
    notlar              TEXT NULL,
    olusturulma_tarihi  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (randevu_id) REFERENCES randevular(id) ON DELETE CASCADE,
    FOREIGN KEY (hasta_id)   REFERENCES hastalar(id)   ON DELETE CASCADE,
    FOREIGN KEY (doktor_id)  REFERENCES doktorlar(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Doktor değerlendirmeleri / yorumları
CREATE TABLE IF NOT EXISTS yorumlar (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    doktor_id           INT NOT NULL,
    hasta_id            INT NOT NULL,
    randevu_id          INT NOT NULL,
    puan                TINYINT NOT NULL,
    yorum               TEXT NULL,
    gorunum             TINYINT(1) NOT NULL DEFAULT 1,
    olusturulma_tarihi  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doktor_id)   REFERENCES doktorlar(id)  ON DELETE CASCADE,
    FOREIGN KEY (hasta_id)    REFERENCES hastalar(id)   ON DELETE CASCADE,
    FOREIGN KEY (randevu_id)  REFERENCES randevular(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Doktor haftalık müsaitlik / çalışma saatleri
CREATE TABLE IF NOT EXISTS doktor_musaitlik (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    doktor_id   INT NOT NULL,
    gun         ENUM('Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar') NOT NULL,
    baslangic   TIME NOT NULL,
    bitis       TIME NOT NULL,
    FOREIGN KEY (doktor_id) REFERENCES doktorlar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Şikayet -> Uzmanlık eşleştirme tablosu ("Doktor Bul" özelliği için)
CREATE TABLE IF NOT EXISTS sikayet_uzmanlik (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    sikayet   VARCHAR(100) NOT NULL,
    uzmanlik  VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

INSERT INTO sikayet_uzmanlik (sikayet, uzmanlik) VALUES
    ('Baş ağrısı',        'Nöroloji'),
    ('Baş dönmesi',       'Nöroloji'),
    ('Göğüs ağrısı',      'Kardiyoloji'),
    ('Çarpıntı',          'Kardiyoloji'),
    ('Karın ağrısı',      'Gastroenteroloji'),
    ('Mide bulantısı',    'Gastroenteroloji'),
    ('Eklem ağrısı',      'Ortopedi'),
    ('Bel ağrısı',        'Ortopedi'),
    ('Cilt döküntüsü',    'Dermatoloji'),
    ('Kaşıntı',           'Dermatoloji'),
    ('Boğaz ağrısı',      'Kulak Burun Boğaz'),
    ('Kulak ağrısı',      'Kulak Burun Boğaz'),
    ('Göz kızarıklığı',   'Göz Hastalıkları'),
    ('Görme bozukluğu',   'Göz Hastalıkları'),
    ('Ateş',              'Dahiliye'),
    ('Halsizlik',         'Dahiliye');

-- ADMIN GİRİŞİ (ilk kurulumda kullan, sonra Kullanıcılar sayfasından değiştir)
-- email: admin@klinik.com   şifre: Admin123
INSERT INTO kullanicilar (ad, email, sifre, rol) VALUES
    ('Sistem Yöneticisi', 'admin@klinik.com', '$2y$10$bOzngTesg.Q3G4ZaYJpk8u6FG1Ikk6j7SG.9JajLT4cduPV15Yfte', 'admin');
