-- database.sql
-- Bu dosyayı phpMyAdmin'den "Import" (İçe Aktar) ile çalıştıracaksın.

-- Veritabanını oluştur (varsa dokunma)
CREATE DATABASE IF NOT EXISTS klinik CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;

USE klinik;

-- Hastalar tablosu
CREATE TABLE IF NOT EXISTS hastalar (
    id                INT AUTO_INCREMENT PRIMARY KEY,   -- her hastaya otomatik, benzersiz numara
    ad                VARCHAR(255) NOT NULL,
    telefon           VARCHAR(50)  NOT NULL,
    tarih             DATE         NOT NULL,
    sikayet           TEXT         NULL,
    olusturulma_tarihi TIMESTAMP   DEFAULT CURRENT_TIMESTAMP  -- kayıt ne zaman eklendi, otomatik dolar
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
