<?php
require_once 'inc/security.php';
secure_session_start();
require_once 'inc/db.php';
require_once 'inc/functions.php';

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

require_once 'inc/header.php';

set_security_headers();

if (!isset($_SESSION['user_id'])) {
    security_log("Unauthorized ticket cancellation attempt from guest", 'WARNING');
    redirect('login.php');
}

// Tabloya göre: User ✓, Firma Admin ✓, Admin ❌
$user_role = $_SESSION['user_role'] ?? '';
if ($user_role === 'admin') {
    security_log("Admin tried to cancel ticket: " . $_SESSION['user_id'], 'WARNING');
    $_SESSION['error_message'] = "Admin kullanıcıları bilet iptal edemez.";
    redirect('admin/index.php');
}


$ticket_id = trim($_GET['ticket_id'] ?? '');
if (!$ticket_id) {
    security_log("Empty ticket ID in cancellation request from user: " . $_SESSION['user_id'], 'WARNING');
    redirect('my_tickets.php');
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT t.*, tr.departure_time 
     FROM Tickets t
     JOIN Trips tr ON t.trip_id = tr.id
     WHERE t.id = ? AND t.user_id = ? AND t.status = "active"'
);
$stmt->execute([$ticket_id, $user_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    security_log("IDOR attempt: User $user_id tried to cancel ticket $ticket_id", 'WARNING');
    $_SESSION['error_message'] = "Bu bilet size ait değil.";
    redirect('my_tickets.php');
}

if ($ticket['user_id'] !== $user_id) {
    security_log("IDOR violation: User $user_id tried to cancel ticket $ticket_id owned by " . $ticket['user_id'], 'CRITICAL');
    $_SESSION['error_message'] = "Bu bilet size ait değil.";
    redirect('my_tickets.php');
}

// Türkiye saatini al
date_default_timezone_set('Europe/Istanbul');
$departure_timestamp = strtotime($ticket['departure_time']);
$current_timestamp = time();

// Sefer saatinden 1 saat öncesine kadar iptal edilebilir
$cancellation_deadline = $departure_timestamp - 3600; // 1 saat = 3600 saniye

if ($current_timestamp > $cancellation_deadline) {
    $departure_time_formatted = date('d.m.Y H:i', $departure_timestamp);
    $deadline_time_formatted = date('d.m.Y H:i', $cancellation_deadline);
    $current_time_formatted = date('d.m.Y H:i', $current_timestamp);
    
    security_log("Ticket cancellation timeout: User $user_id tried to cancel ticket $ticket_id too late. Departure: $departure_time_formatted, Deadline: $deadline_time_formatted, Current: $current_time_formatted", 'WARNING');
    $_SESSION['error_message'] = "Bu bilet iptal edilemez. İptal süresi: " . $deadline_time_formatted . " (Sefer saati: " . $departure_time_formatted . ")";
    redirect('my_tickets.php');
}

try {
    $pdo->beginTransaction();

    // Bilet durumunu güncelle
    $update_ticket_stmt = $pdo->prepare('UPDATE Tickets SET status = "canceled" WHERE id = ?');
    $ticket_update_result = $update_ticket_stmt->execute([$ticket_id]);
    
    if (!$ticket_update_result) {
        throw new Exception("Bilet durumu güncellenemedi");
    }

    // Koltuk rezervasyonunu iptal et
    $delete_seat_stmt = $pdo->prepare('DELETE FROM Booked_Seats WHERE ticket_id = ?');
    $delete_seat_result = $delete_seat_stmt->execute([$ticket_id]);
    
    if (!$delete_seat_result) {
        throw new Exception("Koltuk rezervasyonu iptal edilemedi");
    }

    // Kullanıcı bakiyesini güncelle
    $update_user_balance_stmt = $pdo->prepare('UPDATE User SET balance = balance + ? WHERE id = ?');
    $balance_update_result = $update_user_balance_stmt->execute([$ticket['total_price'], $user_id]);
    
    if (!$balance_update_result) {
        throw new Exception("Kullanıcı bakiyesi güncellenemedi");
    }

    // Güncellenmiş bakiyeyi kontrol et
    $check_balance_stmt = $pdo->prepare('SELECT balance FROM User WHERE id = ?');
    $check_balance_stmt->execute([$user_id]);
    $new_balance = $check_balance_stmt->fetchColumn();
    
    $pdo->commit();

    security_log("Ticket cancelled: User $user_id cancelled ticket $ticket_id, refund: " . $ticket['total_price'] . ", new balance: " . $new_balance, 'INFO');

    $_SESSION['success_message'] = "Biletiniz başarıyla iptal edildi ve " . number_format($ticket['total_price'], 0, ',', '.') . " TL hesabınıza iade edildi. Yeni bakiyeniz: " . number_format($new_balance, 0, ',', '.') . " TL";

} catch (Exception $e) {
    $pdo->rollBack();
    security_log("Ticket cancellation error: " . $e->getMessage() . " for user $user_id, ticket $ticket_id", 'ERROR');
    $_SESSION['error_message'] = "Bilet iptali sırasında beklenmedik bir hata oluştu: " . $e->getMessage();
} catch (PDOException $e) {
    $pdo->rollBack();
    security_log("Ticket cancellation PDO error: " . $e->getMessage() . " for user $user_id, ticket $ticket_id", 'ERROR');
    $_SESSION['error_message'] = "Bilet iptali sırasında veritabanı hatası oluştu.";
}

redirect('my_tickets.php');
