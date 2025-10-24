<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/db.php';
/** @var PDO $pdo */
require_role_admin();

$coupon_id = filter_input(INPUT_GET, 'coupon_id', FILTER_VALIDATE_INT);
if ($coupon_id) {
    $stmt = $pdo->prepare('DELETE FROM Coupons WHERE id = ?');
    $stmt->execute([$coupon_id]);
}
redirect('coupons.php');