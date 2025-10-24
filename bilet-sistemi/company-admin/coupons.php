<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/security.php';
/** @var PDO $pdo */

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

require_role_company_admin();

$company_id = current_user_company_id();
if (!$company_id) {
    redirect('index.php');
}

// Kuponları al
$stmt = $pdo->prepare('
    SELECT c.*, 
           COUNT(uc.id) as used_count,
           (c.usage_limit - COUNT(uc.id)) as remaining_uses
    FROM Coupons c 
    LEFT JOIN User_Coupons uc ON c.id = uc.coupon_id 
    GROUP BY c.id
    ORDER BY c.created_at DESC
');
$stmt->execute();
$coupons = $stmt->fetchAll();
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
        <span class="breadcrumb-current">Kupon Yönetimi</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">🎫</span>
                Kupon Yönetimi
            </h1>
            <p class="page-subtitle">İndirim kuponlarını yönetin</p>
        </div>
        <a href="coupons_create.php" class="btn btn-primary btn-create">
            <span>+ Yeni Kupon Ekle</span>
        </a>
    </div>

    <div class="admin-content">
        <?php if (count($coupons) > 0): ?>
            <div class="coupons-grid">
                <?php foreach ($coupons as $coupon): ?>
                    <div class="coupon-card <?php echo $coupon['expire_date'] < date('Y-m-d H:i:s') ? 'expired' : ''; ?>">
                        <div class="coupon-header">
                            <div class="coupon-code">
                                <span class="code-text"><?php echo e($coupon['code']); ?></span>
                                <span class="discount-amount">%<?php echo $coupon['discount']; ?></span>
                            </div>
                            <div class="coupon-status">
                                <?php if ($coupon['expire_date'] < date('Y-m-d H:i:s')): ?>
                                    <span class="status-badge expired">Süresi Dolmuş</span>
                                <?php elseif ($coupon['remaining_uses'] <= 0): ?>
                                    <span class="status-badge used-up">Kullanım Limiti Dolmuş</span>
                                <?php else: ?>
                                    <span class="status-badge active">Aktif</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="coupon-details">
                            <div class="detail-item">
                                <span class="detail-label">İndirim Oranı</span>
                                <span class="detail-value">%<?php echo $coupon['discount']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Kullanım Limiti</span>
                                <span class="detail-value"><?php echo $coupon['usage_limit']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Kullanılan</span>
                                <span class="detail-value"><?php echo $coupon['used_count']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Kalan</span>
                                <span class="detail-value"><?php echo $coupon['remaining_uses']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Son Kullanma</span>
                                <span class="detail-value"><?php echo date('d.m.Y H:i', strtotime($coupon['expire_date'])); ?></span>
                            </div>
                        </div>
                        <div class="coupon-actions">
                            <button class="btn btn-secondary btn-sm" onclick="editCoupon('<?php echo $coupon['id']; ?>')">
                                <span>✏️ Düzenle</span>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteCoupon('<?php echo $coupon['id']; ?>', '<?php echo e($coupon['code']); ?>')">
                                <span>🗑️ Sil</span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🎫</div>
                <h3>Henüz kupon bulunmuyor</h3>
                <p>İlk kuponunuzu eklemek için yukarıdaki butona tıklayın.</p>
                <a href="coupons_create.php" class="btn btn-primary">İlk Kuponu Ekle</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="couponModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Yeni Kupon Ekle</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="couponForm" method="post" action="coupons_create.php">
            <?php echo csrf_token_input(); ?>
            <input type="hidden" id="couponId" name="coupon_id" value="">
            <div class="form-group">
                <label class="form-label">Kupon Kodu</label>
                <input type="text" name="code" id="code" class="form-input" required placeholder="Örn: SUMMER20">
            </div>
            <div class="form-group">
                <label class="form-label">İndirim Oranı (%)</label>
                <input type="number" name="discount" id="discount" class="form-input" required min="1" max="100" placeholder="Örn: 20">
            </div>
            <div class="form-group">
                <label class="form-label">Kullanım Limiti</label>
                <input type="number" name="usage_limit" id="usageLimit" class="form-input" required min="1" placeholder="Örn: 100">
            </div>
            <div class="form-group">
                <label class="form-label">Son Kullanma Tarihi</label>
                <input type="datetime-local" name="expire_date" id="expireDate" class="form-input" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Kaydet</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">İptal</button>
            </div>
        </form>
    </div>
</div>

<script>
// Sayfa yüklendiğinde test
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, testing modal elements...');
    const modal = document.getElementById('couponModal');
    const form = document.getElementById('couponForm');
    const title = document.getElementById('modalTitle');
    
    if (modal) console.log('Modal element found');
    else console.error('Modal element NOT found');
    
    if (form) console.log('Form element found');
    else console.error('Form element NOT found');
    
    if (title) console.log('Title element found');
    else console.error('Title element NOT found');
});

function openCreateModal() {
    console.log('openCreateModal called');
    try {
        document.getElementById('modalTitle').textContent = 'Yeni Kupon Ekle';
        document.getElementById('couponForm').reset();
        document.getElementById('couponId').value = '';
        document.getElementById('couponModal').style.display = 'flex';
        console.log('Modal opened successfully');
    } catch (error) {
        console.error('Error opening modal:', error);
        alert('Modal açılırken hata oluştu: ' + error.message);
    }
}

function editCoupon(couponId) {
    // Bu fonksiyon AJAX ile kupon bilgilerini yükleyecek
    // Şimdilik modal'ı aç
    document.getElementById('modalTitle').textContent = 'Kupon Düzenle';
    document.getElementById('couponId').value = couponId;
    document.getElementById('couponModal').style.display = 'flex';
}

function deleteCoupon(couponId, couponCode) {
    if (confirm(`"${couponCode}" kuponunu silmek istediğinizden emin misiniz?`)) {
        window.location.href = `coupons_delete.php?coupon_id=${couponId}`;
    }
}

function closeModal() {
    document.getElementById('couponModal').style.display = 'none';
}

// Modal dışına tıklayınca kapat
window.onclick = function(event) {
    const modal = document.getElementById('couponModal');
    if (event.target === modal) {
        closeModal();
    }
}
</script>

<style>
.coupons-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
}

.coupon-card {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
    border-left: 4px solid #34C759;
}

.coupon-card.expired {
    border-left-color: #FF3B30;
    opacity: 0.7;
}

.coupon-card:hover {
    transform: translateY(-5px);
}

.coupon-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.coupon-code {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.code-text {
    font-family: 'SF Mono', Monaco, monospace;
    font-weight: 700;
    font-size: 1.2rem;
    color: #1d1d1f;
    background: #f8f9fa;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    border: 2px dashed #34C759;
}

.discount-amount {
    font-size: 1.5rem;
    font-weight: 700;
    color: #34C759;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.status-badge.active {
    background: #d4edda;
    color: #155724;
}

.status-badge.expired {
    background: #f8d7da;
    color: #721c24;
}

.status-badge.used-up {
    background: #fff3cd;
    color: #856404;
}

.coupon-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-label {
    font-size: 0.8rem;
    color: #86868b;
    font-weight: 500;
}

.detail-value {
    font-weight: 600;
    color: #1d1d1f;
}

.coupon-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
}
</style>

<?php require_once __DIR__ . '/../inc/company_footer.php'; ?>