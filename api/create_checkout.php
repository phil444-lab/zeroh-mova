<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';
require_once __DIR__ . '/../includes/shipping.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    redirect(BASE_URL . '/panier.php');
}

$lines = cart_lines();
if (empty($lines)) {
    redirect(BASE_URL . '/panier.php');
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$district = trim($_POST['district'] ?? '');   // quartier (optionnel)
$city = trim($_POST['city'] ?? '');
$postalCode = trim($_POST['postal_code'] ?? ''); // requis sauf livraison offerte (voir ligne ~41)
$country = trim($_POST['country'] ?? '');

if (!$fullName || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$phone || !$address || !$city || !$country) {
    $_SESSION['checkout_error'] = 'Merci de remplir toutes les informations de livraison (pays et ville requis).';
    redirect(BASE_URL . '/panier.php');
}

$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
// Livraison : 100 % temps réel EasyShip — aucun forfait fixe, ni ici ni en
// repli. La livraison offerte (net >= seuil des Réglages, frais = 0 €) est
// l'unique cas sans appel API. Le montant est calculé ci-dessous par l'API
// et ajouté au total payé via Stripe.
$net = max(0, $subtotal - $discount);
$freeShipping = is_free_shipping($net);
$shipping = 0.0;
$total = $net;
$couponCode = $_SESSION['coupon']['code'] ?? null;

// Code postal requis UNIQUEMENT si la livraison n'est pas offerte (il sert
// au calcul des frais temps réel). En cas de livraison offerte, il est
// optionnel — le client peut payer directement (champ hidden = "free").
if (!$freeShipping && $postalCode === '') {
    $_SESSION['checkout_error'] = 'Code postal requis pour calculer les frais de livraison.';
    redirect(BASE_URL . '/panier.php');
}

// Garde-fou : sans frais appliqués (champ hidden vide), on refuse le
// paiement — sauf livraison offerte. Le montant affiché n'est jamais
// réutilisé : le backend recalcule le tarif ci-dessous.
$applied = trim($_POST['shipping_fee_applied'] ?? '');
if (!$freeShipping && $applied === '') {
    $_SESSION['checkout_error'] = 'Clique sur « Appliquer les frais » pour calculer la livraison.';
    redirect(BASE_URL . '/panier.php');
}

if ($freeShipping) {
    // Livraison offerte : AUCUN appel API, frais = 0 €, on peut payer
    // directement (les informations réduites suffisent).
    $esCarrier = null;
    $esService = null;
    $esRateId  = null;
    $esCurrency = null;
    $countryIso = pays_vers_iso2($country);
} else {

// ---------------------------------------------------------------------
// Tarif de livraison temps réel EasyShip (multi-transporteurs) : le tarif
// le moins cher remplace le forfait. Ici on n'est PAS en livraison offerte
// (sinon on serait dans la branche if ci-dessus) : l'appel API est donc
// l'unique source de vérité — jamais de forfait de repli.
// ---------------------------------------------------------------------
$esCarrier = null;
$esService = null;
$esRateId  = null;
$esCurrency = null;
require_once __DIR__ . '/../includes/easyship.php';

// Pays de destination : conversion robuste en code ISO-2. Un pays inconnu
// (ou pseudo-code) ne doit JAMAIS retomber sur la France - blocage clair
// au lieu d'un tarif domestique errone facture au client (ex. Benin).
$countryIso = pays_vers_iso2($country);
if ($countryIso === '') {
    $_SESSION['checkout_error'] = 'Pays non reconnu (« ' . $country . ' »). Utilise son nom (ex. Bénin) ou un code à 2 lettres (ex. BJ).';
    redirect(BASE_URL . '/panier.php');
}

if (!shipping_is_available() || !easyship_origin_is_configured()) {
    error_log('[ZEROH MOVA][SHIP] EasyShip non configure au paiement.');
    $_SESSION['checkout_error'] = 'Livraison indisponible pour le moment. Reessaie dans quelques instants.';
    redirect(BASE_URL . '/panier.php');
}
$defaultWeight = defined('EASYSHIP_DEFAULT_WEIGHT_KG') ? (float) EASYSHIP_DEFAULT_WEIGHT_KG : 0.3;
$parcelDims = defined('EASYSHIP_PARCEL_DIMS')
    ? EASYSHIP_PARCEL_DIMS
    : ['length' => 30, 'width' => 22, 'height' => 4];
$esItems = [];
foreach ($lines as $line) {
    $esItems[] = [
        'name' => $line['name'] . ' — ' . $line['size'],
        'weight_kg' => $defaultWeight * max(1, (int) $line['qty']),
        'value' => $line['subtotal'],
    ];
}
$esShipTo = [
    'name'          => $fullName,
    'phone'         => $phone,
    'address_line1' => $address . ($district !== '' ? ' (' . $district . ')' : ''),
    'city'          => $city,
    'state'         => trim($_POST['state'] ?? ''),
    'postal_code'   => $postalCode,
    'country_code'  => $countryIso,
];
try {
    $all = shipping_get_all_rates($esShipTo, $esItems, $parcelDims);
    $esCheapest = shipping_cheapest($all);
    if ($esCheapest === null) {
        $_SESSION['checkout_error'] = 'Aucun transporteur pour cette destination. Verifie le pays, la ville et le code postal.';
        redirect(BASE_URL . '/panier.php');
    }
    $shipping = (float) $esCheapest['amount'];
    $esCarrier = $esCheapest['courier_name'] ?: null;
    $esService = ($esCheapest['service_name'] ?? '') ?: null;
    $esRateId = $esCheapest['courier_id'] ?: null;
    $esCurrency = $esCheapest['currency'] ?: 'EUR';
    $total = $net + $shipping;
} catch (Throwable $ex) {
    error_log('[ZEROH MOVA][SHIP] Tarif indisponible au paiement : ' . $ex->getMessage());
    $_SESSION['checkout_error'] = 'Frais de livraison indisponibles pour cette adresse : verifie le pays, la ville et le code postal.';
    redirect(BASE_URL . '/panier.php');
}

} // fin else (livraison non offerte)

$pdo = db();
$orderNumber = generer_numero_commande();
$customerId = is_customer_logged_in() ? $_SESSION['customer_id'] : null;

// Colonnes transporteur (database/migration_shipping.sql). Si la base ne les
// contient pas encore, on insère la commande SANS ces infos : la vente ne doit
// jamais être bloquée par une migration manquante.
static $ordersHaveShippingCols = null;
if ($ordersHaveShippingCols === null) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = " . $pdo->quote(DB_NAME) . "
              AND TABLE_NAME = 'orders'
              AND COLUMN_NAME IN ('shipping_carrier','shipping_service','shipping_rate_id','shipping_currency')");
        $ordersHaveShippingCols = (int) $stmt->fetchColumn() === 4;
    } catch (Throwable $e) {
        $ordersHaveShippingCols = false;
    }
}

$pdo->beginTransaction();
try {
    $cols = 'order_number, customer_id, email, full_name, phone, address, district, city, postal_code, country, coupon_code, subtotal, shipping_fee, discount_amount, total, status, payment_status';
    $ph   = ':order_number, :customer_id, :email, :full_name, :phone, :address, :district, :city, :postal_code, :country, :coupon_code, :subtotal, :shipping_fee, :discount_amount, :total, "pending_payment", "pending"';
    $params = [
        'order_number' => $orderNumber,
        'customer_id' => $customerId,
        'email' => $email,
        'full_name' => $fullName,
        'phone' => $phone,
        'address' => $address,
        'district' => $district !== '' ? $district : null,
        // Colonne NOT NULL : on envoie '' (et jamais null) si pas de code postal.
        'city' => $city,
        'postal_code' => $postalCode,
        'country' => $country,
        'coupon_code' => $couponCode,
        'subtotal' => $subtotal,
        'shipping_fee' => $shipping,
        'discount_amount' => $discount,
        'total' => $total,
    ];
    if ($ordersHaveShippingCols) {
        // Tarif temps reel EasyShip retenu pour cette commande.
        $cols .= ', shipping_carrier, shipping_service, shipping_rate_id, shipping_currency';
        $ph   .= ', :shipping_carrier, :shipping_service, :shipping_rate_id, :shipping_currency';
        $params['shipping_carrier']  = $esCarrier;
        $params['shipping_service']  = $esService;
        $params['shipping_rate_id']  = $esRateId;
        $params['shipping_currency'] = $esCurrency;
    }

    $stmt = $pdo->prepare("INSERT INTO orders ($cols) VALUES ($ph)");
    $stmt->execute($params);
    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, quantity, subtotal)
        VALUES (:order_id, :product_id, :product_name, :size, :unit_price, :quantity, :subtotal)');
    foreach ($lines as $line) {
        $itemStmt->execute([
            'order_id' => $orderId,
            'product_id' => $line['product_id'],
            'product_name' => $line['name'],
            'size' => $line['size'],
            'unit_price' => $line['price'],
            'quantity' => $line['qty'],
            'subtotal' => $line['subtotal'],
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    // Journaliser la raison EXACTE de l'échec (colonne manquante, contrainte...)
    // pour diagnostiquer vite, sans jamais exposer le détail technique au client.
    error_log('[ZEROH MOVA][COMMANDE] Echec création de commande : ' . $e->getMessage());
    $_SESSION['checkout_error'] = 'Impossible de créer la commande. Réessaie.';
    redirect(BASE_URL . '/panier.php');
}

$stripeLines = [];
foreach ($lines as $line) {
    $stripeLines[] = [
        'name' => $line['name'] . ' — Taille ' . $line['size'],
        'unit_price' => $line['price'],
        'quantity' => $line['qty'],
    ];
}
if ($shipping > 0) {
    $stripeLines[] = ['name' => 'Livraison', 'unit_price' => $shipping, 'quantity' => 1];
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$origin = $protocol . $_SERVER['HTTP_HOST'] . BASE_URL;

try {
    $session = stripe_create_checkout_session(
        $stripeLines,
        $origin . '/confirmation.php?session_id={CHECKOUT_SESSION_ID}&order=' . urlencode($orderNumber),
        $origin . '/panier.php',
        $email,
        $discount
    );

    $update = $pdo->prepare('UPDATE orders SET stripe_session_id = :sid WHERE id = :id');
    $update->execute(['sid' => $session['id'], 'id' => $orderId]);

    // Mémorise la commande en attente de paiement : si le client revient sur
    // le panier après avoir payé sans passer par la page Confirmation, le
    // panier sera vidé à ce moment-là (voir panier.php).
    $_SESSION['pending_order'] = $orderNumber;

    // IMPORTANT : le panier n'est PAS vidé ici. Le client peut revenir de
    // Stripe sans avoir payé (« Retour ») — dans ce cas il doit retrouver son
    // panier intact. Le panier n'est vidé qu'à la confirmation effective du
    // paiement (confirmation.php ou panier.php si la commande est payée).
    redirect($session['url']);
} catch (StripeException $e) {
    $_SESSION['checkout_error'] = 'Paiement momentanément indisponible : ' . $e->getMessage();
    redirect(BASE_URL . '/panier.php');
}
