<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

// CSRF : cet endpoint est appelé en fetch() (main.js), le navigateur n'envoie
// donc pas de jeton implicite. Sans cette vérification, un site tiers pourrait
// POSTer ici depuis le navigateur d'un visiteur et lui remplir son panier.
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    echo json_encode(['ok' => false, 'error' => 'Session expirée. Recharge la page.']);
    exit;
}

$productId = (int) ($_POST['product_id'] ?? 0);
$size = strtoupper(trim($_POST['size'] ?? ''));
$qty = (int) ($_POST['qty'] ?? 1);
if ($qty < 1) { $qty = 1; }
if ($qty > 20) { $qty = 20; }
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

cart_add($productId, $size, $qty);

echo json_encode(['ok' => true, 'count' => cart_count()]);
