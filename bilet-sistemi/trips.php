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


$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

// Eğer parametreler boşsa, kullanıcıyı ana sayfaya yönlendir.
if (empty($from) || empty($to)) {
    redirect('index.php');
}


// Debug bilgisi ekle
error_log("Searching for trips from: $from to: $to");

$stmt = $pdo->prepare(
    'SELECT t.*, bc.name as company_name,
     (t.capacity - COALESCE(booked_count.count, 0)) as available_seats
     FROM Trips t 
     JOIN Bus_Company bc ON t.company_id = bc.id
     LEFT JOIN (
         SELECT trip_id, COUNT(*) as count
         FROM Tickets t2 
         JOIN Booked_Seats bs ON t2.id = bs.ticket_id 
         WHERE t2.status = "active"
         GROUP BY trip_id
     ) booked_count ON t.id = booked_count.trip_id
     WHERE t.departure_city = ? AND t.destination_city = ? 
     AND t.departure_time >= datetime("now")
     ORDER BY t.departure_time ASC'
);
$stmt->execute([$from, $to]);
$trips = $stmt->fetchAll();

error_log("Found " . count($trips) . " trips");

?>

<div class="container page-content">
    <div class="search-results-header">
        <h1>Sefer Arama Sonuçları</h1>
        <div class="trip-info">
            <div class="route-display">
                <span class="from-location"><?php echo e($from); ?></span>
                <div class="route-arrow">→</div>
                <span class="to-location"><?php echo e($to); ?></span>
            </div>
            <p class="result-count"><?php echo count($trips); ?> sefer bulundu</p>
        </div>
    </div>

    <div class="trip-list">
        <?php if (count($trips) > 0): ?>
            <?php foreach ($trips as $trip): ?>
                <div class="trip-card">
                    <div class="trip-company">
                        <span class="company-logo">🚌</span>
                        <?php echo e($trip['company_name']); ?>
                    </div>
                    <div class="trip-details">
                        <div class="trip-time">
                            <span class="label">Kalkış</span>
                            <span class="time"><?php echo date('H:i', strtotime($trip['departure_time'])); ?></span>
                            <span class="date"><?php echo date('d M', strtotime($trip['departure_time'])); ?></span>
                        </div>
                        <div class="trip-arrow">
                            <div class="arrow-line"></div>
                            <span class="duration"><?php 
                                $departure = strtotime($trip['departure_time']);
                                $arrival = strtotime($trip['arrival_time']);
                                $duration = $arrival - $departure;
                                $hours = floor($duration / 3600);
                                $minutes = floor(($duration % 3600) / 60);
                                echo $hours . 's ' . $minutes . 'dk';
                            ?></span>
                        </div>
                        <div class="trip-time">
                            <span class="label">Varış</span>
                            <span class="time"><?php echo date('H:i', strtotime($trip['arrival_time'])); ?></span>
                            <span class="date"><?php echo date('d M', strtotime($trip['arrival_time'])); ?></span>
                        </div>
                    </div>
                    <div class="trip-info">
                        <div class="trip-capacity">
                            <span class="capacity-label">Kalan Koltuk:</span>
                            <span class="capacity-count"><?php echo $trip['available_seats']; ?></span>
                        </div>
                        <div class="trip-price-action">
                            <div class="trip-price">
                                <span class="price-amount"><?php echo e($trip['price']); ?></span>
                                <span class="price-currency">TL</span>
                            </div>
                            <a href="buy_ticket.php?trip_id=<?php echo $trip['id']; ?>" class="btn btn-primary">
                                <span>Bilet Al</span>
                                <span class="btn-icon">→</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results">
                <div class="no-results-icon">🔍</div>
                <h3>Aradığınız kriterlere uygun sefer bulunamadı</h3>
                <p>Farklı tarih veya güzergah seçeneklerini deneyebilirsiniz.</p>
                <a href="index.php" class="btn btn-secondary">Yeni Arama Yap</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'inc/footer.php';
?>
