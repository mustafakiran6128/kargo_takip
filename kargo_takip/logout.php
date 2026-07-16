<?php
// 1. Session oturumunu başlat
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// 2. Tüm session verilerini temizle ve oturumu kapat
$_SESSION = array();
session_destroy();

// 3. Kullanıcıyı giriş ekranına geri fırlat
header("Location: login.php");
exit;
?>
