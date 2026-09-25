<?php
// Devis de livraison du panier (estimation JSON pour le formulaire du panier).
// Le prix n'est jamais accepté depuis le navigateur : il est recalculé ici puis,
// au checkout, une seconde fois côté serveur avant création de la commande.
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    echo json_encode(['ok' => false, 'error' => 'Session expirée, recharge la page.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$lines = cart_lines();
$country = trim($_POST['country'] ?? '');
$zone = shipping_zone_for_country($country);
$quote = $zone ? cart_shipping_quote($country) : null;
$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
$net = max(0.0, $subtotal - $discount);

if (empty($lines)) {
    echo json_encode(['ok' => false, 'error' => 'Ton panier est vide.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$zone) {
    echo json_encode([
        'ok' => false,
        'error' => $country === ''
            ? 'Sélectionne un pays pour calculer la livraison.'
            : 'Ce pays n’est pas encore desservi. Contacte-nous pour vérifier la livraison.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$quote) {
    echo json_encode([
        'ok' => false,
        'error' => 'Aucun transporteur ne couvre ce poids pour cette destination. Contacte-nous pour un devis.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'price' => $quote['price'],
    'formatted_price' => number_format($quote['price'], 2, ',', ' ') . ' ' . $quote['currency'],
    'formatted_total' => number_format($net + $quote['price'], 2, ',', ' ') . ' €',
    'carrier' => $quote['carrier'],
    'service' => $quote['service'],
    'zone_name' => $quote['zone_name'],
    'net_weight_kg' => $quote['net_weight_kg'],
    'packaging_weight_kg' => $quote['packaging_weight_kg'],
    'gross_weight_kg' => $quote['gross_weight_kg'],
], JSON_UNESCAPED_UNICODE);
