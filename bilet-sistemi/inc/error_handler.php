<?php
/**
 * Hata Yönetimi ve Loglama Sistemi
 */

// Hata raporlama seviyesini ayarla
error_reporting(E_ALL);
ini_set('display_errors', 0); // Production'da hataları gizle
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Özel hata yakalayıcı
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    
    $error_types = [
        E_ERROR => 'FATAL',
        E_WARNING => 'WARNING',
        E_PARSE => 'PARSE',
        E_NOTICE => 'NOTICE',
        E_CORE_ERROR => 'CORE_ERROR',
        E_CORE_WARNING => 'CORE_WARNING',
        E_COMPILE_ERROR => 'COMPILE_ERROR',
        E_COMPILE_WARNING => 'COMPILE_WARNING',
        E_USER_ERROR => 'USER_ERROR',
        E_USER_WARNING => 'USER_WARNING',
        E_USER_NOTICE => 'USER_NOTICE',
        E_STRICT => 'STRICT',
        E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
        E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER_DEPRECATED'
    ];
    
    $error_type = $error_types[$severity] ?? 'UNKNOWN';
    
    $log_message = "[$error_type] $message in $file on line $line";
    error_log($log_message);
    
    // Kritik hatalar için güvenlik logu
    if (in_array($severity, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        if (function_exists('security_log')) {
            security_log("Critical error: $message in $file:$line", 'CRITICAL');
        }
    }
    
    return true;
});

// Özel exception yakalayıcı
set_exception_handler(function($exception) {
    $message = "Uncaught exception: " . $exception->getMessage() . 
               " in " . $exception->getFile() . ":" . $exception->getLine();
    
    error_log($message);
    
    if (function_exists('security_log')) {
        security_log("Uncaught exception: " . $exception->getMessage(), 'CRITICAL');
    }
    
    // Kullanıcıya genel hata mesajı göster
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    
    // Production'da genel hata sayfası göster
    if (file_exists(__DIR__ . '/../500.php')) {
        include __DIR__ . '/../500.php';
    } else {
        echo '<!DOCTYPE html>
        <html lang="tr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Sunucu Hatası</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; text-align: center; padding: 2rem; }
                .error { color: #FF3B30; font-size: 1.2rem; }
            </style>
        </head>
        <body>
            <h1>Sunucu Hatası</h1>
            <p class="error">Bir hata oluştu. Lütfen daha sonra tekrar deneyin.</p>
            <a href="/">Ana Sayfaya Dön</a>
        </body>
        </html>';
    }
    
    exit;
});

// Shutdown fonksiyonu - fatal hataları yakala
register_shutdown_function(function() {
    $error = error_get_last();
    
    if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
        $message = "Fatal error: " . $error['message'] . 
                   " in " . $error['file'] . ":" . $error['line'];
        
        error_log($message);
        
        if (function_exists('security_log')) {
            security_log("Fatal error: " . $error['message'], 'CRITICAL');
        }
        
        // Kullanıcıya genel hata mesajı göster
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        
        echo '<!DOCTYPE html>
        <html lang="tr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Sunucu Hatası</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; text-align: center; padding: 2rem; }
                .error { color: #FF3B30; font-size: 1.2rem; }
            </style>
        </head>
        <body>
            <h1>Sunucu Hatası</h1>
            <p class="error">Bir hata oluştu. Lütfen daha sonra tekrar deneyin.</p>
            <a href="/">Ana Sayfaya Dön</a>
        </body>
        </html>';
    }
});

/**
 * Güvenli hata mesajı oluştur
 */
function create_error_message($message, $code = 500) {
    $error_messages = [
        400 => 'Geçersiz İstek',
        401 => 'Yetkisiz Erişim',
        403 => 'Erişim Reddedildi',
        404 => 'Sayfa Bulunamadı',
        500 => 'Sunucu Hatası',
        503 => 'Hizmet Kullanılamıyor'
    ];
    
    $title = $error_messages[$code] ?? 'Hata';
    
    return [
        'title' => $title,
        'message' => $message,
        'code' => $code
    ];
}

/**
 * JSON hata yanıtı gönder
 */
function send_json_error($message, $code = 500) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    
    $error = create_error_message($message, $code);
    echo json_encode([
        'success' => false,
        'error' => $error['message'],
        'code' => $code
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * HTML hata sayfası göster
 */
function show_error_page($message, $code = 500) {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    
    $error = create_error_message($message, $code);
    
    echo '<!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($error['title']) . '</title>
        <style>
            body { 
                font-family: -apple-system, BlinkMacSystemFont, sans-serif; 
                text-align: center; 
                padding: 2rem; 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0;
            }
            .error-container {
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(20px);
                border-radius: 20px;
                padding: 3rem;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                max-width: 500px;
                width: 100%;
            }
            .error-code {
                font-size: 4rem;
                font-weight: 700;
                color: #FF3B30;
                margin: 0 0 1rem 0;
            }
            .error-title {
                font-size: 1.5rem;
                font-weight: 600;
                color: #1d1d1f;
                margin: 0 0 1rem 0;
            }
            .error-message {
                color: #86868b;
                font-size: 1rem;
                margin: 0 0 2rem 0;
                line-height: 1.6;
            }
            .error-actions {
                display: flex;
                gap: 1rem;
                justify-content: center;
                flex-wrap: wrap;
            }
            .btn {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.75rem 1.5rem;
                border-radius: 12px;
                text-decoration: none;
                font-weight: 600;
                transition: all 0.3s ease;
                border: none;
                cursor: pointer;
                font-size: 1rem;
            }
            .btn-primary {
                background: linear-gradient(135deg, #007AFF, #34C759);
                color: white;
                box-shadow: 0 4px 15px rgba(0, 122, 255, 0.3);
            }
            .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 122, 255, 0.4);
                text-decoration: none;
                color: white;
            }
            .btn-secondary {
                background: rgba(0, 0, 0, 0.05);
                color: #1d1d1f;
                border: 1px solid rgba(0, 0, 0, 0.1);
            }
            .btn-secondary:hover {
                background: rgba(0, 0, 0, 0.1);
                transform: translateY(-2px);
                text-decoration: none;
                color: #1d1d1f;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-code">' . $code . '</div>
            <h1 class="error-title">' . htmlspecialchars($error['title']) . '</h1>
            <p class="error-message">' . htmlspecialchars($error['message']) . '</p>
            <div class="error-actions">
                <a href="/" class="btn btn-primary">🏠 Ana Sayfaya Dön</a>
                <a href="javascript:history.back()" class="btn btn-secondary">⬅️ Geri Git</a>
            </div>
        </div>
    </body>
    </html>';
    exit;
}
?>
