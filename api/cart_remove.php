<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    redirect(BASE_URL . '/panier.php');
}

$key = $_POST['key'] ?? '';
if ($key !== '') {
    cart_remove($key);
}

redirect(BASE_URL . '/panier.php');
