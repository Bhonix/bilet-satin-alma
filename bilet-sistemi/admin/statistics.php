<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($pdo) || $pdo === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

require_role_admin();

// İstatistikleri al
$total_users = $pdo->query('SELECT COUNT(*) FROM User WHERE role = "user"')->fetchColumn();
$total_companies = $pdo->query('SELECT COUNT(*) FROM Bus_Company')->fetchColumn();
$total_trips = $pdo->query('SELECT COUNT(*) FROM Trips')->fetchColumn();
$total_tickets = $pdo->query('SELECT COUNT(*) FROM Tickets')->fetchColumn();
$total_revenue = $pdo->query('SELECT SUM(total_price) FROM Tickets WHERE status = "active"')->fetchColumn() ?: 0;

// Son 30 günün istatistikleri
$recent_tickets = $pdo->query('SELECT COUNT(*) FROM Tickets WHERE created_at >= datetime("now", "-30 days")')->fetchColumn();
$recent_revenue = $pdo->query('SELECT SUM(total_price) FROM Tickets WHERE created_at >= datetime("now", "-30 days") AND status = "active"')->fetchColumn() ?: 0;

// En popüler güzergahlar
$popular_routes = $pdo->query('
    SELECT departure_city, destination_city, COUNT(*) as trip_count
    FROM Trips 
    GROUP BY departure_city, destination_city 
    ORDER BY trip_count DESC 
    LIMIT 5
')->fetchAll();

// En çok bilet satan firmalar
$top_companies = $pdo->query('
    SELECT bc.name, COUNT(t.id) as ticket_count, SUM(t.total_price) as revenue
    FROM Bus_Company bc
    LEFT JOIN Trips tr ON bc.id = tr.company_id
    LEFT JOIN Tickets t ON tr.id = t.trip_id AND t.status = "active"
    GROUP BY bc.id, bc.name
    ORDER BY ticket_count DESC
    LIMIT 5
')->fetchAll();
?>

<?php require_once __DIR__ . '/../inc/admin_header.php'; ?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Admin Paneli
        </a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Sistem İstatistikleri</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">📊</span>
                Sistem İstatistikleri
            </h1>
            <p class="page-subtitle">Sistem performansı ve kullanım verileri</p>
        </div>
    </div>

    <div class="admin-content">
        <!-- Genel İstatistikler -->
        <div class="stats-section">
            <h2 class="section-title">Genel İstatistikler</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_users); ?></h3>
                        <p>Kayıtlı Kullanıcı</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏢</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_companies); ?></h3>
                        <p>Aktif Firma</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🚌</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_trips); ?></h3>
                        <p>Toplam Sefer</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🎫</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_tickets); ?></h3>
                        <p>Satılan Bilet</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_revenue, 0, ',', '.'); ?> TL</h3>
                        <p>Toplam Gelir</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($recent_tickets); ?></h3>
                        <p>Son 30 Gün Bilet</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Son 30 Gün Gelir -->
        <div class="revenue-section">
            <h2 class="section-title">Son 30 Gün Gelir</h2>
            <div class="revenue-card">
                <div class="revenue-amount"><?php echo number_format($recent_revenue, 0, ',', '.'); ?> TL</div>
                <div class="revenue-label">Son 30 günde elde edilen gelir</div>
            </div>
        </div>

        <!-- En Popüler Güzergahlar -->
        <div class="routes-section">
            <h2 class="section-title">En Popüler Güzergahlar</h2>
            <div class="routes-list">
                <?php if (count($popular_routes) > 0): ?>
                    <?php foreach ($popular_routes as $index => $route): ?>
                        <div class="route-item">
                            <div class="route-rank">#<?php echo $index + 1; ?></div>
                            <div class="route-info">
                                <div class="route-path">
                                    <?php echo e($route['departure_city']); ?> → <?php echo e($route['destination_city']); ?>
                                </div>
                                <div class="route-count"><?php echo $route['trip_count']; ?> sefer</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Henüz sefer verisi bulunmuyor.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- En Çok Bilet Satan Firmalar -->
        <div class="companies-section">
            <h2 class="section-title">En Çok Bilet Satan Firmalar</h2>
            <div class="companies-list">
                <?php if (count($top_companies) > 0): ?>
                    <?php foreach ($top_companies as $index => $company): ?>
                        <div class="company-item">
                            <div class="company-rank">#<?php echo $index + 1; ?></div>
                            <div class="company-info">
                                <div class="company-name"><?php echo e($company['name']); ?></div>
                                <div class="company-stats">
                                    <span class="ticket-count"><?php echo $company['ticket_count']; ?> bilet</span>
                                    <span class="revenue"><?php echo number_format($company['revenue'], 0, ',', '.'); ?> TL gelir</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Henüz bilet satış verisi bulunmuyor.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.stats-section {
    margin-bottom: 3rem;
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1d1d1f;
    margin: 0 0 2rem 0;
    text-align: center;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.revenue-section {
    margin-bottom: 3rem;
}

.revenue-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    text-align: center;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.revenue-amount {
    font-size: 3rem;
    font-weight: 700;
    color: #34C759;
    margin-bottom: 0.5rem;
}

.revenue-label {
    font-size: 1.1rem;
    color: #86868b;
}

.routes-section, .companies-section {
    margin-bottom: 3rem;
}

.routes-list, .companies-list {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.route-item, .company-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border-radius: 12px;
    margin-bottom: 0.75rem;
    background: rgba(0, 122, 255, 0.05);
    border: 1px solid rgba(0, 122, 255, 0.1);
    transition: all 0.3s ease;
}

.route-item:hover, .company-item:hover {
    background: rgba(0, 122, 255, 0.1);
    transform: translateX(5px);
}

.route-rank, .company-rank {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #007AFF, #AF52DE);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.1rem;
}

.route-info, .company-info {
    flex: 1;
}

.route-path, .company-name {
    font-size: 1.1rem;
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 0.25rem;
}

.route-count, .company-stats {
    font-size: 0.9rem;
    color: #86868b;
}

.company-stats {
    display: flex;
    gap: 1rem;
}

.ticket-count, .revenue {
    background: rgba(0, 122, 255, 0.1);
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
}

.ticket-count {
    color: #007AFF;
}

.revenue {
    color: #34C759;
}

.empty-state {
    text-align: center;
    padding: 2rem;
    color: #86868b;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .route-item, .company-item {
        flex-direction: column;
        text-align: center;
        gap: 0.75rem;
    }
    
    .company-stats {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .revenue-amount {
        font-size: 2rem;
    }
}
</style>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>