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
$companies = $pdo->query('SELECT * FROM Bus_Company ORDER BY created_at DESC')->fetchAll();
?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Admin Paneli
        </a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Firma Yönetimi</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">🏢</span>
                Firma Yönetimi
            </h1>
            <p class="page-subtitle">Otobüs firmalarını ekle, düzenle ve sil</p>
        </div>
        <a href="companies_create.php" class="btn btn-primary btn-create">
            <span>+ Yeni Firma Ekle</span>
        </a>
    </div>

    <div class="admin-content">
        <?php if (count($companies) > 0): ?>
            <div class="companies-grid">
                <?php foreach ($companies as $c): ?>
                    <div class="company-card">
                        <div class="company-header">
                            <div class="company-logo">
                                <?php if ($c['logo_path']): ?>
                                    <img src="<?php echo e($c['logo_path']); ?>" alt="<?php echo e($c['name']); ?>" class="logo-image">
                                <?php else: ?>
                                    <div class="logo-placeholder">🏢</div>
                                <?php endif; ?>
                            </div>
                            <div class="company-info">
                                <h3 class="company-name"><?php echo e($c['name']); ?></h3>
                                <p class="company-id">ID: <?php echo e($c['id']); ?></p>
                                <p class="company-date">Oluşturulma: <?php echo date('d.m.Y', strtotime($c['created_at'])); ?></p>
                            </div>
                        </div>
                        <div class="company-actions">
                            <a href="companies_edit.php?company_id=<?php echo $c['id']; ?>" class="btn btn-secondary btn-sm">
                                <span>✏️ Düzenle</span>
                            </a>
                            <a href="companies_delete.php?company_id=<?php echo $c['id']; ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('Bu firmayı silmek istediğinizden emin misiniz?')">
                                <span>🗑️ Sil</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🏢</div>
                <h3>Henüz firma bulunmuyor</h3>
                <p>İlk firmayı eklemek için yukarıdaki butona tıklayın.</p>
                <a href="companies_create.php" class="btn btn-primary">İlk Firmayı Ekle</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>


