<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($pdo) || $pdo === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

require_role_company_admin();

$company_id = current_user_company_id();
if (!$company_id) {
    redirect('index.php');
}

$trip_id = trim($_GET['trip_id'] ?? '');
if (!$trip_id) {
    redirect('trips.php');
}

$stmt = $pdo->prepare('SELECT * FROM Trips WHERE id = ? AND company_id = ?');
$stmt->execute([$trip_id, $company_id]);
$trip = $stmt->fetch();

if (!$trip) {
    redirect('trips.php');
}

// Sefer ile ilişkili aktif biletler var mı kontrol et
$stmt = $pdo->prepare('SELECT COUNT(*) FROM Tickets WHERE trip_id = ? AND status = "active"');
$stmt->execute([$trip_id]);
$active_tickets = $stmt->fetchColumn();

if ($active_tickets > 0) {
    $_SESSION['error_message'] = "Bu sefere ait $active_tickets aktif bilet bulunmaktadır. Sefer silinemez.";
    redirect('trips.php');
}

try {
    // Önce koltuk durumlarını sil
    $stmt = $pdo->prepare('DELETE FROM Seat_Status WHERE trip_id = ?');
    $stmt->execute([$trip_id]);
    
    // Rezervasyonları sil
    $stmt = $pdo->prepare('DELETE FROM Seat_Reservations WHERE trip_id = ?');
    $stmt->execute([$trip_id]);
    
    // Seferi sil
    $stmt = $pdo->prepare('DELETE FROM Trips WHERE id = ? AND company_id = ?');
    $stmt->execute([$trip_id, $company_id]);
    
    security_log("Trip deleted: " . $trip['departure_city'] . " -> " . $trip['destination_city'] . " (ID: $trip_id)", 'INFO');
    $_SESSION['success_message'] = "Sefer başarıyla silindi.";
} catch (PDOException $e) {
    security_log("Trip deletion error: " . $e->getMessage(), 'ERROR');
    $_SESSION['error_message'] = "Sefer silinirken bir hata oluştu.";
}

redirect('trips.php');
?>