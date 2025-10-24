<?php
require_once 'inc/security.php';
require_once 'inc/functions.php';

secure_session_start();

// Kullanıcı giriş yapmışsa çıkış işlemini logla
if (isset($_SESSION['user_id'])) {
    security_log("User logout: " . ($_SESSION['user_name'] ?? 'Unknown'), 'INFO');
}

// Session'ı tamamen temizle
session_destroy();

// Yeni session başlat
session_start();

// Başarı mesajı
$_SESSION['success_message'] = "Başarıyla çıkış yaptınız.";

// Ana sayfaya yönlendir
redirect('index.php');
?>