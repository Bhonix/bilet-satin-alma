<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */
require_role_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = trim($_POST['company_name'] ?? '');
    $logo_path = trim($_POST['logo_path'] ?? '');
    
    if ($company_name === '') { $errors[] = 'Firma adı zorunludur.'; }
    
    // Firma adı benzersizlik kontrolü
    if ($company_name !== '') {
        $stmt = $pdo->prepare('SELECT id FROM Bus_Company WHERE name = ?');
        $stmt->execute([$company_name]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu firma adı zaten kullanılıyor.';
        }
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO Bus_Company (name, logo_path) VALUES (?, ?)');
        $stmt->execute([$company_name, $logo_path]);
        redirect('companies.php');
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
        <span class="breadcrumb-current">Yeni Firma</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">🏢</span>
                Yeni Firma Ekle
            </h1>
            <p class="page-subtitle">Sisteme yeni otobüs firması ekleyin</p>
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
                    <label class="form-label">Firma Adı</label>
                    <input type="text" name="company_name" class="form-input" required placeholder="Örn: Metro Turizm">
                </div>
                <div class="form-group">
                    <label class="form-label">Logo URL (İsteğe Bağlı)</label>
                    <input type="url" name="logo_path" class="form-input" placeholder="https://example.com/logo.png">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Firmayı Kaydet</span>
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