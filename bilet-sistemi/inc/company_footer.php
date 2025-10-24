    </main>

    <!-- Apple-Style Footer -->
    <footer class="company-footer">
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <p>&copy; <?php echo date('Y'); ?> BiletinOlsun Firma Paneli. Tüm hakları saklıdır.</p>
                <div style="display: flex; gap: 2rem; align-items: center;">
                    <span style="color: var(--text-secondary); font-size: 0.9rem;">Firma Panel v1.0</span>
                    <div style="display: flex; gap: 0.5rem;">
                        <span style="font-size: 1.2rem;">🏢</span>
                        <span style="font-size: 1.2rem;">🚌</span>
                        <span style="font-size: 1.2rem;">🎫</span>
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

        // Company admin panel specific functionality
        function addCompanyAnimations() {
            const cards = document.querySelectorAll('.trip-card, .stat-card, .action-card');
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
            const interactiveElements = document.querySelectorAll('.trip-card, .stat-card, .action-card, .btn');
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

            const animatedElements = document.querySelectorAll('.trip-card, .stat-card, .action-card, .card');
            animatedElements.forEach(el => {
                observer.observe(el);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            addCompanyAnimations();
            addScrollToTop();
            addFormLoadingStates();
            addHoverEffects();
            addKeyboardNavigation();
            addScrollAnimations();
        });

    })();
    </script>

</body>
</html>