<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($pdo) || $pdo === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

require_role_admin();
?>

<?php require_once __DIR__ . '/../inc/admin_header.php'; ?>

<?php
$coupons = $pdo->query('SELECT c.*, COUNT(uc.id) as used_count FROM Coupons c LEFT JOIN User_Coupons uc ON c.id = uc.coupon_id GROUP BY c.id ORDER BY c.created_at DESC')->fetchAll();
?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Admin Paneli
        </a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Kupon Yönetimi</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">🎫</span>
                Kupon Yönetimi
            </h1>
            <p class="page-subtitle">İndirim kuponları oluştur ve yönet</p>
        </div>
        <a href="coupons_create.php" class="btn btn-primary btn-create">
            <span>+ Yeni Kupon Ekle</span>
        </a>
    </div>

    <div class="admin-content">
        <?php if (count($coupons) > 0): ?>
            <div class="coupons-grid">
                <?php foreach ($coupons as $c): ?>
                    <div class="coupon-card">
                        <div class="coupon-header">
                            <div class="coupon-code">
                                <span class="code-icon">🎫</span>
                                <h3 class="code-text"><?php echo e($c['code']); ?></h3>
                            </div>
                            <div class="coupon-discount">
                                <span class="discount-percent">%<?php echo e($c['discount']); ?></span>
                                <span class="discount-label">İndirim</span>
                            </div>
                        </div>
                        <div class="coupon-stats">
                            <div class="stat-item">
                                <span class="stat-label">Kullanım</span>
                                <span class="stat-value"><?php echo e($c['used_count']); ?>/<?php echo e($c['usage_limit']); ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Son Kullanma</span>
                                <span class="stat-value"><?php echo date('d.m.Y', strtotime($c['expire_date'])); ?></span>
                            </div>
                        </div>
                        <div class="coupon-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo min(100, ($c['used_count'] / $c['usage_limit']) * 100); ?>%"></div>
                            </div>
                            <span class="progress-text"><?php echo round(($c['used_count'] / $c['usage_limit']) * 100, 1); ?>% kullanıldı</span>
                        </div>
                        <div class="coupon-actions">
                            <a href="coupons_edit.php?coupon_id=<?php echo $c['id']; ?>" class="btn btn-secondary btn-sm">
                                <span>✏️ Düzenle</span>
                            </a>
                            <a href="coupons_delete.php?coupon_id=<?php echo $c['id']; ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('Bu kuponu silmek istediğinizden emin misiniz?')">
                                <span>🗑️ Sil</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🎫</div>
                <h3>Henüz kupon bulunmuyor</h3>
                <p>İlk kuponu oluşturmak için yukarıdaki butona tıklayın.</p>
                <a href="coupons_create.php" class="btn btn-primary">İlk Kuponu Oluştur</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>


