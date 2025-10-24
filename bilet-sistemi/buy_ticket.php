<?php
require_once 'inc/security.php';
secure_session_start();
require_once 'inc/db.php';

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

require_once 'inc/header.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Bilet satın almak için lütfen giriş yapın.";
    redirect('login.php');
}

// Tabloya göre: Sadece User ✓, Firma Admin ❌, Admin ❌
$user_role = $_SESSION['user_role'] ?? '';
if ($user_role !== 'user') {
    security_log("Non-user tried to buy ticket: " . $_SESSION['user_id'] . " (role: " . $user_role . ")", 'WARNING');
    $_SESSION['error_message'] = "Bilet satın alma işlemi sadece normal kullanıcılar için geçerlidir.";
    if ($user_role === 'admin') {
        redirect('admin/index.php');
    } elseif ($user_role === 'company_admin') {
        redirect('company-admin/index.php');
    } else {
        redirect('login.php');
    }
}


$trip_id = trim($_GET['trip_id'] ?? '');
if (!$trip_id) {
    redirect('index.php');
}

$stmt = $pdo->prepare(
    'SELECT t.*, bc.name as company_name 
     FROM Trips t 
     JOIN Bus_Company bc ON t.company_id = bc.id
     WHERE t.id = ?'
);
$stmt->execute([$trip_id]);
$trip = $stmt->fetch();

if (!$trip) {
    redirect('index.php');
}

// Rastgele dolu koltukları başlat
initialize_random_occupied_seats($trip_id, $trip['capacity'], $pdo);

// Süresi dolmuş rezervasyonları temizle
cleanup_expired_reservations($pdo);

// Koltuk durumlarını al
$seat_statuses = get_seat_status($trip_id, $pdo);

// Dolu ve rezerve edilmiş koltukları belirle
$taken_seats = [];
$reserved_seats = [];
$current_user_id = $_SESSION['user_id'] ?? null;

$seat_genders = [];

foreach ($seat_statuses as $seat) {
    if ($seat['status'] === 'occupied' || $seat['booked_seat']) {
        $taken_seats[] = $seat['seat_number'];
        // Cinsiyet bilgisini al
        if ($seat['booked_seat']) {
            $stmt = $pdo->prepare("SELECT bs.gender FROM Booked_Seats bs JOIN Tickets t ON bs.ticket_id = t.id WHERE t.trip_id = ? AND bs.seat_number = ?");
            $stmt->execute([$trip_id, $seat['seat_number']]);
            $gender = $stmt->fetchColumn();
            if ($gender) {
                $seat_genders[$seat['seat_number']] = $gender;
            }
        }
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

$unavailable_seats = array_merge($taken_seats, $reserved_seats);
$available_seats = $trip['capacity'] - count($unavailable_seats);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Güvenlik hatası. Lütfen sayfayı yenileyin.";
        security_log("CSRF token mismatch in buy_ticket", 'WARNING');
        redirect("buy_ticket.php?trip_id=" . $trip_id);
    }
    
    $selected_seat = filter_input(INPUT_POST, 'seat', FILTER_VALIDATE_INT);
    $selected_gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);

    if (!$selected_seat) {
        $_SESSION['error_message'] = "Lütfen geçerli bir koltuk seçin.";
    } elseif (!$selected_gender || !in_array($selected_gender, ['male', 'female'])) {
        $_SESSION['error_message'] = "Lütfen cinsiyet seçin.";
    } elseif (in_array($selected_seat, $unavailable_seats)) {
        $_SESSION['error_message'] = "Seçtiğiniz koltuk maalesef dolu veya rezerve edilmiş. Lütfen başka bir koltuk seçin.";
    } else {
        // Rezervasyon sistemini geçici olarak devre dışı bırak
        // Sadece koltuk dolu mu kontrol et
        $check_stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM Booked_Seats bs 
            JOIN Tickets t ON bs.ticket_id = t.id 
            WHERE t.trip_id = ? AND bs.seat_number = ? AND t.status = 'active'
        ");
        $check_stmt->execute([$trip_id, $selected_seat]);
        $is_booked = $check_stmt->fetchColumn() > 0;
        
        if ($is_booked) {
            $_SESSION['error_message'] = "Seçtiğiniz koltuk maalesef dolu. Lütfen başka bir koltuk seçin.";
            redirect("buy_ticket.php?trip_id=" . $trip_id);
        }
        $user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare('SELECT balance FROM User WHERE id = ?');
        $stmt->execute([$user_id]);
        $user_balance = $stmt->fetchColumn();

        $final_price = $trip['price'];
        $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $coupon_id = null;
        if ($coupon_code !== '') {
            $coupon = validate_coupon($coupon_code, $pdo);
            if ($coupon) {
                $discount = round(($final_price * (float)$coupon['discount']) / 100, 2);
                $final_price = max(0, $final_price - $discount);
                $coupon_id = $coupon['id'];
            } else {
                $_SESSION['error_message'] = "Kupon geçersiz veya kullanım limiti dolmuş.";
                redirect("buy_ticket.php?trip_id=" . $trip_id);
            }
        }

        if ($user_balance < $final_price) {
            $_SESSION['error_message'] = "Yetersiz bakiye. Bu bileti almak için bakiyeniz yetersiz.";
        } else {
            try {
                $pdo->beginTransaction();

                $ticket_id = generate_uuid();
                $insert_stmt = $pdo->prepare('INSERT INTO Tickets (id, user_id, trip_id, total_price) VALUES (?, ?, ?, ?)');
                $insert_stmt->execute([$ticket_id, $user_id, $trip_id, $final_price]);

                $seat_stmt = $pdo->prepare('INSERT INTO Booked_Seats (ticket_id, seat_number, gender) VALUES (?, ?, ?)');
                $seat_stmt->execute([$ticket_id, $selected_seat, $selected_gender]);

                $new_balance = $user_balance - $final_price;
                $update_stmt = $pdo->prepare('UPDATE User SET balance = ? WHERE id = ?');
                $update_stmt->execute([$new_balance, $user_id]);

                if ($coupon_id) {
                    $upd = $pdo->prepare('INSERT INTO User_Coupons (coupon_id, user_id) VALUES (?, ?)');
                    $upd->execute([$coupon_id, $user_id]);
                }

                // Rezervasyon sistemi geçici olarak devre dışı

                $pdo->commit();

                $_SESSION['success_message'] = "Biletiniz başarıyla satın alındı! Koltuk No: " . $selected_seat;
                redirect('my_tickets.php');

            } catch (PDOException $e) {
                $pdo->rollBack();
                $_SESSION['error_message'] = "Bilet alımı sırasında beklenmedik bir hata oluştu. Lütfen tekrar deneyin.";
            }
        }
    }
    redirect("buy_ticket.php?trip_id=" . $trip_id);
}

?>

<div class="container page-content">
    <div class="buy-ticket-header">
        <h1>Bilet Satın Al</h1>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="message error"><?php echo $_SESSION['error_message']; ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </div>

    <div class="buy-ticket-info card">
        <h3>Sefer Bilgileri</h3>
        <div class="trip-details-grid">
            <div class="detail-item">
                <span class="label">Firma</span>
                <span class="value"><?php echo e($trip['company_name']); ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Güzergah</span>
                <span class="value"><?php echo e($trip['departure_city']); ?> → <?php echo e($trip['destination_city']); ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Kalkış</span>
                <span class="value"><?php echo date('d M Y, H:i', strtotime($trip['departure_time'])); ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Kalan Koltuk</span>
                <span class="value"><?php echo $available_seats; ?> / <?php echo $trip['capacity']; ?></span>
            </div>
            <div class="detail-item price">
                <span class="label">Fiyat</span>
                <span class="value"><?php echo e($trip['price']); ?> TL</span>
            </div>
        </div>
    </div>

    <form action="buy_ticket.php?trip_id=<?php echo $trip_id; ?>" method="POST" class="seat-selection-form card">
        <?php echo csrf_token_input(); ?>
        <h3>Koltuk Seçimi</h3>
        
        <!-- Cinsiyet Seçimi -->
        <div class="gender-selection">
            <div class="gender-option">
                <input type="radio" name="gender" id="gender-male" value="male" required>
                <label for="gender-male" class="gender-label">
                    <span class="gender-icon">👨</span>
                    Erkek
                </label>
            </div>
            <div class="gender-option">
                <input type="radio" name="gender" id="gender-female" value="female" required>
                <label for="gender-female" class="gender-label">
                    <span class="gender-icon">👩</span>
                    Kadın
                </label>
            </div>
        </div>

        <!-- Otobüs Koltuk Haritası -->
        <div class="bus-layout">
            <div class="bus-header">
                🚌 Otobüs Koltuk Haritası
            </div>
            
            <div class="seat-map">
                <?php 
                // Koltukları 2'li sıralar halinde düzenle
                $seats_per_row = 2;
                $total_rows = ceil($trip['capacity'] / $seats_per_row);
                
                for ($row = 1; $row <= $total_rows; $row++): 
                    $left_seat = ($row - 1) * $seats_per_row + 1;
                    $right_seat = ($row - 1) * $seats_per_row + 2;
                ?>
                    <div class="seat-row left">
                        <?php if ($left_seat <= $trip['capacity']): ?>
                            <?php 
                            $is_taken = in_array($left_seat, $taken_seats);
                            $is_reserved = in_array($left_seat, $reserved_seats);
                            $is_unavailable = in_array($left_seat, $unavailable_seats);
                            ?>
                            <div class="seat-container">
                                <input type="radio" name="seat" id="seat-<?php echo $left_seat; ?>" value="<?php echo $left_seat; ?>" <?php echo $is_unavailable ? 'disabled' : ''; ?> required>
                                <label for="seat-<?php echo $left_seat; ?>" class="seat <?php echo $is_taken ? 'taken' : ($is_reserved ? 'reserved' : ''); ?> <?php echo isset($seat_genders[$left_seat]) ? ($seat_genders[$left_seat] === 'male' ? 'male-occupied' : 'female-occupied') : ''; ?>">
                                    <span class="seat-number"><?php echo $left_seat; ?></span>
                                    <?php if ($is_taken): ?>
                                        <span class="seat-status">
                                            <?php if (isset($seat_genders[$left_seat])): ?>
                                                <?php echo $seat_genders[$left_seat] === 'male' ? '👨' : '👩'; ?>
                                            <?php else: ?>
                                                Dolu
                                            <?php endif; ?>
                                        </span>
                                    <?php elseif ($is_reserved): ?>
                                        <span class="seat-status">Rezerve</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="aisle-space">
                        KORİDOR
                    </div>
                    
                    <div class="seat-row right">
                        <?php if ($right_seat <= $trip['capacity']): ?>
                            <?php 
                            $is_taken = in_array($right_seat, $taken_seats);
                            $is_reserved = in_array($right_seat, $reserved_seats);
                            $is_unavailable = in_array($right_seat, $unavailable_seats);
                            ?>
                            <div class="seat-container">
                                <input type="radio" name="seat" id="seat-<?php echo $right_seat; ?>" value="<?php echo $right_seat; ?>" <?php echo $is_unavailable ? 'disabled' : ''; ?> required>
                                <label for="seat-<?php echo $right_seat; ?>" class="seat <?php echo $is_taken ? 'taken' : ($is_reserved ? 'reserved' : ''); ?> <?php echo isset($seat_genders[$right_seat]) ? ($seat_genders[$right_seat] === 'male' ? 'male-occupied' : 'female-occupied') : ''; ?>">
                                    <span class="seat-number"><?php echo $right_seat; ?></span>
                                    <?php if ($is_taken): ?>
                                        <span class="seat-status">
                                            <?php if (isset($seat_genders[$right_seat])): ?>
                                                <?php echo $seat_genders[$right_seat] === 'male' ? '👨' : '👩'; ?>
                                            <?php else: ?>
                                                Dolu
                                            <?php endif; ?>
                                        </span>
                                    <?php elseif ($is_reserved): ?>
                                        <span class="seat-status">Rezerve</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <div class="form-group">
            <label for="coupon_code">Kupon Kodu (opsiyonel)</label>
            <input type="text" id="coupon_code" name="coupon_code" placeholder="KUPON2025" class="coupon-input">
        </div>
        <button type="submit" class="btn btn-primary btn-buy">
            <span>Bilet Satın Al</span>
            <span class="btn-icon">→</span>
        </button>
    </form>
</div>

<script>
// Gerçek zamanlı koltuk durumu güncelleme
function updateSeatStatus() {
    fetch(`check_seat_status.php?trip_id=<?php echo $trip_id; ?>`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Tüm koltukları müsait olarak işaretle
                document.querySelectorAll('.seat').forEach(seat => {
                    seat.classList.remove('taken', 'reserved', 'male-occupied', 'female-occupied');
                    seat.querySelector('.seat-status')?.remove();
                    seat.querySelector('input').disabled = false;
                });
                
                // Dolu koltukları işaretle
                data.taken_seats.forEach(seatNum => {
                    const seat = document.querySelector(`#seat-${seatNum} + .seat`);
                    if (seat) {
                        seat.classList.add('taken');
                        seat.querySelector('input').disabled = true;
                        const statusSpan = document.createElement('span');
                        statusSpan.className = 'seat-status';
                        statusSpan.textContent = 'Dolu';
                        seat.appendChild(statusSpan);
                    }
                });
                
                // Rezerve koltukları işaretle
                data.reserved_seats.forEach(seatNum => {
                    const seat = document.querySelector(`#seat-${seatNum} + .seat`);
                    if (seat) {
                        seat.classList.add('reserved');
                        seat.querySelector('input').disabled = true;
                        const statusSpan = document.createElement('span');
                        statusSpan.className = 'seat-status';
                        statusSpan.textContent = 'Rezerve';
                        seat.appendChild(statusSpan);
                    }
                });
            }
        })
        .catch(error => console.error('Error updating seat status:', error));
}

// Her 10 saniyede bir güncelle
setInterval(updateSeatStatus, 10000);

// Sayfa yüklendiğinde de güncelle
document.addEventListener('DOMContentLoaded', updateSeatStatus);
</script>

<?php
require_once 'inc/footer.php';
?>
