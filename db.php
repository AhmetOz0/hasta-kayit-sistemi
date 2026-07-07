<?php
/**
 * db.php
 * Veritabanına bağlantıyı kurar. Diğer dosyalar bunu "require" ile çağırır.
 *
 * PDO nedir? PHP'nin farklı veritabanlarıyla (MySQL, PostgreSQL, SQLite...)
 * konuşmak için kullandığı ortak bir "arayüz" (kütüphane). Neredeyse her
 * PHP projesinde PDO ya da benzeri bir katman görürsün.
 */

$host   = '127.0.0.1';   // MySQL'in çalıştığı adres (XAMPP'te kendi bilgisayarın)
$dbname = 'klinik';      // database.sql'de oluşturduğumuz veritabanı adı
$user   = 'root';        // XAMPP'in varsayılan MySQL kullanıcısı
$pass   = '';            // XAMPP'te varsayılan olarak şifre boştur

try {
    // charset=utf8mb4 => Türkçe karakterlerin bozulmadan saklanması için şart.
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            // Bir SQL hatası olursa PHP sessizce devam etmesin, hata fırlatsın.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Sorgu sonuçları otomatik olarak ['sutun' => 'deger'] şeklinde dizi olsun.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Bağlantı kurulamazsa (MySQL kapalı, şifre yanlış vb.) anlaşılır bir hata göster.
    die('Veritabanına bağlanılamadı: ' . $e->getMessage());
}
