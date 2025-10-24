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

$coupon_id = trim($_GET['coupon_id'] ?? '');
if (!$coupon_id) {
    redirect('coupons.php');
}

$stmt = $pdo->prepare('SELECT * FROM Coupons WHERE id = ?');
$stmt->execute([$coupon_id]);
$coupon = $stmt->fetch();

if (!$coupon) {
    redirect('coupons.php');
}

// Kupon ile ilişkili kullanımlar var mı kontrol et
$stmt = $pdo->prepare('SELECT COUNT(*) FROM User_Coupons WHERE coupon_id = ?');
$stmt->execute([$coupon_id]);
$usage_count = $stmt->fetchColumn();

if ($usage_count > 0) {
    $_SESSION['error_message'] = "Bu kupon $usage_count kez kullanılmıştır. Kupon silinemez.";
    redirect('coupons.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM Coupons WHERE id = ?');
    $stmt->execute([$coupon_id]);
    
    security_log("Coupon deleted: " . $coupon['code'] . " (ID: $coupon_id)", 'INFO');
    $_SESSION['success_message'] = "Kupon başarıyla silindi.";
} catch (PDOException $e) {
    security_log("Coupon deletion error: " . $e->getMessage(), 'ERROR');
    $_SESSION['error_message'] = "Kupon silinirken bir hata oluştu.";
}

redirect('coupons.php');
?>
