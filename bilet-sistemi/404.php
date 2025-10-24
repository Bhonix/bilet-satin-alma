<?php
require_once 'inc/security.php';
secure_session_start();
require_once 'inc/header.php';
?>

<div class="error-container">
    <div class="error-content">
        <div class="error-icon">🚫</div>
        <h1 class="error-title">404</h1>
        <h2 class="error-subtitle">Sayfa Bulunamadı</h2>
        <p class="error-description">
            Aradığınız sayfa mevcut değil veya taşınmış olabilir.
        </p>
        <div class="error-actions">
            <a href="index.php" class="btn btn-primary">
                <span>🏠 Ana Sayfaya Dön</span>
            </a>
            <a href="javascript:history.back()" class="btn btn-secondary">
                <span>⬅️ Geri Git</span>
            </a>
        </div>
    </div>
</div>

<style>
.error-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.error-content {
    text-align: center;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 3rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    max-width: 500px;
    width: 100%;
}

.error-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
}

.error-title {
    font-size: 4rem;
    font-weight: 700;
    color: #1d1d1f;
    margin: 0;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.error-subtitle {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1d1d1f;
    margin: 0.5rem 0;
}

.error-description {
    color: #86868b;
    font-size: 1.1rem;
    margin: 1.5rem 0 2rem 0;
    line-height: 1.6;
}

.error-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    font-size: 1rem;
}

.btn-primary {
    background: linear-gradient(135deg, #007AFF, #34C759);
    color: white;
    box-shadow: 0 4px 15px rgba(0, 122, 255, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 122, 255, 0.4);
    text-decoration: none;
    color: white;
}

.btn-secondary {
    background: rgba(0, 0, 0, 0.05);
    color: #1d1d1f;
    border: 1px solid rgba(0, 0, 0, 0.1);
}

.btn-secondary:hover {
    background: rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
    text-decoration: none;
    color: #1d1d1f;
}

@media (max-width: 768px) {
    .error-content {
        padding: 2rem;
    }
    
    .error-title {
        font-size: 3rem;
    }
    
    .error-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php require_once 'inc/footer.php'; ?>
