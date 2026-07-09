<?php
/**
 * logout.php
 * Kullanıcıyı çıkış yaptırır.
 * Session'daki tüm bilgileri siler, login sayfasına yönlendirir.
 */

session_start();
session_destroy(); // Tüm session verilerini sil

header('Location: login.php');
exit;