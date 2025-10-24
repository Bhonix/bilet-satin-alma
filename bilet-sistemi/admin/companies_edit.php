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

$company_id = trim($_GET['company_id'] ?? '');
if (!$company_id) {
    redirect('companies.php');
}

$stmt = $pdo->prepare('SELECT * FROM Bus_Company WHERE id = ?');
$stmt->execute([$company_id]);
$company = $stmt->fetch();

if (!$company) {
    redirect('companies.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Güvenlik hatası. Lütfen sayfayı yenileyin.';
        security_log("CSRF token mismatch in company edit", 'WARNING');
    }
    
    $company_name = sanitize_input($_POST['company_name'] ?? '');
    $logo_path = sanitize_input($_POST['logo_path'] ?? '', 'url');
    
    if (empty($company_name)) {
        $errors[] = 'Firma adı zorunludur.';
    } elseif (strlen($company_name) < 2) {
        $errors[] = 'Firma adı en az 2 karakter olmalıdır.';
    } elseif (strlen($company_name) > 100) {
        $errors[] = 'Firma adı en fazla 100 karakter olabilir.';
    }
    
    // Firma adı benzersizlik kontrolü (kendi adı hariç)
    if (!empty($company_name) && $company_name !== $company['name']) {
        $stmt = $pdo->prepare('SELECT id FROM Bus_Company WHERE name = ? AND id != ?');
        $stmt->execute([$company_name, $company_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu firma adı zaten kullanılıyor.';
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('UPDATE Bus_Company SET name = ?, logo_path = ? WHERE id = ?');
            $stmt->execute([$company_name, $logo_path, $company_id]);
            
            security_log("Company updated: $company_name (ID: $company_id)", 'INFO');
            $_SESSION['success_message'] = "Firma başarıyla güncellendi.";
            redirect('companies.php');
        } catch (PDOException $e) {
            $errors[] = 'Bir sistem hatası oluştu, lütfen daha sonra tekrar deneyin.';
            security_log("Company update error: " . $e->getMessage(), 'ERROR');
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
        <a href="companies.php" class="breadcrumb-link">Firma Yönetimi</a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Firma Düzenle</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">✏️</span>
                Firma Düzenle
            </h1>
            <p class="page-subtitle">Firma bilgilerini güncelleyin</p>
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
                <?php echo csrf_token_input(); ?>
                <div class="form-group">
                    <label class="form-label">Firma Adı</label>
                    <input type="text" name="company_name" class="form-input" required 
                           value="<?php echo e($company['name']); ?>" placeholder="Örn: Metro Turizm">
                </div>
                <div class="form-group">
                    <label class="form-label">Logo URL (İsteğe Bağlı)</label>
                    <input type="url" name="logo_path" class="form-input" 
                           value="<?php echo e($company['logo_path']); ?>" placeholder="https://example.com/logo.png">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Değişiklikleri Kaydet</span>
                    </button>
                    <a href="companies.php" class="btn btn-secondary">
                        <span>❌ İptal</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>