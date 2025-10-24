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

// Firma ile ilişkili seferler var mı kontrol et
$stmt = $pdo->prepare('SELECT COUNT(*) FROM Trips WHERE company_id = ?');
$stmt->execute([$company_id]);
$trip_count = $stmt->fetchColumn();

if ($trip_count > 0) {
    $_SESSION['error_message'] = "Bu firmaya ait $trip_count sefer bulunmaktadır. Önce seferleri silin veya başka firmaya atayın.";
    redirect('companies.php');
}

// Firma ile ilişkili kullanıcılar var mı kontrol et
$stmt = $pdo->prepare('SELECT COUNT(*) FROM User WHERE company_id = ?');
$stmt->execute([$company_id]);
$user_count = $stmt->fetchColumn();

if ($user_count > 0) {
    $_SESSION['error_message'] = "Bu firmaya ait $user_count kullanıcı bulunmaktadır. Önce kullanıcıları silin veya başka firmaya atayın.";
    redirect('companies.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM Bus_Company WHERE id = ?');
    $stmt->execute([$company_id]);
    
    security_log("Company deleted: " . $company['name'] . " (ID: $company_id)", 'INFO');
    $_SESSION['success_message'] = "Firma başarıyla silindi.";
} catch (PDOException $e) {
    security_log("Company deletion error: " . $e->getMessage(), 'ERROR');
    $_SESSION['error_message'] = "Firma silinirken bir hata oluştu.";
}

redirect('companies.php');
?>