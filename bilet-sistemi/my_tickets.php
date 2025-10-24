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
    $_SESSION['error_message'] = "Bu sayfaya erişmek için lütfen giriş yapın.";
    redirect('login.php');
}

// Tabloya göre: User ✓, Firma Admin ✓, Admin ❌
$user_role = $_SESSION['user_role'] ?? '';
if ($user_role === 'admin') {
    security_log("Admin tried to access my_tickets: " . $_SESSION['user_id'], 'WARNING');
    $_SESSION['error_message'] = "Admin kullanıcıları bilet listesine erişemez.";
    redirect('admin/index.php');
}

$user_id = $_SESSION['user_id'];


$stmt = $pdo->prepare(
    'SELECT 
        t.*, 
        tr.departure_city, tr.destination_city, tr.departure_time,
        bc.name as company_name,
        bs.seat_number
     FROM Tickets t
     JOIN Trips tr ON t.trip_id = tr.id
     JOIN Bus_Company bc ON tr.company_id = bc.id
     JOIN Booked_Seats bs ON t.id = bs.ticket_id
     WHERE t.user_id = ?
     ORDER BY tr.departure_time DESC'
);
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll();

?>

<div class="container page-content">
    <h1>Satın Alınan Biletlerim</h1>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message success"><?php echo $_SESSION['success_message']; ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="message error"><?php echo $_SESSION['error_message']; ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['timeout_message'])): ?>
        <div class="message error"><?php echo $_SESSION['timeout_message']; ?></div>
        <?php unset($_SESSION['timeout_message']); ?>
    <?php endif; ?>

    <div class="ticket-list">
        <?php if (count($tickets) > 0): ?>
            <?php foreach ($tickets as $ticket): ?>
                <div class="ticket-card <?php echo $ticket['status'] == 'canceled' ? 'cancelled' : ''; ?>">
                    <div class="ticket-header">
                        <span class="company-name"><?php echo e($ticket['company_name']); ?></span>
                        <span class="ticket-status"><?php echo $ticket['status'] == 'active' ? 'Aktif' : 'İptal Edildi'; ?></span>
                    </div>
                    <div class="ticket-body">
                        <div class="route">
                            <span><?php echo e($ticket['departure_city']); ?></span> &rarr; <span><?php echo e($ticket['destination_city']); ?></span>
                        </div>
                        <div class="time">
                            Kalkış: <?php echo date('d M Y, H:i', strtotime($ticket['departure_time'])); ?>
                        </div>
                        <div class="details">
                            Koltuk No: <?php echo e($ticket['seat_number']); ?> | Fiyat: <?php echo e($ticket['total_price']); ?> TL
                        </div>
                        <?php if ($ticket['status'] == 'active'): 
                            // İptal süresi bilgisini göster
                            date_default_timezone_set('Europe/Istanbul');
                            $departure_timestamp = strtotime($ticket['departure_time']);
                            $current_timestamp = time();
                            $cancellation_deadline = $departure_timestamp - 3600;
                            $deadline_formatted = date('d.m.Y H:i', $cancellation_deadline);
                            
                            if ($current_timestamp <= $cancellation_deadline):
                                $time_remaining = $cancellation_deadline - $current_timestamp;
                                $hours_remaining = floor($time_remaining / 3600);
                                $minutes_remaining = floor(($time_remaining % 3600) / 60);
                        ?>
                            <div class="cancellation-info">
                                <span class="cancellation-label">İptal süresi:</span>
                                <span class="cancellation-time"><?php echo $deadline_formatted; ?></span>
                                <span class="cancellation-remaining">
                                    (<?php echo $hours_remaining; ?>s <?php echo $minutes_remaining; ?>dk kaldı)
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="cancellation-info expired">
                                <span class="cancellation-label">İptal süresi geçti:</span>
                                <span class="cancellation-time"><?php echo $deadline_formatted; ?></span>
                            </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($ticket['status'] == 'active'): ?>
                        <div class="ticket-actions">
                            <a href="download_ticket.php?ticket_id=<?php echo $ticket['id']; ?>" class="btn btn-secondary">PDF İndir</a>
                            <?php
                            // Türkiye saatini al
                            date_default_timezone_set('Europe/Istanbul');
                            
                            // Bilet iptali için kontrol: Kalkış saatine 1 saatten fazla var mı?
                            $departure_timestamp = strtotime($ticket['departure_time']);
                            $current_timestamp = time();
                            $cancellation_deadline = $departure_timestamp - 3600; // 1 saat = 3600 saniye
                            
                            if ($current_timestamp <= $cancellation_deadline): 
                                $deadline_formatted = date('d.m.Y H:i', $cancellation_deadline);
                            ?>
                                <a href="cancel_ticket.php?ticket_id=<?php echo $ticket['id']; ?>" class="btn btn-danger" onclick="return confirm('Bu bileti iptal etmek istediğinizden emin misiniz?\n\nİptal süresi: <?php echo $deadline_formatted; ?>');">İptal Et</a>
                            <?php else: 
                                $deadline_formatted = date('d.m.Y H:i', $cancellation_deadline);
                            ?>
                                <button class="btn btn-danger" disabled title="İptal süresi: <?php echo $deadline_formatted; ?>">İptal Süresi Geçti</button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-results">Henüz satın alınmış bir biletiniz bulunmamaktadır.</p>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'inc/footer.php';
?>
