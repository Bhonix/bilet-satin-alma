<?php
require_once 'security.php';
set_security_headers();
require_once 'functions.php';

// Kullanıcı giriş yaptıysa bakiye bilgisini al (sadece normal kullanıcılar için)
$user_balance = null;
if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'user') {
    // PDO'yu global'dan al
    $pdo = $GLOBALS['pdo'] ?? null;
    
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('SELECT balance FROM User WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user_data = $stmt->fetch();
            if ($user_data) {
                $user_balance = $user_data['balance'];
            }
        } catch (PDOException $e) {
            // Hata durumunda bakiye null kalır
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiletinOlsun</title>
    <meta name="description" content="Modern ve kullanıcı dostu otobüs bilet satış sistemi. Apple tarzı tasarım ile hayalinizdeki yolculuğa başlayın.">
    <meta name="keywords" content="otobüs bilet, seyahat, bilet satış, modern tasarım">
    <meta name="author" content="BiletinOlsun">
    
    <!-- Apple-style meta tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="BiletinOlsun">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚌</text></svg>">
    
    <!-- Apple-style CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <!-- Preload critical resources -->
    <link rel="preload" href="images/amerika.jpg" as="image">
    <link rel="preload" href="images/almanya.jpg" as="image">
    
    <!-- Apple-style fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <style>
        /* Critical CSS for above-the-fold content */
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'SF Pro Text', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #1d1d1f;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            overflow-x: hidden;
        }
        
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href='index.php' class="navbar-brand">BiletinOlsun</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <ul class="navbar-nav">
                <!-- Kullanıcı Giriş Yaptıysa -->
                <li><span class="nav-welcome">Hoş Geldin, <?php echo e($_SESSION['user_name']); ?></span></li>
                <?php if ($user_balance !== null): ?>
                    <li><span class="nav-balance">💰 <?php echo number_format($user_balance, 0, ',', '.'); ?> TL</span></li>
                <?php endif; ?>
                <?php if ($_SESSION['user_role'] === 'user'): ?>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="my_tickets.php">Biletlerim</a></li>
                <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                    <li><a href="admin/index.php" class="nav-admin">Admin Paneli</a></li>
                <?php elseif ($_SESSION['user_role'] === 'company_admin'): ?>
                    <li><a href="company-admin/index.php" class="nav-admin">Firma Paneli</a></li>
                    <li><a href="my_tickets.php">Biletlerim</a></li>
                <?php endif; ?>
                <li><a href="logout.php">Çıkış Yap</a></li>
            </ul>
        <?php else: ?>
            <!-- Ziyaretçi (Giriş Yapmadıysa) -->
            <div class="navbar-center">
                <ul class="navbar-nav">
                    <li><a href="register.php" class="btn-pill btn-pill--primary">Kayıt Ol</a></li>
                    <li><a href="login.php" class="btn-pill btn-pill--outline">Giriş Yap</a></li>
                </ul>
            </div>
        <?php endif; ?>
    </div>

</nav>

<main>

