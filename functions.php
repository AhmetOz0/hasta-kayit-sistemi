<?php
/**
 * functions.php
 * Yardımcı fonksiyonlar burada. Artık veriyi JSON dosyası yerine
 * MySQL veritabanında saklıyoruz. Fonksiyon isimleri AYNI kaldı,
 * bu yüzden index.php'de HİÇBİR ŞEYİ değiştirmemize gerek yok.
 */

require 'db.php';   // $pdo bağlantısını içeri al


/**
 * Tüm hastaları veritabanından okur ve dizi (array) olarak döner.
 */
function hastalari_getir(): array
{
    global $pdo;   // db.php'de oluşturulan bağlantıyı bu fonksiyonun içine getir

    // query(): hazır, değişken içermeyen sabit bir SQL çalıştırır.
    // ORDER BY tarih => randevu tarihine göre sıralı gelsin.
    $sonuc = $pdo->query('SELECT * FROM hastalar ORDER BY tarih ASC');

    // fetchAll(): tüm satırları PHP dizisine çevirir.
    return $sonuc->fetchAll();
}


/**
 * Yeni bir hasta ekler.
 *
 * DİKKAT — SQL Injection'a karşı koruma:
 * Sorguya değerleri DOĞRUDAN yapıştırmıyoruz (örn: "... VALUES ('$ad', ...)").
 * Bunun yerine ":ad" gibi "yer tutucular" (placeholder) kullanıyoruz,
 * gerçek değerleri ayrı bir adımda (execute içinde) gönderiyoruz.
 * Böylece kullanıcı ad alanına SQL kodu yazsa bile, o kod hiçbir zaman
 * komut olarak çalışmaz, sadece düz metin olarak saklanır.
 */
function hasta_ekle(string $ad, string $telefon, string $tarih, string $sikayet): void
{
    global $pdo;

    // prepare(): sorguyu hazırla (henüz çalıştırma).
    $stmt = $pdo->prepare(
        'INSERT INTO hastalar (ad, telefon, tarih, sikayet) 
         VALUES (:ad, :telefon, :tarih, :sikayet)'
    );

    // execute(): yer tutucuların yerine gerçek değerleri koyup çalıştır.
    $stmt->execute([
        'ad'      => $ad,
        'telefon' => $telefon,
        'tarih'   => $tarih,
        'sikayet' => $sikayet,
    ]);
}


/**
 * id'si verilen hastanın bilgilerini günceller.
 */
function hasta_guncelle(string $id, string $ad, string $telefon, string $tarih, string $sikayet): void
{
    global $pdo;

    $stmt = $pdo->prepare(
        'UPDATE hastalar 
         SET ad = :ad, telefon = :telefon, tarih = :tarih, sikayet = :sikayet 
         WHERE id = :id'
    );

    $stmt->execute([
        'id'      => $id,
        'ad'      => $ad,
        'telefon' => $telefon,
        'tarih'   => $tarih,
        'sikayet' => $sikayet,
    ]);
}


/**
 * id'si verilen tek bir hastayı döner. Bulunamazsa null döner.
 */
function hasta_bul(string $id): ?array
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT * FROM hastalar WHERE id = :id');
    $stmt->execute(['id' => $id]);

    // fetch(): tek bir satır döner (fetchAll gibi hepsini değil).
    // Bulunamazsa PDO false döner, biz onu null'a çeviriyoruz.
    $satir = $stmt->fetch();
    return $satir !== false ? $satir : null;
}


/**
 * id'si verilen hastayı siler.
 */
function hasta_sil(string $id): void
{
    global $pdo;

    $stmt = $pdo->prepare('DELETE FROM hastalar WHERE id = :id');
    $stmt->execute(['id' => $id]);
}


/**
 * Ekranda gösterilecek metni güvenli hale getirir.
 * Kullanıcının yazdığı bir şeyi doğrudan ekrana basmak TEHLİKELİDİR (XSS açığı).
 * Bu fonksiyon < > " gibi karakterleri zararsız hale getirir.
 * (Bu fonksiyon veritabanıyla ilgili değil, değişmeden aynen kalıyor.)
 */
function guvenli(string $metin): string
{
    return htmlspecialchars($metin, ENT_QUOTES, 'UTF-8');
}
