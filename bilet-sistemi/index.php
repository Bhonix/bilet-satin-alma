<?php
require_once 'inc/security.php';
secure_session_start();
require_once 'inc/db.php';

// PDO kontrolü
if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
    die("Veritabanı bağlantısı kurulamadı.");
}

$pdo = $GLOBALS['pdo'];

require_once 'inc/header.php';

try {
    $departure_locations_stmt = $pdo->query('SELECT DISTINCT departure_city FROM Trips ORDER BY departure_city ASC');
    $departure_locations = $departure_locations_stmt->fetchAll(PDO::FETCH_COLUMN);

    $arrival_locations_stmt = $pdo->query('SELECT DISTINCT destination_city FROM Trips ORDER BY destination_city ASC');
    $arrival_locations = $arrival_locations_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    die("Veritabanı hatası: Konumlar alınamadı.");
}

?>

<div class="bg-slideshow" aria-hidden="true">
    <div class="bg-slide bg-slide-a"></div>
    <div class="bg-slide bg-slide-b"></div>
    <div class="bg-overlay"></div>
</div>

<div class="homepage-search">
    <div class="container">
        <h1>Hayalinizdeki Yolculuğa İlk Adımı Atın</h1>
        <p>Varış noktanızı seçin, size en uygun seferleri bulalım.</p>
        <form action="trips.php" method="GET" class="search-form">
            <div class="form-group">
                <label for="from">Nereden</label>
                <select name="from" id="from" required>
                    <option value="" disabled selected>Kalkış Noktası Seçin</option>
                    <?php foreach ($departure_locations as $location): ?>
                        <option value="<?php echo e($location); ?>"><?php echo e($location); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="to">Nereye</label>
                <select name="to" id="to" required>
                    <option value="" disabled selected>Varış Noktası Seçin</option>
                    <?php foreach ($arrival_locations as $location): ?>
                        <option value="<?php echo e($location); ?>"><?php echo e($location); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <span>Sefer Ara</span>
            </button>
        </form>
    </div>
</div>

<?php
require_once 'inc/footer.php';
?>

<script>
(function() {
    'use strict';
    const images = [
        'images/amerika.jpg',
        'images/almanya.jpg', 
        'images/ingiltere.jpg',
        'images/türkiye.jpg',
        'images/ispanya.jpg'
    ];

    const container = document.querySelector('.bg-slideshow');
    if (!container) return;

    const slideA = container.querySelector('.bg-slide-a');
    const slideB = container.querySelector('.bg-slide-b');
    let visibleOnA = true;
    let index = 0;
    const DURATION_MS = 5000;

    function setBackground(el, url) {
        el.style.backgroundImage = `url(${url})`;
        el.style.backgroundSize = 'cover';
        el.style.backgroundPosition = 'center';
        el.style.backgroundRepeat = 'no-repeat';
    }

    function preloadImage(url) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(url);
            img.onerror = reject;
            img.src = url;
        });
    }

    Promise.all(images.map(preloadImage)).then(() => {
        setBackground(slideA, images[0]);
        slideA.classList.add('is-visible');
        setBackground(slideB, images[1 % images.length]);
        index = 1;

        setInterval(() => {
            const nextIndex = (index + 1) % images.length;
            
            if (visibleOnA) {
                setBackground(slideB, images[index]);
                slideB.classList.add('is-visible');
                slideA.classList.remove('is-visible');
            } else {
                setBackground(slideA, images[index]);
                slideA.classList.add('is-visible');
                slideB.classList.remove('is-visible');
            }
            
            visibleOnA = !visibleOnA;
            index = nextIndex;
        }, DURATION_MS);
    }).catch(console.error);

    document.documentElement.style.scrollBehavior = 'smooth';

    const searchForm = document.querySelector('.search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
            }
        });
    }

    const formElements = document.querySelectorAll('input, select, button');
    formElements.forEach(el => {
        el.addEventListener('focus', function() {
            this.style.transform = 'scale(1.02)';
        });
        
        el.addEventListener('blur', function() {
            this.style.transform = 'scale(1)';
        });
    });

    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const parallax = scrolled * 0.5;
        container.style.transform = `translateY(${parallax}px)`;
    });

})();
</script>

