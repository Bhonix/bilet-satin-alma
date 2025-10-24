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

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Güvenlik hatası. Lütfen sayfayı yenileyin.';
        security_log("CSRF token mismatch in user create", 'WARNING');
    }
    
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '', 'email');
    $password = $_POST['password'] ?? '';
    $company_id = trim($_POST['company_id'] ?? '');
    
    if (empty($full_name)) {
        $errors[] = 'Ad Soyad zorunludur.';
    } elseif (strlen($full_name) < 2) {
        $errors[] = 'Ad Soyad en az 2 karakter olmalıdır.';
    } elseif (strlen($full_name) > 100) {
        $errors[] = 'Ad Soyad en fazla 100 karakter olabilir.';
    }
    
    if (empty($email)) {
        $errors[] = 'E-posta zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçersiz e-posta formatı.';
    }
    
    if (empty($password)) {
        $errors[] = 'Şifre zorunludur.';
    } else {
        $password_errors = validate_password($password);
        $errors = array_merge($errors, $password_errors);
    }
    
    if (empty($company_id)) {
        $errors[] = 'Firma seçimi zorunludur.';
    }
    
    // E-posta benzersizlik kontrolü
    if (!empty($email)) {
        $stmt = $pdo->prepare('SELECT id FROM User WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
        }
    }
    
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO User (full_name, email, password, role, company_id, balance) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$full_name, $email, $hashed_password, 'company_admin', $company_id, 0]);
            
            security_log("Company admin created: $email for company $company_id", 'INFO');
            $_SESSION['success_message'] = "Firma admin kullanıcısı başarıyla oluşturuldu.";
            redirect('users_firmadmins.php');
        } catch (PDOException $e) {
            $errors[] = 'Bir sistem hatası oluştu, lütfen daha sonra tekrar deneyin.';
            security_log("User creation error: " . $e->getMessage(), 'ERROR');
        }
    }
}

// Tüm firmaları al
$companies = $pdo->query('SELECT * FROM Bus_Company ORDER BY name ASC')->fetchAll();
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
        <a href="users_firmadmins.php" class="breadcrumb-link">Firma Admin Kullanıcıları</a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Yeni Admin Ekle</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">👤</span>
                Yeni Firma Admin Ekle
            </h1>
            <p class="page-subtitle">Sisteme yeni firma admin kullanıcısı ekleyin</p>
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
                    <label class="form-label">Ad Soyad</label>
                    <input type="text" name="full_name" class="form-input" required 
                           value="<?php echo e($_POST['full_name'] ?? ''); ?>" placeholder="Örn: Ahmet Yılmaz">
                </div>
                <div class="form-group">
                    <label class="form-label">E-posta</label>
                    <input type="email" name="email" class="form-input" required 
                           value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="Örn: admin@firma.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Şifre</label>
                    <input type="password" name="password" class="form-input" required 
                           placeholder="Güçlü bir şifre girin">
                </div>
                <div class="form-group">
                    <label class="form-label">Firma</label>
                    <select name="company_id" class="form-select" required>
                        <option value="">Firma Seçin</option>
                        <?php foreach ($companies as $company): ?>
                            <option value="<?php echo $company['id']; ?>" 
                                    <?php echo ($_POST['company_id'] ?? '') === $company['id'] ? 'selected' : ''; ?>>
                                <?php echo e($company['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Admin'i Kaydet</span>
                    </button>
                    <a href="users_firmadmins.php" class="btn btn-secondary">
                        <span>❌ İptal</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>
