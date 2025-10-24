<?php
function redirect($url) {
    header('Location: ' . $url);
    exit();
}
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function require_login() {
    if (!isset($_SESSION)) { session_start(); }
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

function require_role_admin() {
    if (!isset($_SESSION)) { session_start(); }
    if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
        redirect('login.php');
    }
}

function require_role_company_admin() {
    if (!isset($_SESSION)) { session_start(); }
    if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'company_admin') {
        redirect('login.php');
    }
}

function current_user_company_id() {
    if (!isset($_SESSION)) { session_start(); }
    return $_SESSION['company_id'] ?? null;
}

function generate_uuid() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

function update_user_balance($user_id, $amount, $pdo) {
    try {
        $stmt = $pdo->prepare("UPDATE User SET balance = balance + ? WHERE id = ?");
        return $stmt->execute([$amount, $user_id]);
    } catch (PDOException $e) {
        return false;
    }
}

function check_user_balance($user_id, $required_amount, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT balance FROM User WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        return $user && $user['balance'] >= $required_amount;
    } catch (PDOException $e) {
        return false;
    }
}

function validate_coupon($coupon_code, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, COUNT(uc.id) as used_count 
            FROM Coupons c 
            LEFT JOIN User_Coupons uc ON c.id = uc.coupon_id 
            WHERE c.code = ? AND c.expire_date > datetime('now')
            GROUP BY c.id
        ");
        $stmt->execute([$coupon_code]);
        $coupon = $stmt->fetch();
        
        if ($coupon && $coupon['used_count'] < $coupon['usage_limit']) {
            return $coupon;
        }
        return false;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Bir sefer için rastgele dolu koltuklar oluşturur
 */
function initialize_random_occupied_seats($trip_id, $capacity, $pdo) {
    try {
        // Önce mevcut durumları kontrol et
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Seat_Status WHERE trip_id = ?");
        $stmt->execute([$trip_id]);
        $existing_count = $stmt->fetchColumn();
        
        if ($existing_count > 0) {
            return; // Zaten başlatılmış
        }
        
        // Rastgele dolu koltuk sayısını belirle (kapasitenin %20-40'ı arası)
        $min_occupied = max(1, floor($capacity * 0.2));
        $max_occupied = floor($capacity * 0.4);
        $occupied_count = rand($min_occupied, $max_occupied);
        
        // Rastgele koltuk numaraları seç
        $all_seats = range(1, $capacity);
        $occupied_seats = array_rand($all_seats, $occupied_count);
        if (!is_array($occupied_seats)) {
            $occupied_seats = [$occupied_seats];
        }
        
        // Dolu koltukları veritabanına ekle
        $stmt = $pdo->prepare("INSERT INTO Seat_Status (trip_id, seat_number, status) VALUES (?, ?, 'occupied')");
        foreach ($occupied_seats as $seat_index) {
            $seat_number = $all_seats[$seat_index];
            $stmt->execute([$trip_id, $seat_number]);
        }
        
        // Kalan koltukları müsait olarak işaretle
        $available_seats = array_diff($all_seats, array_map(function($index) use ($all_seats) {
            return $all_seats[$index];
        }, $occupied_seats));
        
        $stmt = $pdo->prepare("INSERT INTO Seat_Status (trip_id, seat_number, status) VALUES (?, ?, 'available')");
        foreach ($available_seats as $seat_number) {
            $stmt->execute([$trip_id, $seat_number]);
        }
        
    } catch (PDOException $e) {
        error_log("Error initializing random occupied seats: " . $e->getMessage());
    }
}

/**
 * Bir sefer için koltuk durumlarını getirir
 */
function get_seat_status($trip_id, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT ss.seat_number, ss.status,
                   bs.seat_number as booked_seat,
                   sr.seat_number as reserved_seat,
                   sr.expires_at as reservation_expires
            FROM Seat_Status ss
            LEFT JOIN (
                SELECT bs.seat_number, bs.gender
                FROM Booked_Seats bs 
                JOIN Tickets t ON bs.ticket_id = t.id 
                WHERE t.trip_id = ? AND t.status = 'active'
            ) bs ON ss.seat_number = bs.seat_number
            LEFT JOIN Seat_Reservations sr ON ss.trip_id = sr.trip_id AND ss.seat_number = sr.seat_number
            WHERE ss.trip_id = ?
            ORDER BY ss.seat_number
        ");
        $stmt->execute([$trip_id, $trip_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting seat status: " . $e->getMessage());
        return [];
    }
}

/**
 * Koltuk rezervasyonu oluşturur (5 dakika geçerli)
 */
function reserve_seat($trip_id, $seat_number, $user_id, $pdo) {
    try {
        $pdo->beginTransaction();
        
        // Basit kontrol: Koltuk dolu mu?
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM Booked_Seats bs 
            JOIN Tickets t ON bs.ticket_id = t.id 
            WHERE t.trip_id = ? AND bs.seat_number = ? AND t.status = 'active'
        ");
        $stmt->execute([$trip_id, $seat_number]);
        $booked_count = $stmt->fetchColumn();
        
        if ($booked_count > 0) {
            $pdo->rollBack();
            error_log("Seat $seat_number is already booked");
            return false;
        }
        
        // Aktif rezervasyon var mı?
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM Seat_Reservations 
            WHERE trip_id = ? AND seat_number = ? AND expires_at > datetime('now')
        ");
        $stmt->execute([$trip_id, $seat_number]);
        $reserved_count = $stmt->fetchColumn();
        
        if ($reserved_count > 0) {
            $pdo->rollBack();
            error_log("Seat $seat_number is already reserved");
            return false;
        }
        
        // Eski rezervasyonları temizle
        $stmt = $pdo->prepare("DELETE FROM Seat_Reservations WHERE trip_id = ? AND seat_number = ?");
        $stmt->execute([$trip_id, $seat_number]);
        
        // Yeni rezervasyon oluştur (5 dakika geçerli)
        $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        $stmt = $pdo->prepare("
            INSERT INTO Seat_Reservations (trip_id, seat_number, user_id, expires_at) 
            VALUES (?, ?, ?, ?)
        ");
        $result = $stmt->execute([$trip_id, $seat_number, $user_id, $expires_at]);
        
        if (!$result) {
            $pdo->rollBack();
            error_log("Failed to insert reservation");
            return false;
        }
        
        $pdo->commit();
        error_log("Reservation successful for seat $seat_number");
        return true;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error reserving seat: " . $e->getMessage());
        return false;
    }
}

/**
 * Süresi dolmuş rezervasyonları temizler
 */
function cleanup_expired_reservations($pdo) {
    try {
        $stmt = $pdo->prepare("DELETE FROM Seat_Reservations WHERE expires_at < datetime('now')");
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error cleaning up expired reservations: " . $e->getMessage());
        return false;
    }
}
?>

