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
    redirect('login.php');
}

// Firma admini ise company-admin paneline yönlendir
if ($_SESSION['user_role'] === 'company_admin') {
    redirect('company-admin/index.php');
}

// Admin ise admin paneline yönlendir
if ($_SESSION['user_role'] === 'admin') {
    redirect('admin/index.php');
}

$user_id = $_SESSION['user_id'];

// Kullanıcı bilgilerini al
$stmt = $pdo->prepare('SELECT * FROM User WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Son biletleri al
$stmt = $pdo->prepare('
    SELECT t.*, tr.departure_city, tr.destination_city, tr.departure_time, tr.arrival_time, 
           bc.name as company_name, bs.seat_number
    FROM Tickets t 
    JOIN Trips tr ON t.trip_id = tr.id 
    JOIN Bus_Company bc ON tr.company_id = bc.id
    JOIN Booked_Seats bs ON t.id = bs.ticket_id
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC 
    LIMIT 5
');
$stmt->execute([$user_id]);
$recent_tickets = $stmt->fetchAll();

// Toplam bilet sayısı
$stmt = $pdo->prepare('SELECT COUNT(*) FROM Tickets WHERE user_id = ?');
$stmt->execute([$user_id]);
$total_tickets = $stmt->fetchColumn();

// Toplam harcama
$stmt = $pdo->prepare('SELECT SUM(total_price) FROM Tickets WHERE user_id = ?');
$stmt->execute([$user_id]);
$total_spent = $stmt->fetchColumn() ?: 0;
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <div class="welcome-section">
            <h1 class="welcome-title">
                <span class="welcome-icon">👋</span>
                Hoş Geldin, <?php echo e($user['full_name']); ?>!
            </h1>
            <p class="welcome-subtitle">BiletinOlsun'a hoş geldin. Yolculuklarını yönet ve yeni seferler keşfet.</p>
        </div>
        <div class="user-balance">
            <div class="balance-card">
                <div class="balance-icon">💰</div>
                <div class="balance-info">
                    <span class="balance-label">Bakiyeniz</span>
                    <span class="balance-amount"><?php echo number_format($user['balance'], 0, ',', '.'); ?> TL</span>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon">🎫</div>
            <div class="stat-content">
                <h3><?php echo $total_tickets; ?></h3>
                <p>Toplam Bilet</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💸</div>
            <div class="stat-content">
                <h3><?php echo number_format($total_spent, 0, ',', '.'); ?> TL</h3>
                <p>Toplam Harcama</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⭐</div>
            <div class="stat-content">
                <h3>4.8</h3>
                <p>Müşteri Puanı</p>
            </div>
        </div>
    </div>

    <div class="dashboard-content">
        <div class="content-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-icon">🎫</span>
                    Son Biletlerim
                </h2>
                <a href="my_tickets.php" class="view-all-link">Tümünü Gör</a>
            </div>
            
            <?php if (count($recent_tickets) > 0): ?>
                <div class="tickets-list">
                    <?php foreach ($recent_tickets as $ticket): ?>
                        <div class="ticket-card">
                            <div class="ticket-route">
                                <div class="route-point">
                                    <span class="point-icon">📍</span>
                                    <div class="point-info">
                                        <span class="point-city"><?php echo e($ticket['departure_city']); ?></span>
                                        <span class="point-time"><?php echo date('H:i', strtotime($ticket['departure_time'])); ?></span>
                                    </div>
                                </div>
                                <div class="route-arrow">→</div>
                                <div class="route-point">
                                    <span class="point-icon">🎯</span>
                                    <div class="point-info">
                                        <span class="point-city"><?php echo e($ticket['destination_city']); ?></span>
                                        <span class="point-time"><?php echo date('H:i', strtotime($ticket['arrival_time'])); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="ticket-details">
                                <div class="ticket-company"><?php echo e($ticket['company_name']); ?></div>
                                <div class="ticket-seat">Koltuk: <?php echo e($ticket['seat_number']); ?></div>
                                <div class="ticket-price"><?php echo e($ticket['total_price']); ?> TL</div>
                            </div>
                            <div class="ticket-actions">
                                <a href="download_ticket.php?ticket_id=<?php echo $ticket['id']; ?>" class="btn btn-primary btn-sm">
                                    <span>📄 İndir</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🎫</div>
                    <h3>Henüz biletiniz yok</h3>
                    <p>İlk biletinizi satın almak için sefer arayın.</p>
                    <a href="index.php" class="btn btn-primary">Sefer Ara</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-icon">🚀</span>
                    Hızlı İşlemler
                </h2>
            </div>
            
            <div class="quick-actions">
                <a href="index.php" class="action-card">
                    <div class="action-icon">🔍</div>
                    <div class="action-content">
                        <h3>Sefer Ara</h3>
                        <p>Yeni seferler keşfet</p>
                    </div>
                </a>
                
                <a href="my_tickets.php" class="action-card">
                    <div class="action-icon">🎫</div>
                    <div class="action-content">
                        <h3>Biletlerim</h3>
                        <p>Biletlerimi görüntüle</p>
                    </div>
                </a>
                
                <a href="trips.php?from=İstanbul&to=Ankara" class="action-card">
                    <div class="action-icon">🏙️</div>
                    <div class="action-content">
                        <h3>Popüler Rota</h3>
                        <p>İstanbul → Ankara</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
    font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'SF Pro Text', 'Helvetica Neue', Helvetica, Arial, sans-serif;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 3rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 2rem;
    border-radius: 20px;
    color: white;
}

.welcome-section h1 {
    margin: 0;
    font-size: 2rem;
    font-weight: 700;
}

.welcome-subtitle {
    margin: 0.5rem 0 0 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.user-balance {
    background: rgba(255, 255, 255, 0.1);
    padding: 1.5rem;
    border-radius: 15px;
    backdrop-filter: blur(10px);
}

.balance-card {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.balance-icon {
    font-size: 2rem;
}

.balance-info {
    display: flex;
    flex-direction: column;
}

.balance-label {
    font-size: 0.9rem;
    opacity: 0.8;
}

.balance-amount {
    font-size: 1.5rem;
    font-weight: 700;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.stat-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    font-size: 2rem;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-content h3 {
    margin: 0;
    font-size: 1.8rem;
    font-weight: 700;
    color: #1d1d1f;
}

.stat-content p {
    margin: 0.25rem 0 0 0;
    color: #86868b;
    font-weight: 500;
}

.dashboard-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
}

.content-section {
    background: white;
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #f0f0f0;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0;
    font-size: 1.3rem;
    font-weight: 600;
    color: #1d1d1f;
}

.view-all-link {
    color: #007AFF;
    text-decoration: none;
    font-weight: 500;
}

.view-all-link:hover {
    text-decoration: underline;
}

.tickets-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.ticket-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.ticket-card:hover {
    background: #e9ecef;
    transform: translateX(5px);
}

.ticket-route {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 1;
}

.route-point {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.point-icon {
    font-size: 1.2rem;
}

.point-info {
    display: flex;
    flex-direction: column;
}

.point-city {
    font-weight: 600;
    color: #1d1d1f;
}

.point-time {
    font-size: 0.9rem;
    color: #86868b;
}

.route-arrow {
    font-size: 1.5rem;
    color: #007AFF;
    font-weight: 700;
}

.ticket-details {
    text-align: center;
    min-width: 150px;
}

.ticket-company {
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 0.25rem;
}

.ticket-seat {
    font-size: 0.9rem;
    color: #86868b;
    margin-bottom: 0.25rem;
}

.ticket-price {
    font-weight: 700;
    color: #34C759;
    font-size: 1.1rem;
}

.ticket-actions {
    display: flex;
    gap: 0.5rem;
}

.quick-actions {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}

.action-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 12px;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    border: 1px solid #e9ecef;
}

.action-card:hover {
    background: #e9ecef;
    transform: translateY(-2px);
    text-decoration: none;
    color: inherit;
}

.action-icon {
    font-size: 1.5rem;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #007AFF, #34C759);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.action-content h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #1d1d1f;
}

.action-content p {
    margin: 0.25rem 0 0 0;
    color: #86868b;
    font-size: 0.9rem;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
}

.empty-state h3 {
    margin: 0 0 0.5rem 0;
    color: #1d1d1f;
}

.empty-state p {
    margin: 0 0 2rem 0;
    color: #86868b;
}

@media (max-width: 768px) {
    .dashboard-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .dashboard-content {
        grid-template-columns: 1fr;
    }
    
    .ticket-card {
        flex-direction: column;
        text-align: center;
    }
    
    .ticket-route {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .route-arrow {
        transform: rotate(90deg);
    }
}
</style>

<?php require_once 'inc/footer.php'; ?>
