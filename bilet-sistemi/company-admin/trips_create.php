<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */
require_role_company_admin();

$company_id = current_user_company_id();
if (!$company_id) { redirect('index.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $departure_location = trim($_POST['departure_location'] ?? '');
    $arrival_location = trim($_POST['arrival_location'] ?? '');
    $departure_time = trim($_POST['departure_time'] ?? '');
    $arrival_time = trim($_POST['arrival_time'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $seat_count = trim($_POST['seat_count'] ?? '');

    if ($departure_location === '' || $arrival_location === '' || $departure_time === '' || $arrival_time === '' || $price === '' || $seat_count === '') {
        $errors[] = 'Tüm alanlar zorunludur.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO Trips (company_id, departure_city, destination_city, departure_time, arrival_time, price, capacity) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$company_id, $departure_location, $arrival_location, $departure_time, $arrival_time, $price, $seat_count]);
        redirect('trips.php');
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
        <span class="breadcrumb-current">Yeni Sefer</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">➕</span>
                Yeni Sefer Ekle
            </h1>
            <p class="page-subtitle">Firmanız için yeni bir sefer oluşturun</p>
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
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kalkış Noktası</label>
                        <input type="text" name="departure_location" class="form-input" required placeholder="Örn: İstanbul">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Varış Noktası</label>
                        <input type="text" name="arrival_location" class="form-input" required placeholder="Örn: Ankara">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kalkış Zamanı</label>
                        <input type="datetime-local" name="departure_time" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Varış Zamanı</label>
                        <input type="datetime-local" name="arrival_time" class="form-input" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Bilet Fiyatı (TL)</label>
                        <input type="number" step="0.01" name="price" class="form-input" required placeholder="Örn: 150.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Koltuk Sayısı</label>
                        <input type="number" name="seat_count" class="form-input" required placeholder="Örn: 50">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <span>💾 Seferi Kaydet</span>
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


