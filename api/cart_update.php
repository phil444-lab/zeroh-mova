<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    redirect(BASE_URL . '/panier.php');
}

$key = $_POST['key'] ?? '';
$qty = (int) ($_POST['qty'] ?? 1);

if ($key !== '') {
    cart_update($key, max(0, min(20, $qty)));
}

redirect(BASE_URL . '/panier.php');
