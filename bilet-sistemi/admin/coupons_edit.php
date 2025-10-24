<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */
require_role_admin();

$coupon_id = filter_input(INPUT_GET, 'coupon_id', FILTER_VALIDATE_INT);
if (!$coupon_id) { redirect('coupons.php'); }

$stmt = $pdo->prepare('SELECT * FROM Coupons WHERE id = ?');
$stmt->execute([$coupon_id]);
$coupon = $stmt->fetch();
if (!$coupon) { redirect('coupons.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $discount_rate = (float)($_POST['discount_rate'] ?? 0);
    $usage_limit = (int)($_POST['usage_limit'] ?? 0);
    $expiry_date = trim($_POST['expiry_date'] ?? '');

    if ($discount_rate <= 0 || $usage_limit <= 0 || $expiry_date === '') {
        $errors[] = 'Alanlar geçerli olmalıdır.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE Coupons SET discount = ?, usage_limit = ?, expire_date = ? WHERE id = ?');
        $stmt->execute([$discount_rate, $usage_limit, $expiry_date, $coupon_id]);
        redirect('coupons.php');
    }
}
?>

<?php require_once __DIR__ . '/../inc/admin_header.php'; ?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Admin Paneli
        </a>
        <span class="breadcrumb-separator">→</span>
        <a href="coupons.php" class="breadcrumb-link">Kupon Yönetimi</a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Kupon Düzenle</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">✏️</span>
                Kupon Düzenle
            </h1>
            <p class="page-subtitle">Kupon bilgilerini güncelleyin</p>
        </div>
    </div>

    <div class="admin-content">
        <div class="admin-form-card">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="modern-form">
                <div class="form-group">
                    <label class="form-label">Kupon Kodu</label>
                    <input type="text" value="<?php echo e($coupon['code']); ?>" class="form-input" disabled>
                    <small class="form-help">Kupon kodu değiştirilemez</small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">İndirim Oranı (%)</label>
                        <input type="number" step="0.01" name="discount_rate" class="form-input" value="<?php echo e($coupon['discount']); ?>" required placeholder="Örn: 15.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kullanım Limiti</label>
                        <input type="number" name="usage_limit" class="form-input" value="<?php echo e($coupon['usage_limit']); ?>" required placeholder="Örn: 100">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Son Kullanma Tarihi</label>
                    <input type="date" name="expiry_date" class="form-input" value="<?php echo e($coupon['expire_date']); ?>" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Güncelle</span>
                    </button>
                    <a href="coupons.php" class="btn btn-secondary">
                        <span>❌ İptal</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>