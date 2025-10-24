<?php


function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_token_input() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}


class RateLimiter {
    private static $attempts = [];
    
    public static function check($key, $max_attempts = 5, $time_window = 300) {
        $now = time();
        $key = 'rate_limit_' . $key;
        
        if (!isset(self::$attempts[$key])) {
            self::$attempts[$key] = [];
        }
        
        self::$attempts[$key] = array_filter(self::$attempts[$key], function($timestamp) use ($now, $time_window) {
            return ($now - $timestamp) < $time_window;
        });
        
        if (count(self::$attempts[$key]) >= $max_attempts) {
            return false;
        }
        
        self::$attempts[$key][] = $now;
        return true;
    }
}

function secure_session_start() {
    // Session ayarları - session başlamadan önce yapılmalı
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        // Session timeout (30 dakika)
        ini_set('session.gc_maxlifetime', 1800);
        
        session_start();
    }
    
    if (!isset($_SESSION['user_ip'])) {
        $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    } else {
        if ($_SESSION['user_ip'] !== ($_SERVER['REMOTE_ADDR'] ?? '') ||
            $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            session_destroy();
            session_start();
            $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        }
    }
    
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        // Session timeout - kullanıcıyı bilgilendir
        if (isset($_SESSION['user_id'])) {
            // Timeout mesajını yeni session'a kaydet
            $timeout_message = "Oturum süreniz doldu. Lütfen tekrar giriş yapın.";
        }
        session_destroy();
        session_start();
        if (isset($timeout_message)) {
            $_SESSION['timeout_message'] = $timeout_message;
        }
    }
    $_SESSION['last_activity'] = time();
    
    // Eğer kullanıcı giriş yapmışsa, session bilgilerini veritabanından kontrol et
    if (isset($_SESSION['user_id'])) {
        try {
            // PDO'yu global'dan al
            $pdo = $GLOBALS['pdo'] ?? null;
            
            if (!$pdo) {
                require_once __DIR__ . '/db.php';
                $pdo = $GLOBALS['pdo'] ?? null;
            }
            
            if ($pdo) {
                $stmt = $pdo->prepare('SELECT role, company_id FROM User WHERE id = ?');
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                
                if ($user) {
                    // Rol veya firma değişmişse session'ı güncelle
                    if ($_SESSION['user_role'] !== $user['role'] || $_SESSION['company_id'] !== $user['company_id']) {
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['company_id'] = $user['company_id'];
                    }
                } else {
                    // Kullanıcı veritabanında yoksa session'ı temizle
                    session_destroy();
                    session_start();
                }
            }
        } catch (Exception $e) {
            // Veritabanı hatası durumunda session'ı temizle
            session_destroy();
            session_start();
        }
    }
}

function sanitize_input($input, $type = 'string') {
    switch ($type) {
        case 'email':
            return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
        case 'int':
            return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'url':
            return filter_var(trim($input), FILTER_SANITIZE_URL);
        case 'string':
        default:
            return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

function validate_password($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Şifre en az 8 karakter olmalıdır.';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Şifre en az bir büyük harf içermelidir.';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Şifre en az bir küçük harf içermelidir.';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Şifre en az bir rakam içermelidir.';
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Şifre en az bir özel karakter içermelidir.';
    }
    
    return $errors;
}

function set_security_headers() {
    // X-Frame-Options
    header('X-Frame-Options: DENY');
    
    // X-Content-Type-Options
    header('X-Content-Type-Options: nosniff');
    
    // X-XSS-Protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Referrer-Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self';");
    
    // Strict-Transport-Security (HTTPS için)
    if (isset($_SERVER['HTTPS'])) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function security_log($message, $level = 'INFO') {
    $log_file = __DIR__ . '/../logs/security.log';
    $log_dir = dirname($log_file);
    
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $user_id = $_SESSION['user_id'] ?? 'guest';
    
    $log_entry = "[$timestamp] [$level] IP: $ip | User: $user_id | $message | UA: $user_agent" . PHP_EOL;
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

function safe_query($pdo, $query, $params = []) {
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        security_log("SQL Error: " . $e->getMessage(), 'ERROR');
        throw new Exception('Veritabanı hatası');
    }
}

function validate_file_upload($file, $allowed_types = ['jpg', 'jpeg', 'png', 'gif'], $max_size = 2097152) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Dosya yükleme hatası.';
        return $errors;
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, $allowed_types)) {
        $errors[] = 'Geçersiz dosya türü.';
    }
    
    if ($file['size'] > $max_size) {
        $errors[] = 'Dosya boyutu çok büyük.';
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif'
    ];
    
    if (!isset($allowed_mimes[$file_extension]) || $mime_type !== $allowed_mimes[$file_extension]) {
        $errors[] = 'Dosya türü doğrulanamadı.';
    }
    
    return $errors;
}

function check_object_ownership($user_id, $object_user_id, $object_type = 'ticket') {
    if ($user_id !== $object_user_id) {
        security_log("IDOR attempt: User $user_id tried to access $object_type owned by $object_user_id", 'WARNING');
        return false;
    }
    return true;
}

function check_brute_force($identifier, $max_attempts = 5) {
    $key = 'brute_force_' . $identifier;
    return RateLimiter::check($key, $max_attempts, 900); // 15 dakika
}

?>
