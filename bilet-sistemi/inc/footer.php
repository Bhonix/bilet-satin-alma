    </main>

<!-- Apple-Style Footer -->
<footer class="main-footer">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <p>&copy; <?php echo date('Y'); ?> BiletinOlsun. Tüm hakları saklıdır.</p>
            <div style="display: flex; gap: 2rem; align-items: center;">
                <span style="color: var(--text-secondary); font-size: 0.9rem;">Was Designed By Burak</span>
                <div style="display: flex; gap: 0.5rem;">
                    <span style="font-size: 1.2rem;">🚌</span>
                    <span style="font-size: 1.2rem;">✈️</span>
                    <span style="font-size: 1.2rem;">🚗</span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Apple-Style Toast Container -->
<div class="toast-container" id="toast-container" aria-live="polite" aria-atomic="true"></div>

<script>
(function(){
    'use strict';
    
    function showToast(message, type = 'info', duration = 4000) {
        const container = document.getElementById('toast-container');
        if (!container) return;
        
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        
        const icon = type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️';
        toast.innerHTML = `
            <span style="font-size: 1.2rem; margin-right: 0.5rem;">${icon}</span>
            <span>${message}</span>
            <button class="toast-close" aria-label="Kapat" style="margin-left: auto; background: transparent; border: 0; font-size: 1.2rem; cursor: pointer; color: var(--text-secondary); padding: 0.25rem; border-radius: 4px; transition: all 0.2s ease;">×</button>
        `;
        
        container.appendChild(toast);
        
        const timeout = setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            setTimeout(() => toast.remove(), 300);
        }, duration);
        
        toast.querySelector('.toast-close').addEventListener('click', () => {
            clearTimeout(timeout);
            toast.style.animation = 'slideOutRight 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            setTimeout(() => toast.remove(), 300);
        });
        
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }

    // Session mesajlarını kontrol et
    <?php if (isset($_SESSION['success_message'])): ?>
        showToast('<?php echo addslashes($_SESSION['success_message']); ?>', 'success', 5000);
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        showToast('<?php echo addslashes($_SESSION['error_message']); ?>', 'error', 6000);
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['timeout_message'])): ?>
        showToast('<?php echo addslashes($_SESSION['timeout_message']); ?>', 'error', 6000);
        <?php unset($_SESSION['timeout_message']); ?>
    <?php endif; ?>

    const msgSuccess = document.querySelector('.message.success');
    if (msgSuccess) { 
        showToast(msgSuccess.textContent.trim(), 'success', 5000);
        msgSuccess.style.display = 'none';
    }
    
    const msgError = document.querySelector('.message.error');
    if (msgError) { 
        showToast(msgError.textContent.trim(), 'error', 6000);
        msgError.style.display = 'none';
    }

    const passwordInput = document.getElementById('password');
    const strengthBar = document.getElementById('password-meter-bar');
    const strengthHint = document.getElementById('password-hint');
    
    if (passwordInput && strengthBar && strengthHint) {
        passwordInput.addEventListener('input', function() {
            const value = this.value;
            let score = 0;
            
            // Apple-style scoring
            if (value.length >= 8) score += 1;
            if (value.length >= 12) score += 1;
            if (/[A-Z]/.test(value)) score += 1;
            if (/[a-z]/.test(value)) score += 1;
            if (/[0-9]/.test(value)) score += 1;
            if (/[^A-Za-z0-9]/.test(value)) score += 1;
            
            const percentage = (score / 6) * 100;
            strengthBar.style.width = percentage + '%';
            strengthBar.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            
            if (score <= 2) {
                strengthBar.style.background = 'var(--apple-red)';
                strengthHint.textContent = 'Şifre gücü: Zayıf';
                strengthHint.style.color = 'var(--apple-red)';
            } else if (score <= 4) {
                strengthBar.style.background = 'var(--apple-orange)';
                strengthHint.textContent = 'Şifre gücü: Orta';
                strengthHint.style.color = 'var(--apple-orange)';
            } else {
                strengthBar.style.background = 'var(--apple-green)';
                strengthHint.textContent = 'Şifre gücü: Güçlü';
                strengthHint.style.color = 'var(--apple-green)';
            }
        });
    }

    document.addEventListener('submit', function(e) {
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        
        if (submitBtn) {
            // Add loading state
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            
            // Re-enable after 3 seconds as fallback
            setTimeout(() => {
                submitBtn.classList.remove('loading');
                submitBtn.disabled = false;
            }, 3000);
        }
    }, true);

    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
            document.body.classList.add('keyboard-navigation');
        }
    });
    
    document.addEventListener('mousedown', function() {
        document.body.classList.remove('keyboard-navigation');
    });

    function addStaggeredAnimations() {
        const cards = document.querySelectorAll('.trip-card, .ticket-card, .dashboard-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    }

    function addScrollToTop() {
        const scrollBtn = document.createElement('button');
        scrollBtn.innerHTML = '↑';
        scrollBtn.className = 'scroll-to-top';
        scrollBtn.style.cssText = `
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            box-shadow: var(--shadow-lg);
        `;
        
        document.body.appendChild(scrollBtn);
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                scrollBtn.style.opacity = '1';
                scrollBtn.style.transform = 'translateY(0)';
            } else {
                scrollBtn.style.opacity = '0';
                scrollBtn.style.transform = 'translateY(20px)';
            }
        });
        
        scrollBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    function addFormLoadingStates() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<span class="loading-spinner"></span> İşleniyor...';
                    submitBtn.disabled = true;
                }
            });
        });
    }

    function addHoverEffects() {
        const interactiveElements = document.querySelectorAll('.trip-card, .ticket-card, .dashboard-card, .btn');
        interactiveElements.forEach(el => {
            el.classList.add('interactive');
        });
    }

    function addKeyboardNavigation() {
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                const focused = document.activeElement;
                if (focused && focused.classList.contains('interactive')) {
                    e.preventDefault();
                    focused.click();
                }
            }
        });
    }

    function addScrollAnimations() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fadeInUp');
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        const animatedElements = document.querySelectorAll('.trip-card, .ticket-card, .dashboard-card, .card');
        animatedElements.forEach(el => {
            observer.observe(el);
        });
    }

    function addSeatSelectionAnimations() {
        const seats = document.querySelectorAll('.seat');
        seats.forEach(seat => {
            seat.addEventListener('click', function() {
                if (!this.classList.contains('taken')) {
                    this.style.animation = 'pulse 0.3s ease-in-out';
                    setTimeout(() => {
                        this.style.animation = '';
                    }, 300);
                }
            });
        });
    }

    function addMessageAnimations() {
        const successMessages = document.querySelectorAll('.message.success, .alert-success');
        const errorMessages = document.querySelectorAll('.message.error, .alert-danger');
        
        successMessages.forEach(msg => {
            msg.classList.add('success-animation');
        });
        
        errorMessages.forEach(msg => {
            msg.classList.add('error-animation');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        addStaggeredAnimations();
        addScrollToTop();
        addFormLoadingStates();
        addHoverEffects();
        addKeyboardNavigation();
        addScrollAnimations();
        addSeatSelectionAnimations();
        addMessageAnimations();
    });

})();
</script>

</body>
</html>

