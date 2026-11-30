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
$validSizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', 'TU'];

if (!$productId || !in_array($size, $validSizes, true)) {
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
    exit;
}

$product = get_product_by_id($productId);
if (!$product || !$product['active']) {
    echo json_encode(['ok' => false, 'error' => 'Produit introuvable.']);
    exit;
}

// Couleur du motif (optionnelle : unie ou dégradé).
$colorMode   = trim($_POST['color_mode'] ?? '');
$colorValue  = trim($_POST['color_value'] ?? '');
$colorAngle  = isset($_POST['color_angle']) ? (int) $_POST['color_angle'] : null;
if ($colorMode === '') { $colorMode = null; }
if ($colorValue === '') { $colorValue = null; }

// Noms de personnalisation (article "I FEEL THE ZEROH") : JSON ou liste séparée par des sauts de ligne.
$personnalisationNoms = null;
if (isset($_POST['personnalisation_noms'])) {
    $raw = trim($_POST['personnalisation_noms']);
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        $personnalisationNoms = is_array($decoded) ? $decoded : preg_split('/[\r\n]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
    }
}

// Noms de personnalisation : acceptés même si le nombre ne correspond pas
// exactement à la quantité (un simple avertissement est affiché côté client).
$ajoute = cart_add($productId, $size, $qty, $colorMode, $colorValue, $colorAngle, $personnalisationNoms);
if (!$ajoute) {
    echo json_encode([
        'ok' => false,
        'error' => 'Stock insuffisant pour cette taille. La quantité demandée n\'est pas disponible.'
    ]);
    exit;
}

echo json_encode(['ok' => true, 'count' => cart_count()]);
