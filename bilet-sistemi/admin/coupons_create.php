<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */
require_role_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $discount_rate = (float)($_POST['discount_rate'] ?? 0);
    $usage_limit = (int)($_POST['usage_limit'] ?? 0);
    $expiry_date = trim($_POST['expiry_date'] ?? '');

    if ($coupon_code === '' || $discount_rate <= 0 || $usage_limit <= 0 || $expiry_date === '') {
        $errors[] = 'Tüm alanlar zorunludur ve geçerli olmalıdır.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO Coupons (code, discount, usage_limit, expire_date) VALUES (?, ?, ?, ?)');
        try {
            $stmt->execute([$coupon_code, $discount_rate, $usage_limit, $expiry_date]);
            redirect('coupons.php');
        } catch (PDOException $e) {
            $errors[] = 'Kupon kodu zaten mevcut olabilir.';
        }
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
        <span class="breadcrumb-current">Yeni Kupon</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">🎫</span>
                Yeni Kupon Oluştur
            </h1>
            <p class="page-subtitle">İndirim kuponu oluşturun</p>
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
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kupon Kodu</label>
                        <input type="text" name="coupon_code" class="form-input" required placeholder="Örn: YAZ2024">
                    </div>
                    <div class="form-group">
                        <label class="form-label">İndirim Oranı (%)</label>
                        <input type="number" step="0.01" name="discount_rate" class="form-input" required placeholder="Örn: 15.00">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kullanım Limiti</label>
                        <input type="number" name="usage_limit" class="form-input" required placeholder="Örn: 100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Son Kullanma Tarihi</label>
                        <input type="date" name="expiry_date" class="form-input" required>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Kuponu Oluştur</span>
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