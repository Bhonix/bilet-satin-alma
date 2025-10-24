<?php
require_once 'inc/error_handler.php';

// 500 Sunucu Hatası sayfası
show_error_page(
    'Sunucuda beklenmedik bir hata oluştu. Lütfen daha sonra tekrar deneyin.',
    500
);
?>
