<?php
require_once 'inc/security.php';
secure_session_start();
require_once 'inc/db.php';
require_once 'inc/functions.php';

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$pdo = $GLOBALS['pdo'];

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Tabloya göre: Sadece User ✓, Firma Admin ❌, Admin ❌
$user_role = $_SESSION['user_role'] ?? '';
if ($user_role !== 'user') {
    security_log("Non-user tried to access seat status: " . $_SESSION['user_id'] . " (role: " . $user_role . ")", 'WARNING');
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$trip_id = trim($_GET['trip_id'] ?? '');
if (!$trip_id) {
    echo json_encode(['error' => 'Invalid trip ID']);
    exit;
}

try {
    // Süresi dolmuş rezervasyonları temizle
    cleanup_expired_reservations($pdo);
    
    // Koltuk durumlarını al
    $seat_statuses = get_seat_status($trip_id, $pdo);
    
    $current_user_id = $_SESSION['user_id'];
    $taken_seats = [];
    $reserved_seats = [];
    
    foreach ($seat_statuses as $seat) {
        if ($seat['status'] === 'occupied' || $seat['booked_seat']) {
            $taken_seats[] = $seat['seat_number'];
        } elseif ($seat['reserved_seat'] && $seat['reservation_expires'] > date('Y-m-d H:i:s')) {
            // Sadece başka kullanıcıların rezervasyonlarını engelle
            if ($seat['reserved_seat'] && $current_user_id) {
                $stmt = $pdo->prepare("SELECT user_id FROM Seat_Reservations WHERE trip_id = ? AND seat_number = ?");
                $stmt->execute([$trip_id, $seat['seat_number']]);
                $reserved_by = $stmt->fetchColumn();
                if ($reserved_by && $reserved_by !== $current_user_id) {
                    $reserved_seats[] = $seat['seat_number'];
                }
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'taken_seats' => $taken_seats,
        'reserved_seats' => $reserved_seats
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Server error']);
}
?>
