<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$productId = (int) ($_POST['product_id'] ?? 0);
$size = strtoupper(trim($_POST['size'] ?? ''));
$validSizes = ['XS', 'S', 'M', 'L', 'XL'];

if (!$productId || !in_array($size, $validSizes, true)) {
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
    exit;
}

$product = get_product_by_id($productId);
if (!$product || !$product['active']) {
    echo json_encode(['ok' => false, 'error' => 'Produit introuvable.']);
    exit;
}

cart_add($productId, $size, 1);

echo json_encode(['ok' => true, 'count' => cart_count()]);
