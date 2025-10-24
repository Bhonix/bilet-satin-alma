<?php
require_once 'inc/db.php';
require_once 'inc/functions.php';
require_once 'inc/security.php';

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

secure_session_start();

set_security_headers();

if (!isset($_SESSION['user_id'])) {
    security_log("Unauthorized ticket download attempt from guest", 'WARNING');
    redirect('login.php');
}

// Tabloya göre: Sadece User ✓, Firma Admin ❌, Admin ❌
$user_role = $_SESSION['user_role'] ?? '';
if ($user_role !== 'user') {
    security_log("Non-user tried to download ticket: " . $_SESSION['user_id'] . " (role: " . $user_role . ")", 'WARNING');
    $_SESSION['error_message'] = "Bu işlem sadece normal kullanıcılar için geçerlidir.";
    if ($user_role === 'admin') {
        redirect('admin/index.php');
    } elseif ($user_role === 'company_admin') {
        redirect('company-admin/index.php');
    } else {
        redirect('login.php');
    }
}

$ticket_id = trim($_GET['ticket_id'] ?? '');
if (!$ticket_id) {
    security_log("Empty ticket ID in download request from user: " . $_SESSION['user_id'], 'WARNING');
    redirect('my_tickets.php');
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT 
        t.*, 
        tr.departure_city, tr.destination_city, tr.departure_time, tr.arrival_time,
        bc.name as company_name,
        bs.seat_number
     FROM Tickets t
     JOIN Trips tr ON t.trip_id = tr.id
     JOIN Bus_Company bc ON tr.company_id = bc.id
     JOIN Booked_Seats bs ON t.id = bs.ticket_id
     WHERE t.id = ? AND t.user_id = ? AND t.status = "active"'
);
$stmt->execute([$ticket_id, $user_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    security_log("IDOR attempt: User $user_id tried to download ticket $ticket_id", 'WARNING');
    $_SESSION['error_message'] = "Geçersiz bilet. Bu bilet indirilemez.";
    redirect('my_tickets.php');
}

if ($ticket['user_id'] !== $user_id) {
    security_log("IDOR violation: User $user_id tried to access ticket $ticket_id owned by " . $ticket['user_id'], 'CRITICAL');
    $_SESSION['error_message'] = "Bu bilet size ait değil.";
    redirect('my_tickets.php');
}

security_log("Ticket download: User $user_id downloaded ticket $ticket_id", 'INFO');


?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bilet - <?php echo e($ticket['company_name']); ?></title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Helvetica Neue', Arial, sans-serif;
            margin: 0;
            padding: 2rem;
            background: #f5f5f7;
            color: #1d1d1f;
        }
        .ticket-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            overflow: hidden;
        }
        .ticket-header {
            background: linear-gradient(135deg, #007AFF, #AF52DE);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .ticket-header h1 {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
        }
        .ticket-body {
            padding: 2rem;
        }
        .ticket-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .info-item {
            background: #f2f2f7;
            padding: 1rem;
            border-radius: 12px;
        }
        .info-label {
            font-size: 0.9rem;
            color: #86868b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }
        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1d1d1f;
        }
        .route-display {
            text-align: center;
            margin: 2rem 0;
            padding: 1.5rem;
            background: linear-gradient(135deg, #007AFF, #AF52DE);
            color: white;
            border-radius: 12px;
        }
        .route-arrow {
            font-size: 2rem;
            margin: 1rem 0;
        }
        .ticket-footer {
            background: #f2f2f7;
            padding: 1.5rem;
            text-align: center;
            border-top: 1px solid #e5e5ea;
        }
        .qr-code {
            width: 120px;
            height: 120px;
            margin: 0 auto 1rem;
            display: block;
        }
        @media print {
            body { background: white; }
            .ticket-container { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <div class="ticket-header">
            <h1>🚌 BiletinOlsun</h1>
            <p>Otobüs Bileti</p>
        </div>
        
        <div class="ticket-body">
            <div class="route-display">
                <div style="font-size: 1.2rem; font-weight: 700;">
                    <?php echo e($ticket['departure_city']); ?>
                </div>
                <div class="route-arrow">→</div>
                <div style="font-size: 1.2rem; font-weight: 700;">
                    <?php echo e($ticket['destination_city']); ?>
                </div>
            </div>
            
            <div class="ticket-info">
                <div class="info-item">
                    <div class="info-label">Firma</div>
                    <div class="info-value"><?php echo e($ticket['company_name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Koltuk No</div>
                    <div class="info-value"><?php echo e($ticket['seat_number']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Kalkış</div>
                    <div class="info-value"><?php echo date('d M Y, H:i', strtotime($ticket['departure_time'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Varış</div>
                    <div class="info-value"><?php echo date('d M Y, H:i', strtotime($ticket['arrival_time'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Fiyat</div>
                    <div class="info-value"><?php echo e($ticket['total_price']); ?> TL</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Bilet No</div>
                    <div class="info-value">#<?php echo str_pad($ticket['id'], 6, '0', STR_PAD_LEFT); ?></div>
                </div>
            </div>
        </div>
        
        <div class="ticket-footer">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?php echo urlencode('BiletinOlsun|' . $ticket['id'] . '|' . $ticket['user_id'] . '|' . $ticket['trip_id']); ?>" 
                 alt="QR Code" class="qr-code">
            <p style="margin: 0; color: #86868b; font-size: 0.9rem;">
                Bu bilet geçerlidir. Yolculuk sırasında yanınızda bulundurun.
            </p>
            <p style="margin: 0.5rem 0 0 0; color: #86868b; font-size: 0.8rem;">
                Bilet No: #<?php echo str_pad($ticket['id'], 6, '0', STR_PAD_LEFT); ?> | 
                Tarih: <?php echo date('d.m.Y H:i'); ?>
            </p>
        </div>
    </div>
    
    <script>
        // Print functionality
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
