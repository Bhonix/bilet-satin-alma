<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($pdo) || $pdo === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

require_role_company_admin();

$company_id = current_user_company_id();
if (!$company_id) {
    redirect('index.php');
}

$trip_id = trim($_GET['trip_id'] ?? '');
if (!$trip_id) {
    redirect('trips.php');
}

$stmt = $pdo->prepare('SELECT * FROM Trips WHERE id = ? AND company_id = ?');
$stmt->execute([$trip_id, $company_id]);
$trip = $stmt->fetch();

if (!$trip) {
    redirect('trips.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Güvenlik hatası. Lütfen sayfayı yenileyin.';
        security_log("CSRF token mismatch in trip edit", 'WARNING');
    }
    
    $departure_location = sanitize_input($_POST['departure_location'] ?? '');
    $arrival_location = sanitize_input($_POST['arrival_location'] ?? '');
    $departure_time = trim($_POST['departure_time'] ?? '');
    $arrival_time = trim($_POST['arrival_time'] ?? '');
    $price = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $seat_count = filter_var($_POST['seat_count'] ?? 0, FILTER_VALIDATE_INT);

    if (empty($departure_location) || empty($arrival_location) || empty($departure_time) || empty($arrival_time)) {
        $errors[] = 'Tüm alanlar zorunludur.';
    }

    if ($price === false || $price < 0) {
        $errors[] = 'Geçerli bir fiyat girin.';
    }

    if ($seat_count === false || $seat_count < 1 || $seat_count > 100) {
        $errors[] = 'Koltuk sayısı 1-100 arasında olmalıdır.';
    }

    // Kalkış ve varış zamanı kontrolü
    if (!empty($departure_time) && !empty($arrival_time)) {
        $departure_timestamp = strtotime($departure_time);
        $arrival_timestamp = strtotime($arrival_time);
        
        if ($departure_timestamp >= $arrival_timestamp) {
            $errors[] = 'Varış zamanı kalkış zamanından sonra olmalıdır.';
        }
        
        if ($departure_timestamp < time()) {
            $errors[] = 'Kalkış zamanı geçmiş bir tarih olamaz.';
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('UPDATE Trips SET departure_city = ?, destination_city = ?, departure_time = ?, arrival_time = ?, price = ?, capacity = ? WHERE id = ? AND company_id = ?');
            $stmt->execute([$departure_location, $arrival_location, $departure_time, $arrival_time, $price, $seat_count, $trip_id, $company_id]);
            
            security_log("Trip updated: $departure_location -> $arrival_location (ID: $trip_id)", 'INFO');
            $_SESSION['success_message'] = "Sefer başarıyla güncellendi.";
            redirect('trips.php');
        } catch (PDOException $e) {
            $errors[] = 'Bir sistem hatası oluştu, lütfen daha sonra tekrar deneyin.';
            security_log("Trip update error: " . $e->getMessage(), 'ERROR');
        }
    }
}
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
        <a href="trips.php" class="breadcrumb-link">Sefer Yönetimi</a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Sefer Düzenle</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">✏️</span>
                Sefer Düzenle
            </h1>
            <p class="page-subtitle">Sefer bilgilerini güncelleyin</p>
        </div>
    </div>

    <div class="admin-content">
        <div class="admin-form-card">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="modern-form">
                <?php echo csrf_token_input(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kalkış Noktası</label>
                        <input type="text" name="departure_location" class="form-input" required 
                               value="<?php echo e($trip['departure_city']); ?>" placeholder="Örn: İstanbul">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Varış Noktası</label>
                        <input type="text" name="arrival_location" class="form-input" required 
                               value="<?php echo e($trip['destination_city']); ?>" placeholder="Örn: Ankara">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kalkış Zamanı</label>
                        <input type="datetime-local" name="departure_time" class="form-input" required 
                               value="<?php echo date('Y-m-d\TH:i', strtotime($trip['departure_time'])); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Varış Zamanı</label>
                        <input type="datetime-local" name="arrival_time" class="form-input" required 
                               value="<?php echo date('Y-m-d\TH:i', strtotime($trip['arrival_time'])); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Bilet Fiyatı (TL)</label>
                        <input type="number" step="0.01" name="price" class="form-input" required 
                               value="<?php echo $trip['price']; ?>" placeholder="Örn: 150.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Koltuk Sayısı</label>
                        <input type="number" name="seat_count" class="form-input" required 
                               value="<?php echo $trip['capacity']; ?>" placeholder="Örn: 50" min="1" max="100">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Değişiklikleri Kaydet</span>
                    </button>
                    <a href="trips.php" class="btn btn-secondary">
                        <span>❌ İptal</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/company_footer.php'; ?>