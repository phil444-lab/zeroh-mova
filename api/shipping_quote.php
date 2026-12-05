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
$postalCode = trim($_POST['postal_code'] ?? '');
$pickup = !empty($_POST['pickup']);
$zone = shipping_zone_for_country($country);
$quote = $zone ? cart_shipping_quote($country) : null;
$isFree = $pickup;
$shippingPrice = $isFree ? 0.0 : ($quote['price'] ?? 0.0);
$subtotal = cart_subtotal();
$discount = cart_discount();
$net = max(0.0, $subtotal - $discount);

if (empty($lines)) {
    echo json_encode(['ok' => false, 'error' => 'Ton panier est vide.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$zone && !$pickup) {
    echo json_encode([
        'ok' => false,
        'error' => $country === ''
            ? 'Sélectionne un pays pour calculer la livraison.'
            : 'Ce pays n’est pas encore desservi. Contacte-nous pour vérifier la livraison.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$quote && !$isFree) {
    echo json_encode([
        'ok' => false,
        'error' => 'Aucun transporteur ne couvre ce poids pour cette destination. Contacte-nous pour un devis.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'price' => $shippingPrice,
    'formatted_price' => number_format($shippingPrice, 2, ',', ' ') . ' ' . ($quote['currency'] ?? 'EUR'),
    'formatted_total' => number_format($net + $shippingPrice, 2, ',', ' ') . ' <i class="bi bi-currency-euro"></i>',
    'carrier' => $isFree ? ($pickup ? 'Retrait en main propre' : 'Gratuit d’office') : $quote['carrier'],
    'service' => $isFree ? 'Livraison 0,00 <i class="bi bi-currency-euro"></i>' : $quote['service'],
    'zone_name' => $quote['zone_name'] ?? 'Retrait en main propre',
    'net_weight_kg' => $quote['net_weight_kg'] ?? 0,
    'packaging_weight_kg' => $quote['packaging_weight_kg'] ?? 0,
    'gross_weight_kg' => $quote['gross_weight_kg'] ?? 0,
], JSON_UNESCAPED_UNICODE);
