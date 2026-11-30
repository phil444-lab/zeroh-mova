<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    redirect(BASE_URL . '/panier.php');
}

$result = validate_coupon($_POST['code'] ?? '');

if ($result['ok']) {
    $_SESSION['coupon'] = [
        'code' => $result['coupon']['code'],
        'type' => $result['coupon']['type'],
        'value' => (float) $result['coupon']['value'],
        'category_id' => $result['coupon']['category_id'] ?? null,
    ];
} else {
    $_SESSION['coupon_error'] = $result['error'];
}

redirect(BASE_URL . '/panier.php');
