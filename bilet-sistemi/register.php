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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Güvenlik hatası. Lütfen sayfayı yenileyin.';
        security_log("CSRF token mismatch in register", 'WARNING');
    }
    
    $fullName = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '', 'email');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    // Ad Soyad kontrolü
    if (empty($fullName)) {
        $errors[] = 'Ad Soyad alanı zorunludur.';
    } elseif (strlen($fullName) < 2) {
        $errors[] = 'Ad Soyad en az 2 karakter olmalıdır.';
    } elseif (strlen($fullName) > 100) {
        $errors[] = 'Ad Soyad en fazla 100 karakter olabilir.';
    } elseif (!preg_match('/^[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+$/', $fullName)) {
        $errors[] = 'Ad Soyad sadece harf ve boşluk içerebilir.';
    }

    // E-posta kontrolü
    if (empty($email)) {
        $errors[] = 'E-posta alanı zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçersiz e-posta formatı.';
    } elseif (strlen($email) > 255) {
        $errors[] = 'E-posta adresi çok uzun.';
    }

    // Şifre kontrolü
    if (empty($password)) {
        $errors[] = 'Şifre alanı zorunludur.';
    } else {
        $password_errors = validate_password($password);
        $errors = array_merge($errors, $password_errors);
    }

    // Şifre tekrarı kontrolü
    if ($password !== $passwordConfirm) {
        $errors[] = 'Şifreler uyuşmuyor.';
    }

    // E-postanın daha önce alınıp alınmadığını kontrol et
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM User WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu e-posta adresi zaten kullanımda.';
        }
    }



    if (empty($errors)) {
        // Şifreyi asla düz metin olarak kaydetme! Her zaman hash'le.
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Rol bazlı bakiye sistemi
            $initial_balance = 1500.00; // Sadece normal kullanıcılar hediye para alır
            
            $stmt = $pdo->prepare('INSERT INTO User (full_name, email, password, role, balance) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$fullName, $email, $hashedPassword, 'user', $initial_balance]);
            
            // Başarılı kayıt logu
            security_log("New user registered: $email", 'INFO');

            redirect('login.php?status=registered');

        } catch (PDOException $e) {
            $errors[] = 'Bir sistem hatası oluştu, lütfen daha sonra tekrar deneyin.';
            security_log("Registration error: " . $e->getMessage(), 'ERROR');
            error_log($e->getMessage());
        }
    }
}

?>

<div class="auth-page">
    <div class="form-container">
        <h1>Kayıt Ol</h1>
        <p>Yeni bir hesap oluşturun.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?php echo e($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST">
        <?php echo csrf_token_input(); ?>
        <div class="form-group">
            <label for="full_name">Ad Soyad</label>
            <input type="text" id="full_name" name="full_name" required value="<?php echo e($fullName ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="email">E-posta</label>
            <input type="email" id="email" name="email" required value="<?php echo e($email ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="password">Şifre</label>
            <input type="password" id="password" name="password" required>
            <div id="password-meter" style="height:6px;background:#e9ecef;border-radius:4px;margin-top:6px;">
                <div id="password-meter-bar" style="height:6px;width:0;background:#dc3545;border-radius:4px;transition:width .2s,background .2s;"></div>
            </div>
            <small id="password-hint" style="color:#6c757d;">Şifre gücü: Zayıf</small>
            <div id="password-requirements" style="margin-top:8px;font-size:0.85rem;color:#6c757d;">
                <div id="req-length" style="display:flex;align-items:center;gap:4px;margin:2px 0;"><span>❌</span> En az 8 karakter</div>
                <div id="req-upper" style="display:flex;align-items:center;gap:4px;margin:2px 0;"><span>❌</span> En az 1 büyük harf</div>
                <div id="req-lower" style="display:flex;align-items:center;gap:4px;margin:2px 0;"><span>❌</span> En az 1 küçük harf</div>
                <div id="req-number" style="display:flex;align-items:center;gap:4px;margin:2px 0;"><span>❌</span> En az 1 rakam</div>
                <div id="req-special" style="display:flex;align-items:center;gap:4px;margin:2px 0;"><span>❌</span> En az 1 özel karakter</div>
            </div>
        </div>
        <div class="form-group">
            <label for="password_confirm">Şifre Tekrar</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
        <button type="submit" class="btn btn-primary">Kayıt Ol</button>
    </form>
        <p class="form-link">
            Zaten bir hesabınız var mı? <a href="login.php">Giriş Yapın</a>
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirm');
    const passwordMeter = document.getElementById('password-meter-bar');
    const passwordHint = document.getElementById('password-hint');
    const requirements = {
        length: document.getElementById('req-length'),
        upper: document.getElementById('req-upper'),
        lower: document.getElementById('req-lower'),
        number: document.getElementById('req-number'),
        special: document.getElementById('req-special')
    };

    function updatePasswordStrength(password) {
        let score = 0;
        let strength = 'Zayıf';
        let color = '#dc3545';
        
        // Check requirements
        const hasLength = password.length >= 8;
        const hasUpper = /[A-Z]/.test(password);
        const hasLower = /[a-z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSpecial = /[^A-Za-z0-9]/.test(password);
        
        // Update requirement indicators
        updateRequirement(requirements.length, hasLength);
        updateRequirement(requirements.upper, hasUpper);
        updateRequirement(requirements.lower, hasLower);
        updateRequirement(requirements.number, hasNumber);
        updateRequirement(requirements.special, hasSpecial);
        
        // Calculate score
        if (hasLength) score += 20;
        if (hasUpper) score += 20;
        if (hasLower) score += 20;
        if (hasNumber) score += 20;
        if (hasSpecial) score += 20;
        
        // Determine strength
        if (score >= 80) {
            strength = 'Çok Güçlü';
            color = '#28a745';
        } else if (score >= 60) {
            strength = 'Güçlü';
            color = '#17a2b8';
        } else if (score >= 40) {
            strength = 'Orta';
            color = '#ffc107';
        } else if (score >= 20) {
            strength = 'Zayıf';
            color = '#fd7e14';
        } else {
            strength = 'Çok Zayıf';
            color = '#dc3545';
        }
        
        // Update UI
        passwordMeter.style.width = score + '%';
        passwordMeter.style.background = color;
        passwordHint.textContent = 'Şifre gücü: ' + strength;
        passwordHint.style.color = color;
    }
    
    function updateRequirement(element, isValid) {
        const icon = element.querySelector('span');
        if (isValid) {
            icon.textContent = '✅';
            element.style.color = '#28a745';
        } else {
            icon.textContent = '❌';
            element.style.color = '#6c757d';
        }
    }
    
    function validatePasswordMatch() {
        const password = passwordInput.value;
        const confirmPassword = passwordConfirmInput.value;
        
        if (confirmPassword && password !== confirmPassword) {
            passwordConfirmInput.setCustomValidity('Şifreler uyuşmuyor');
            passwordConfirmInput.style.borderColor = '#dc3545';
        } else {
            passwordConfirmInput.setCustomValidity('');
            passwordConfirmInput.style.borderColor = '';
        }
    }
    
    passwordInput.addEventListener('input', function() {
        updatePasswordStrength(this.value);
    });
    
    passwordConfirmInput.addEventListener('input', validatePasswordMatch);
    passwordInput.addEventListener('input', validatePasswordMatch);
    
    // Form submission validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const password = passwordInput.value;
        const confirmPassword = passwordConfirmInput.value;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Şifreler uyuşmuyor!');
            return false;
        }
        
        // Check password strength
        let score = 0;
        if (password.length >= 8) score += 20;
        if (/[A-Z]/.test(password)) score += 20;
        if (/[a-z]/.test(password)) score += 20;
        if (/[0-9]/.test(password)) score += 20;
        if (/[^A-Za-z0-9]/.test(password)) score += 20;
        
        if (score < 60) {
            e.preventDefault();
            alert('Şifre çok zayıf! Lütfen daha güçlü bir şifre seçin.');
            return false;
        }
    });
});
</script>

<?php
require_once 'inc/footer.php';
?>
