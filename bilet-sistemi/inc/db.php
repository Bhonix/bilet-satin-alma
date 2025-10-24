<?php
$db_path = __DIR__ . '/../database/bilet_sistemi.db';

// Veritabanı dosyasının varlığını kontrol et
if (!file_exists($db_path)) {
    die("Veritabanı dosyası bulunamadı: " . $db_path);
}

try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Bağlantıyı test et
    $pdo->query('SELECT 1');
    
    // PDO'yu global yap
    $GLOBALS['pdo'] = $pdo;
    
} catch (PDOException $e) {
    die("Veritabanı bağlantısı kurulamadı: " . $e->getMessage());
}

// PDO değişkenini global olarak kullanılabilir hale getir
if (!isset($GLOBALS['pdo'])) {
    $GLOBALS['pdo'] = $pdo;
}
?>

