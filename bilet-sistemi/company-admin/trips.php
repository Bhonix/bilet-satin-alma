<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */
require_role_company_admin();

$company_id = current_user_company_id();
if (!$company_id) {
    redirect('index.php');
}

$stmt = $pdo->prepare('SELECT tr.*, c.name as company_name FROM Trips tr JOIN Bus_Company c ON tr.company_id = c.id WHERE tr.company_id = ? ORDER BY tr.departure_time DESC');
$stmt->execute([$company_id]);
$trips = $stmt->fetchAll();
?>

<?php require_once __DIR__ . '/../inc/company_header.php'; ?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Firma Paneli
        </a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Sefer Yönetimi</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">🚌</span>
                Sefer Yönetimi
            </h1>
            <p class="page-subtitle">Firmanıza ait seferleri yönetin</p>
        </div>
        <a href="trips_create.php" class="btn btn-primary btn-create">
            <span>+ Yeni Sefer Ekle</span>
        </a>
    </div>

    <div class="admin-content">
        <?php if (count($trips) > 0): ?>
            <div class="trips-grid">
                <?php foreach ($trips as $trip): ?>
                    <div class="trip-card">
                        <div class="trip-header">
                            <div class="trip-route">
                                <div class="route-point">
                                    <span class="point-icon">📍</span>
                                    <div class="point-info">
                                        <span class="point-label">Kalkış</span>
                                        <span class="point-city"><?php echo e($trip['departure_city']); ?></span>
                                        <span class="point-time"><?php echo date('d.m.Y H:i', strtotime($trip['departure_time'])); ?></span>
                                    </div>
                                </div>
                                <div class="route-arrow">→</div>
                                <div class="route-point">
                                    <span class="point-icon">🎯</span>
                                    <div class="point-info">
                                        <span class="point-label">Varış</span>
                                        <span class="point-city"><?php echo e($trip['destination_city']); ?></span>
                                        <span class="point-time"><?php echo date('d.m.Y H:i', strtotime($trip['arrival_time'])); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="trip-price">
                                <span class="price-amount"><?php echo e($trip['price']); ?> TL</span>
                                <span class="price-label">Bilet Fiyatı</span>
                            </div>
                        </div>
                        <div class="trip-stats">
                            <div class="stat-item">
                                <span class="stat-label">Kapasite</span>
                                <span class="stat-value"><?php echo e($trip['capacity']); ?> Koltuk</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Durum</span>
                                <span class="stat-value status-active">Aktif</span>
                            </div>
                        </div>
                        <div class="trip-actions">
                            <a href="trips_edit.php?trip_id=<?php echo $trip['id']; ?>" class="btn btn-secondary btn-sm">
                                <span>✏️ Düzenle</span>
                            </a>
                            <a href="trips_delete.php?trip_id=<?php echo $trip['id']; ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('Bu seferi silmek istediğinizden emin misiniz?')">
                                <span>🗑️ Sil</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🚌</div>
                <h3>Henüz sefer bulunmuyor</h3>
                <p>İlk seferinizi eklemek için yukarıdaki butona tıklayın.</p>
                <a href="trips_create.php" class="btn btn-primary">İlk Seferi Ekle</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/company_footer.php'; ?>


