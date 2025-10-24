<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';

require_role_company_admin();

security_log("Company admin panel access: " . ($_SESSION['user_name'] ?? 'Unknown'), 'INFO');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company_admin') {
    security_log("Unauthorized company admin access attempt from user: " . ($_SESSION['user_id'] ?? 'Unknown'), 'WARNING');
    redirect('../login.php');
}

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    security_log("Company admin session timeout: " . ($_SESSION['user_name'] ?? 'Unknown'), 'INFO');
    session_destroy();
    redirect('../login.php');
}
$_SESSION['last_activity'] = time();

set_security_headers();

$company_id = $_SESSION['company_id'] ?? null;
$company_name = 'Bilinmeyen Firma';
if ($company_id) {
    $stmt = $pdo->prepare('SELECT name FROM Bus_Company WHERE id = ?');
    $stmt->execute([$company_id]);
    $company = $stmt->fetch();
    if ($company) {
        $company_name = $company['name'];
    }
}
?>

<?php require_once __DIR__ . '/../inc/company_header.php'; ?>

<div class="admin-container">
    <!-- Company Header -->
    <div class="admin-header">
        <div class="admin-header-content">
            <div class="admin-title-section">
                <h1 class="admin-title">
                    <span class="admin-icon">🏢</span>
                    Firma Paneli
                </h1>
                <p class="admin-subtitle">Sefer yönetimi ve firma işlemleri</p>
            </div>
            <div class="admin-user-info">
                <div class="user-avatar">
                    <span class="avatar-icon">👤</span>
                </div>
                <div class="user-details">
                    <h3><?php echo e($_SESSION['user_name']); ?></h3>
                    <p class="user-role"><?php echo e($company_name); ?></p>
                    <small class="last-login">Son giriş: <?php echo date('d.m.Y H:i', $_SESSION['last_activity']); ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Company Dashboard -->
    <div class="admin-dashboard">
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">🚌</div>
                <div class="stat-content">
                    <h3><?php 
                        $trip_count = $pdo->prepare('SELECT COUNT(*) FROM Trips WHERE company_id = ?');
                        $trip_count->execute([$company_id]);
                        echo $trip_count->fetchColumn();
                    ?></h3>
                    <p>Aktif Sefer</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎫</div>
                <div class="stat-content">
                    <h3><?php 
                        $ticket_count = $pdo->prepare('SELECT COUNT(*) FROM Tickets t JOIN Trips tr ON t.trip_id = tr.id WHERE tr.company_id = ? AND t.status = "active"');
                        $ticket_count->execute([$company_id]);
                        echo $ticket_count->fetchColumn();
                    ?></h3>
                    <p>Satılan Bilet</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <h3><?php 
                        $revenue = $pdo->prepare('SELECT SUM(total_price) FROM Tickets t JOIN Trips tr ON t.trip_id = tr.id WHERE tr.company_id = ? AND t.status = "active"');
                        $revenue->execute([$company_id]);
                        echo number_format($revenue->fetchColumn() ?: 0, 0, ',', '.');
                    ?> TL</h3>
                    <p>Toplam Gelir</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-content">
                    <h3><?php 
                        $avg_revenue = $pdo->prepare('SELECT AVG(total_price) FROM Tickets t JOIN Trips tr ON t.trip_id = tr.id WHERE tr.company_id = ? AND t.status = "active"');
                        $avg_revenue->execute([$company_id]);
                        echo number_format($avg_revenue->fetchColumn() ?: 0, 0, ',', '.');
                    ?> TL</h3>
                    <p>Ortalama Bilet Fiyatı</p>
                </div>
            </div>
        </div>

        <!-- Son Seferler -->
        <div class="recent-trips-section">
            <h2 class="section-title">
                <span class="section-icon">🚌</span>
                Son Eklenen Seferler
            </h2>
            <div class="recent-trips-grid">
                <?php 
                $recent_trips = $pdo->prepare('SELECT * FROM Trips WHERE company_id = ? ORDER BY created_date DESC LIMIT 3');
                $recent_trips->execute([$company_id]);
                $trips = $recent_trips->fetchAll();
                ?>
                <?php if (count($trips) > 0): ?>
                    <?php foreach ($trips as $trip): ?>
                        <div class="trip-card">
                            <div class="trip-route">
                                <div class="route-point">
                                    <span class="point-icon">📍</span>
                                    <div class="point-info">
                                        <span class="point-city"><?php echo e($trip['departure_city']); ?></span>
                                        <span class="point-time"><?php echo date('H:i', strtotime($trip['departure_time'])); ?></span>
                                    </div>
                                </div>
                                <div class="route-arrow">→</div>
                                <div class="route-point">
                                    <span class="point-icon">🎯</span>
                                    <div class="point-info">
                                        <span class="point-city"><?php echo e($trip['destination_city']); ?></span>
                                        <span class="point-time"><?php echo date('H:i', strtotime($trip['arrival_time'])); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="trip-details">
                                <div class="trip-price"><?php echo e($trip['price']); ?> TL</div>
                                <div class="trip-capacity"><?php echo e($trip['capacity']); ?> Koltuk</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">🚌</div>
                        <h3>Henüz sefer bulunmuyor</h3>
                        <p>İlk seferinizi eklemek için aşağıdaki butona tıklayın.</p>
                        <a href="trips_create.php" class="btn btn-primary">İlk Seferi Ekle</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-actions">
            <h2 class="section-title">Sefer Yönetimi</h2>
            <div class="action-grid">
                <div class="action-card">
                    <div class="action-icon">🚌</div>
                    <div class="action-content">
                        <h3>Sefer Listesi</h3>
                        <p>Firmanıza ait tüm seferleri görüntüleyin ve yönetin.</p>
                        <div class="action-stats">
                            <span class="stat-badge"><?php 
                                $trip_count = $pdo->prepare('SELECT COUNT(*) FROM Trips WHERE company_id = ?');
                                $trip_count->execute([$company_id]);
                                echo $trip_count->fetchColumn();
                            ?> Sefer</span>
                        </div>
                    </div>
                    <a href="trips.php" class="action-button">
                        <span>Seferleri Görüntüle</span>
                        <span class="button-icon">→</span>
                    </a>
                </div>

                <div class="action-card">
                    <div class="action-icon">➕</div>
                    <div class="action-content">
                        <h3>Yeni Sefer Ekle</h3>
                        <p>Firmanız için yeni sefer rotası oluşturun ve ekleyin.</p>
                        <div class="action-stats">
                            <span class="stat-badge">Hızlı Ekleme</span>
                        </div>
                    </div>
                    <a href="trips_create.php" class="action-button">
                        <span>Sefer Ekle</span>
                        <span class="button-icon">→</span>
                    </a>
                </div>

                <div class="action-card">
                    <div class="action-icon">🎫</div>
                    <div class="action-content">
                        <h3>Kupon Yönetimi</h3>
                        <p>İndirim kuponları oluşturun ve yönetin. Kampanya sistemini kontrol edin.</p>
                        <div class="action-stats">
                            <span class="stat-badge">Kampanya Sistemi</span>
                        </div>
                    </div>
                    <a href="coupons.php" class="action-button">
                        <span>Kuponları Yönet</span>
                        <span class="button-icon">→</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.recent-trips-section {
    margin: 2rem 0;
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.section-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0 0 1.5rem 0;
    font-size: 1.3rem;
    font-weight: 600;
    color: #1d1d1f;
}

.section-icon {
    font-size: 1.2rem;
}

.recent-trips-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1rem;
}

.trip-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.trip-card:hover {
    background: #e9ecef;
    transform: translateY(-2px);
}

.trip-route {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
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

.trip-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.trip-price {
    font-weight: 700;
    color: #34C759;
    font-size: 1.1rem;
}

.trip-capacity {
    font-size: 0.9rem;
    color: #86868b;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    grid-column: 1 / -1;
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
    .recent-trips-grid {
        grid-template-columns: 1fr;
    }
    
    .trip-route {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .route-arrow {
        transform: rotate(90deg);
    }
}
</style>

<?php require_once __DIR__ . '/../inc/company_footer.php'; ?>


