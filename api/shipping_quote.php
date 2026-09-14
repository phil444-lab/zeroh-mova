<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/shipping.php';
require_once __DIR__ . '/../includes/google_maps.php';

// ---------------------------------------------------------------------
// Citation de livraison temps réel (page panier) — EasyShip.
// POST : csrf_token, country, city, postal_code (+ address/full_name/state
// optionnels). Poids et dimensions : valeurs par défaut
// (EASYSHIP_DEFAULT_WEIGHT_KG × quantité, EASYSHIP_PARCEL_DIMS) — aucun
// forfait fixe n'est utilisé ici.
// Retour JSON : le tarif le moins cher + totaux recalculés.
// ---------------------------------------------------------------------

header('Content-Type: application/json');

function quote_response(array $data): void
{
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    quote_response(['ok' => false, 'error' => 'Session expirée, recharge la page.']);
}

$lines = cart_lines();
if (empty($lines)) {
    quote_response(['ok' => false, 'error' => 'Ton panier est vide.']);
}

$city = trim($_POST['city'] ?? '');
$postalCode = trim($_POST['postal_code'] ?? '');
$countryInput = trim($_POST['country'] ?? '');
$country = pays_vers_iso2($countryInput);

if ($city === '' || $postalCode === '' || $countryInput === '') {
    quote_response(['ok' => false, 'error' => 'Renseigne le pays, la ville et le code postal pour calculer la livraison.']);
}
if ($country === '') {
    quote_response(['ok' => false, 'error' => 'Pays non reconnu (« ' . $countryInput . ' »). Utilise son nom (ex. Bénin) ou un code à 2 lettres (ex. BJ).']);
}

// Valider l'adresse avec Google Maps
$address = trim($_POST['address'] ?? '');
if ($address !== '') {
    $addressCheck = validate_address($address, $city, $postalCode, $countryInput);
    if (!$addressCheck['valid']) {
        quote_response(['ok' => false, 'error' => $addressCheck['error'] ?? 'Adresse invalide.']);
    }
}

$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
$net = max(0, $subtotal - $discount);

$defaultWeight = defined('EASYSHIP_DEFAULT_WEIGHT_KG') ? (float) EASYSHIP_DEFAULT_WEIGHT_KG : 0.3;
$parcelDims = defined('EASYSHIP_PARCEL_DIMS')
    ? EASYSHIP_PARCEL_DIMS
    : ['length' => 30, 'width' => 22, 'height' => 4];

// Livraison offerte (seule exception au devis) : pas d'appel API — 0 € immédiat.
if (is_free_shipping($net)) {
    quote_response([
        'ok' => true,
        'free' => true,
        'carrier' => null,
        'min_delivery' => null,
        'max_delivery' => null,
        'rates_count' => 0,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'shipping' => 0.0,
        'total' => $net,
    ]);
}

$esItems = [];
foreach ($lines as $line) {
    $esItems[] = [
        'name' => $line['name'] . ' — ' . $line['size'],
        'weight_kg' => $defaultWeight * max(1, (int) $line['qty']),
        'value' => $line['subtotal'],
    ];
}
$esShipTo = [
    'name'          => trim($_POST['full_name'] ?? ''),
    'phone'         => '',
    'address_line1' => trim($_POST['address'] ?? ''),
    'city'          => $city,
    'state'         => trim($_POST['state'] ?? ''),
    'postal_code'   => $postalCode,
    'country_code'  => $country,
];

if (!shipping_is_available() || !easyship_origin_is_configured()) {
    // Aucun forfait de repli : les frais affichés viennent uniquement des
    // agrégateurs EasyShip + Shippo (sauf livraison offerte, traitée plus haut).
    quote_response(['ok' => false, 'error' => 'Calcul de la livraison momentanément indisponible — il sera effectué au paiement.']);
}

try {
    $all = shipping_get_all_rates($esShipTo, $esItems, $parcelDims);
    $cheapest = shipping_cheapest($all);
    if ($cheapest === null) {
        quote_response(['ok' => false, 'error' => 'Aucun transporteur disponible pour cette destination.']);
    }
    quote_response([
        'ok' => true,
        'fallback' => false,
        'carrier' => $cheapest['courier_name'] ?: null,
        'min_delivery' => $cheapest['min_delivery'],
        'max_delivery' => $cheapest['max_delivery'],
        'rates_count' => array_sum(array_map(static fn ($s) => count($s['rates'] ?? []), $all)),
        'subtotal' => $subtotal,
        'discount' => $discount,
        'shipping' => (float) $cheapest['amount'],
        'total' => $net + (float) $cheapest['amount'],
    ]);
} catch (Throwable $ex) {
    error_log('[ZEROH MOVA][SHIP][QUOTE] ' . $ex->getMessage());
    quote_response(['ok' => false, 'error' => 'Tarif momentanément indisponible — il sera calculé au paiement.']);
}