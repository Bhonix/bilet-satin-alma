<?php
require_once 'inc/db.php';

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

require_once 'inc/functions.php';
require_once 'inc/security.php';

secure_session_start();

require_once 'inc/header.php';

if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$errors = [];
$email = '';

// Timeout mesajını kontrol et
if (isset($_SESSION['timeout_message'])) {
    $errors[] = $_SESSION['timeout_message'];
    unset($_SESSION['timeout_message']);
}

// Eğer form POST metodu ile gönderildiyse
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Güvenlik hatası. Lütfen sayfayı yenileyin.';
        security_log("CSRF token mismatch in login", 'WARNING');
    }
    
    $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!check_brute_force($client_ip)) {
        $errors[] = 'Çok fazla başarısız deneme. 15 dakika sonra tekrar deneyin.';
        security_log("Brute force attempt from IP: $client_ip", 'WARNING');
    }
    
    $email = sanitize_input($_POST['email'] ?? '', 'email');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'E-posta ve şifre alanları zorunludur.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT * FROM User WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Başarılı giriş logu
            security_log("Successful login for user: {$user['email']}", 'INFO');
            
            // Oturum (Session) bilgilerini ayarla
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['company_id'] = $user['company_id'];

            if ($user['role'] === 'admin') { // Admin
                redirect('admin/index.php');
            } elseif ($user['role'] === 'company_admin') { // Firma Admin
                redirect('company-admin/index.php');
            } else { // Normal User
                redirect('index.php');
            }

        } else {
            // Başarısız giriş logu
            security_log("Failed login attempt for email: $email", 'WARNING');
            $errors[] = 'Geçersiz e-posta veya şifre.';
        }
    }
}
?>

<div class="auth-page">
    <div class="form-container">
        <h1>Giriş Yap</h1>
        <p>Hesabınıza erişim sağlayın.</p>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'registered'): ?>
        <div class="alert alert-success">
            <p>Kaydınız başarıyla tamamlandı. Şimdi giriş yapabilirsiniz.</p>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?php echo e($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST" id="loginForm">
        <?php echo csrf_token_input(); ?>
        <div class="form-group">
            <label for="email">E-posta</label>
            <input type="email" id="email" name="email" required value="<?php echo e($email); ?>" autocomplete="email">
        </div>
        <div class="form-group">
            <label for="password">Şifre</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary" id="loginBtn">Giriş Yap</button>
    </form>
        <p class="form-link">
            Hesabınız yok mu? <a href="register.php">Kayıt Olun</a>
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    
    // Form validation
    function validateForm() {
        const email = emailInput.value.trim();
        const password = passwordInput.value;
        
        if (!email || !password) {
            alert('Lütfen tüm alanları doldurun.');
            return false;
        }
        
        if (!isValidEmail(email)) {
            alert('Geçerli bir e-posta adresi girin.');
            emailInput.focus();
            return false;
        }
        
        return true;
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // Form submission
    loginForm.addEventListener('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            return false;
        }
        
        // Show loading state
        loginBtn.innerHTML = '<span class="loading-spinner"></span> Giriş yapılıyor...';
        loginBtn.disabled = true;
    });
    
    // Real-time validation
    emailInput.addEventListener('blur', function() {
        const email = this.value.trim();
        if (email && !isValidEmail(email)) {
            this.style.borderColor = '#dc3545';
            showFieldError(this, 'Geçerli bir e-posta adresi girin.');
        } else {
            this.style.borderColor = '';
            hideFieldError(this);
        }
    });
    
    function showFieldError(field, message) {
        hideFieldError(field);
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.style.color = '#dc3545';
        errorDiv.style.fontSize = '0.85rem';
        errorDiv.style.marginTop = '4px';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }
    
    function hideFieldError(field) {
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
    }
});
</script>

<?php
require_once 'inc/footer.php';
?>
