<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

require_role_company_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Güvenlik hatası. Lütfen sayfayı yenileyin.';
        security_log("CSRF token mismatch in coupon create", 'WARNING');
    }
    
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $discount = filter_var($_POST['discount'] ?? 0, FILTER_VALIDATE_FLOAT);
    $usage_limit = filter_var($_POST['usage_limit'] ?? 0, FILTER_VALIDATE_INT);
    $expire_date = trim($_POST['expire_date'] ?? '');
    
    if (empty($code)) {
        $errors[] = 'Kupon kodu zorunludur.';
    } elseif (strlen($code) < 3) {
        $errors[] = 'Kupon kodu en az 3 karakter olmalıdır.';
    } elseif (strlen($code) > 20) {
        $errors[] = 'Kupon kodu en fazla 20 karakter olabilir.';
    } elseif (!preg_match('/^[A-Z0-9]+$/', $code)) {
        $errors[] = 'Kupon kodu sadece büyük harf ve rakam içerebilir.';
    }
    
    if ($discount === false || $discount < 1 || $discount > 100) {
        $errors[] = 'İndirim oranı 1-100 arasında olmalıdır.';
    }
    
    if ($usage_limit === false || $usage_limit < 1 || $usage_limit > 10000) {
        $errors[] = 'Kullanım limiti 1-10000 arasında olmalıdır.';
    }
    
    if (empty($expire_date)) {
        $errors[] = 'Son kullanma tarihi zorunludur.';
    } elseif (strtotime($expire_date) <= time()) {
        $errors[] = 'Son kullanma tarihi gelecekte olmalıdır.';
    }
    
    // Kupon kodu benzersizlik kontrolü
    if (!empty($code)) {
        $stmt = $pdo->prepare('SELECT id FROM Coupons WHERE code = ?');
        $stmt->execute([$code]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu kupon kodu zaten kullanılıyor.';
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO Coupons (code, discount, usage_limit, expire_date) VALUES (?, ?, ?, ?)');
            $stmt->execute([$code, $discount, $usage_limit, $expire_date]);
            
            security_log("Coupon created: $code with $discount% discount", 'INFO');
            $_SESSION['success_message'] = "Kupon başarıyla oluşturuldu.";
            redirect('coupons.php');
        } catch (PDOException $e) {
            $errors[] = 'Bir sistem hatası oluştu, lütfen daha sonra tekrar deneyin.';
            security_log("Coupon creation error: " . $e->getMessage(), 'ERROR');
        }
    }
}
?>

<?php require_once __DIR__ . '/../inc/company_header.php'; ?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Firma Paneli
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
                Yeni Kupon Ekle
            </h1>
            <p class="page-subtitle">İndirim kuponu oluşturun</p>
        </div>
    </div>

    <div class="admin-content">
        <div class="admin-form-card">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <p><?php echo $_SESSION['success_message']; ?></p>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <p><?php echo $_SESSION['error_message']; ?></p>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="modern-form">
                <?php echo csrf_token_input(); ?>
                <div class="form-group">
                    <label class="form-label">Kupon Kodu</label>
                    <input type="text" name="code" class="form-input" required 
                           value="<?php echo e($_POST['code'] ?? ''); ?>" 
                           placeholder="Örn: SUMMER20" maxlength="20" 
                           style="text-transform: uppercase;">
                    <small style="color: #86868b; font-size: 0.8rem;">Sadece büyük harf ve rakam kullanın</small>
                </div>
                <div class="form-group">
                    <label class="form-label">İndirim Oranı (%)</label>
                    <input type="number" name="discount" class="form-input" required 
                           value="<?php echo $_POST['discount'] ?? ''; ?>" 
                           min="1" max="100" placeholder="Örn: 20">
                </div>
                <div class="form-group">
                    <label class="form-label">Kullanım Limiti</label>
                    <input type="number" name="usage_limit" class="form-input" required 
                           value="<?php echo $_POST['usage_limit'] ?? ''; ?>" 
                           min="1" max="10000" placeholder="Örn: 100">
                </div>
                <div class="form-group">
                    <label class="form-label">Son Kullanma Tarihi</label>
                    <input type="datetime-local" name="expire_date" class="form-input" required 
                           value="<?php echo $_POST['expire_date'] ?? ''; ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Kuponu Kaydet</span>
                    </button>
                    <a href="coupons.php" class="btn btn-secondary">
                        <span>❌ İptal</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Kupon kodunu otomatik büyük harfe çevir
document.querySelector('input[name="code"]').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

<?php require_once __DIR__ . '/../inc/company_footer.php'; ?>
