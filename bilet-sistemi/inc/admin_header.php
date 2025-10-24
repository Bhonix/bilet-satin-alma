<?php
require_once 'security.php';
set_security_headers();
require_once 'functions.php';

// Admin'lerde bakiye gösterilmez
$user_balance = null;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Paneli - BiletinOlsun</title>
    <meta name="description" content="BiletinOlsun Admin Paneli - Sistem yönetimi ve yetkili işlemler">
    <meta name="keywords" content="admin panel, sistem yönetimi, bilet sistemi">
    <meta name="author" content="BiletinOlsun">
    
    <!-- Apple-style meta tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Admin Paneli">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>⚡</text></svg>">
    
    <!-- Apple-style CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    
    <!-- Apple-style fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <style>
        /* Admin Panel Specific Styles */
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
        
        .admin-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 1rem 0;
        }
        
        .admin-navbar .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1d1d1f;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .admin-brand:hover {
            color: #007AFF;
            text-decoration: none;
        }
        
        .admin-nav-links {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .admin-nav-links li {
            margin: 0;
        }
        
        .admin-nav-links a {
            color: #007AFF;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .admin-nav-links a:hover {
            background: rgba(0, 122, 255, 0.1);
            color: #007AFF;
            text-decoration: none;
        }
        
        .admin-user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(0, 122, 255, 0.05);
            padding: 0.75rem 1rem;
            border-radius: 12px;
            border: 1px solid rgba(0, 122, 255, 0.1);
        }
        
        .admin-user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #007AFF, #AF52DE);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: white;
            box-shadow: 0 2px 8px rgba(0, 122, 255, 0.3);
        }
        
        .admin-user-details h4 {
            margin: 0;
            font-size: 0.9rem;
            font-weight: 600;
            color: #1d1d1f;
        }
        
        .admin-user-details p {
            margin: 0;
            font-size: 0.8rem;
            color: #007AFF;
            font-weight: 500;
        }
        
        .admin-balance {
            color: #34C759;
            font-size: 0.9rem;
            font-weight: 600;
            background: rgba(52, 199, 89, 0.1);
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            border: 1px solid rgba(52, 199, 89, 0.2);
        }
        
        /* Main content spacing */
        main {
            margin-top: 80px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-navbar .container {
                padding: 0 1rem;
            }
            
            .admin-nav-links {
                gap: 1rem;
            }
            
            .admin-user-info {
                flex-direction: column;
                gap: 0.5rem;
                text-align: center;
            }
            
            .admin-user-details h4,
            .admin-user-details p {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>

<nav class="admin-navbar">
    <div class="container">
        <a href="../index.php" class="admin-brand">
            <span>⚡</span>
            BiletinOlsun Admin
        </a>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <ul class="admin-nav-links">
                <li><a href="companies.php">🏢 Firmalar</a></li>
                <li><a href="users_firmadmins.php">👥 Kullanıcılar</a></li>
                <li><a href="../logout.php">🚪 Çıkış</a></li>
            </ul>
            
            <div class="admin-user-info">
                <div class="admin-user-avatar">
                    <span>👤</span>
                </div>
                <div class="admin-user-details">
                    <h4><?php echo e($_SESSION['user_name']); ?></h4>
                    <p>Sistem Yöneticisi</p>
                </div>
                <?php if ($user_balance !== null): ?>
                    <div class="admin-balance">💰 <?php echo number_format($user_balance, 0, ',', '.'); ?> TL</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <ul class="admin-nav-links">
                <li><a href="../login.php">Giriş Yap</a></li>
            </ul>
        <?php endif; ?>
    </div>
</nav>

<main>
