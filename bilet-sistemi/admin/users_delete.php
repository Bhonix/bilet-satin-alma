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

$user_id = trim($_GET['user_id'] ?? '');
if (!$user_id) {
    redirect('users_firmadmins.php');
}

$stmt = $pdo->prepare('SELECT * FROM User WHERE id = ? AND role = "company_admin"');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('users_firmadmins.php');
}

// Kullanıcı ile ilişkili aktif biletler var mı kontrol et
$stmt = $pdo->prepare('SELECT COUNT(*) FROM Tickets WHERE user_id = ? AND status = "active"');
$stmt->execute([$user_id]);
$active_tickets = $stmt->fetchColumn();

if ($active_tickets > 0) {
    $_SESSION['error_message'] = "Bu kullanıcıya ait $active_tickets aktif bilet bulunmaktadır. Kullanıcı silinemez.";
    redirect('users_firmadmins.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM User WHERE id = ? AND role = "company_admin"');
    $stmt->execute([$user_id]);
    
    security_log("Company admin deleted: " . $user['email'] . " (ID: $user_id)", 'INFO');
    $_SESSION['success_message'] = "Firma admin kullanıcısı başarıyla silindi.";
} catch (PDOException $e) {
    security_log("User deletion error: " . $e->getMessage(), 'ERROR');
    $_SESSION['error_message'] = "Kullanıcı silinirken bir hata oluştu.";
}

redirect('users_firmadmins.php');
?>
