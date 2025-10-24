<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($pdo) || $pdo === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

require_role_admin();

security_log("Admin panel access: " . ($_SESSION['user_name'] ?? 'Unknown'), 'INFO');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    security_log("Unauthorized admin access attempt from user: " . ($_SESSION['user_id'] ?? 'Unknown'), 'WARNING');
    redirect('../login.php');
}

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    security_log("Admin session timeout: " . ($_SESSION['user_name'] ?? 'Unknown'), 'INFO');
    session_destroy();
    redirect('../login.php');
}
$_SESSION['last_activity'] = time();

set_security_headers();
?>

<?php require_once __DIR__ . '/../inc/admin_header.php'; ?>

<div class="admin-container">
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="admin-header-content">
            <div class="admin-title-section">
                <h1 class="admin-title">
                    <span class="admin-icon">⚡</span>
                    Admin Paneli
                </h1>
                <p class="admin-subtitle">Sistem yönetimi ve yetkili işlemler</p>
            </div>
            <div class="admin-user-info">
                <div class="user-avatar">
                    <span class="avatar-icon">👤</span>
                </div>
                <div class="user-details">
                    <h3><?php echo e($_SESSION['user_name']); ?></h3>
                    <p class="user-role">Sistem Yöneticisi</p>
                    <small class="last-login">Son giriş: <?php echo date('d.m.Y H:i', $_SESSION['last_activity']); ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Dashboard -->
    <div class="admin-dashboard">
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">🏢</div>
                <div class="stat-content">
                    <h3><?php 
                        $company_count = $pdo->query('SELECT COUNT(*) FROM Bus_Company')->fetchColumn();
                        echo $company_count;
                    ?></h3>
                    <p>Aktif Firma</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <h3><?php 
                        $user_count = $pdo->query('SELECT COUNT(*) FROM User WHERE role = "user"')->fetchColumn();
                        echo $user_count;
                    ?></h3>
                    <p>Kayıtlı Kullanıcı</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🚌</div>
                <div class="stat-content">
                    <h3><?php 
                        $trip_count = $pdo->query('SELECT COUNT(*) FROM Trips')->fetchColumn();
                        echo $trip_count;
                    ?></h3>
                    <p>Toplam Sefer</p>
                </div>
            </div>
        </div>

        <div class="dashboard-actions">
            <h2 class="section-title">Yönetim Paneli</h2>
            <div class="action-grid">
                <div class="action-card">
                    <div class="action-icon">🏢</div>
                    <div class="action-content">
                        <h3>Firma Yönetimi</h3>
                        <p>Otobüs firmalarını ekle, düzenle ve sil. Firma bilgilerini yönetin.</p>
                        <div class="action-stats">
                            <span class="stat-badge"><?php echo $company_count; ?> Firma</span>
                        </div>
                    </div>
                    <a href="companies.php" class="action-button">
                        <span>Firmaları Yönet</span>
                        <span class="button-icon">→</span>
                    </a>
                </div>

                <div class="action-card">
                    <div class="action-icon">👥</div>
                    <div class="action-content">
                        <h3>Kullanıcı Yönetimi</h3>
                        <p>Firma admin kullanıcıları oluştur ve ata. Kullanıcı rollerini yönetin.</p>
                        <div class="action-stats">
                            <span class="stat-badge"><?php echo $user_count; ?> Kullanıcı</span>
                        </div>
                    </div>
                    <a href="users_firmadmins.php" class="action-button">
                        <span>Kullanıcıları Yönet</span>
                        <span class="button-icon">→</span>
                    </a>
                </div>


                <div class="action-card">
                    <div class="action-icon">📊</div>
                    <div class="action-content">
                        <h3>Sistem İstatistikleri</h3>
                        <p>Sistem performansı ve kullanım istatistiklerini görüntüleyin.</p>
                        <div class="action-stats">
                            <span class="stat-badge"><?php echo $trip_count; ?> Sefer</span>
                        </div>
                    </div>
                    <a href="statistics.php" class="action-button">
                        <span>İstatistikleri Gör</span>
                        <span class="button-icon">→</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>


