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
?>

<?php require_once __DIR__ . '/../inc/admin_header.php'; ?>

<?php
// Firma admin kullanıcıları ve firmalarını al
$stmt = $pdo->prepare('
    SELECT u.*, bc.name as company_name 
    FROM User u 
    LEFT JOIN Bus_Company bc ON u.company_id = bc.id 
    WHERE u.role = "company_admin" 
    ORDER BY u.created_at DESC
');
$stmt->execute();
$company_admins = $stmt->fetchAll();

// Tüm firmaları al
$companies = $pdo->query('SELECT * FROM Bus_Company ORDER BY name ASC')->fetchAll();
?>

<div class="admin-container">
    <!-- Breadcrumb Navigation -->
    <div class="admin-breadcrumb">
        <a href="index.php" class="breadcrumb-link">
            <span class="breadcrumb-icon">🏠</span>
            Admin Paneli
        </a>
        <span class="breadcrumb-separator">→</span>
        <span class="breadcrumb-current">Firma Admin Kullanıcıları</span>
    </div>

    <div class="admin-page-header">
        <div class="page-title-section">
            <h1 class="page-title">
                <span class="page-icon">👥</span>
                Firma Admin Kullanıcıları
            </h1>
            <p class="page-subtitle">Firma admin kullanıcılarını yönetin</p>
        </div>
        <button class="btn btn-primary btn-create" onclick="openCreateModal()">
            <span>+ Yeni Admin Ekle</span>
        </button>
    </div>

    <div class="admin-content">
        <?php if (count($company_admins) > 0): ?>
            <div class="users-grid">
                <?php foreach ($company_admins as $admin): ?>
                    <div class="user-card">
                        <div class="user-header">
                            <div class="user-avatar">
                                <span class="avatar-icon">👤</span>
                            </div>
                            <div class="user-info">
                                <h3 class="user-name"><?php echo e($admin['full_name']); ?></h3>
                                <p class="user-email"><?php echo e($admin['email']); ?></p>
                                <p class="user-company"><?php echo e($admin['company_name'] ?: 'Firma Atanmamış'); ?></p>
                            </div>
                        </div>
                        <div class="user-stats">
                            <div class="stat-item">
                                <span class="stat-label">Bakiye</span>
                                <span class="stat-value"><?php echo number_format($admin['balance'], 0, ',', '.'); ?> TL</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Kayıt Tarihi</span>
                                <span class="stat-value"><?php echo date('d.m.Y', strtotime($admin['created_at'])); ?></span>
                            </div>
                        </div>
                        <div class="user-actions">
                            <button class="btn btn-secondary btn-sm" onclick="editUser('<?php echo $admin['id']; ?>')">
                                <span>✏️ Düzenle</span>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteUser('<?php echo $admin['id']; ?>', '<?php echo e($admin['full_name']); ?>')">
                                <span>🗑️ Sil</span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">👥</div>
                <h3>Henüz firma admin kullanıcısı bulunmuyor</h3>
                <p>İlk firma admin kullanıcısını eklemek için yukarıdaki butona tıklayın.</p>
                <button class="btn btn-primary" onclick="openCreateModal()">İlk Admin'i Ekle</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="userModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Yeni Firma Admin Ekle</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="userForm" method="post" action="users_create.php">
            <?php echo csrf_token_input(); ?>
            <input type="hidden" id="userId" name="user_id" value="">
            <div class="form-group">
                <label class="form-label">Ad Soyad</label>
                <input type="text" name="full_name" id="fullName" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">E-posta</label>
                <input type="email" name="email" id="email" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">Şifre</label>
                <input type="password" name="password" id="password" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">Firma</label>
                <select name="company_id" id="companyId" class="form-input" required>
                    <option value="">Firma Seçin</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>"><?php echo e($company['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Kaydet</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">İptal</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Yeni Firma Admin Ekle';
    document.getElementById('userForm').reset();
    document.getElementById('userId').value = '';
    document.getElementById('userModal').style.display = 'flex';
}

function editUser(userId) {
    // Bu fonksiyon AJAX ile kullanıcı bilgilerini yükleyecek
    // Şimdilik modal'ı aç
    document.getElementById('modalTitle').textContent = 'Firma Admin Düzenle';
    document.getElementById('userId').value = userId;
    document.getElementById('userModal').style.display = 'flex';
}

function deleteUser(userId, userName) {
    if (confirm(`"${userName}" kullanıcısını silmek istediğinizden emin misiniz?`)) {
        window.location.href = `users_delete.php?user_id=${userId}`;
    }
}

function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

// Modal dışına tıklayınca kapat
window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (event.target === modal) {
        closeModal();
    }
}
</script>

<style>
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #86868b;
}

.users-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.user-card {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.user-card:hover {
    transform: translateY(-5px);
}

.user-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.user-avatar {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #007AFF, #34C759);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: white;
}

.user-info h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #1d1d1f;
}

.user-info p {
    margin: 0.25rem 0 0 0;
    font-size: 0.9rem;
    color: #86868b;
}

.user-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 10px;
}

.stat-item {
    text-align: center;
}

.stat-label {
    display: block;
    font-size: 0.8rem;
    color: #86868b;
    margin-bottom: 0.25rem;
}

.stat-value {
    display: block;
    font-weight: 600;
    color: #1d1d1f;
}

.user-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
}
</style>

<?php require_once __DIR__ . '/../inc/admin_footer.php'; ?>