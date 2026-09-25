<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('❌ Méthode non autorisée (attendu POST)');
}

$csrf_from_post = $_POST['csrf_token'] ?? null;
$csrf_from_session = $_SESSION['csrf_token'] ?? null;

if (!csrf_verify($csrf_from_post)) {
    die('<h1 style="color:red;">❌ TOKEN CSRF INVALIDE</h1>' .
        '<p>POST: ' . ($csrf_from_post ? substr($csrf_from_post, 0, 10) . '...' : 'ABSENT') . '</p>' .
        '<p>SESSION: ' . ($csrf_from_session ? substr($csrf_from_session, 0, 10) . '...' : 'ABSENT') . '</p>' .
        '<p><a href="' . BASE_URL . '/panier.php">Retour au panier</a></p>');
}

$lines = cart_lines();
if (empty($lines)) {
    redirect(BASE_URL . '/panier.php');
}

$customerId = is_customer_logged_in() ? (int) $_SESSION['customer_id'] : null;
$addressChoice = ($_POST['address_choice'] ?? 'other') === 'saved' ? 'saved' : 'other';

if ($customerId !== null && $addressChoice === 'saved') {
    $addressStmt = db()->prepare('SELECT * FROM customer_addresses WHERE id = :id AND customer_id = :customer_id');
    $addressStmt->execute(['id' => (int) ($_POST['address_id'] ?? 0), 'customer_id' => $customerId]);
    $savedAddress = $addressStmt->fetch();
    if (!$savedAddress) {
        $_SESSION['checkout_error'] = 'Adresse enregistrée introuvable. Merci de renseigner une nouvelle adresse.';
        redirect(BASE_URL . '/panier.php');
    }

    $fullName = trim($savedAddress['full_name']);
    $email = trim(current_customer()['email'] ?? '');
    $phone = trim($savedAddress['phone']);
    $address = trim($savedAddress['address']);
    $district = trim($savedAddress['district'] ?? '');
    $city = trim($savedAddress['city']);
    $postalCode = trim($savedAddress['postal_code']);
    $country = trim($savedAddress['country']);
} else {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');
}

$pickup = !empty($_POST['pickup']);
$pickupAddress = trim(get_setting('warehouse_address', ''));
if ($pickup && $pickupAddress === '') {
    $_SESSION['checkout_error'] = 'Le retrait à l’entrepôt n’est pas encore configuré. Contacte-nous.';
    redirect(BASE_URL . '/panier.php');
}

if (!$fullName || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$phone || (!$pickup && (!$address || !$city || !$postalCode || !$country))) {
    $_SESSION['checkout_error'] = 'Merci de compléter les informations nécessaires à votre commande.';
    redirect(BASE_URL . '/panier.php');
}

if ($pickup) {
    $address = $pickupAddress;
    $district = '';
    $city = 'Entrepôt ZEROH MOVA';
    $postalCode = '';
    $country = 'France';
}

$shippingQuote = $pickup ? null : cart_shipping_quote($country);
$freeShipping = $pickup || shipping_quote_is_free_for_postal_code($postalCode);
if (!$shippingQuote && !$freeShipping) {
    $zone = shipping_zone_for_country($country);
    $_SESSION['checkout_error'] = $zone
        ? 'Aucun tarif automatique ne couvre ce colis pour cette destination. Contacte-nous pour un devis.'
        : 'Ce pays n’est pas encore desservi. Contacte-nous pour vérifier la livraison.';
    redirect(BASE_URL . '/panier.php');
}

$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
$net = max(0, $subtotal - $discount);
$shipping = $freeShipping ? 0.0 : (float) $shippingQuote['price'];
$total = $net + $shipping;
$couponCode = $_SESSION['coupon']['code'] ?? null;
$pdo = db();
$orderNumber = generer_numero_commande();

$pdo->beginTransaction();
try {
    $cols = 'order_number, customer_id, email, full_name, phone, address, district, city, postal_code, country, coupon_code, subtotal, shipping_fee, shipping_carrier, shipping_service, shipping_rate_id, shipping_currency, discount_amount, total, status, payment_status';
    $ph   = ':order_number, :customer_id, :email, :full_name, :phone, :address, :district, :city, :postal_code, :country, :coupon_code, :subtotal, :shipping_fee, :shipping_carrier, :shipping_service, :shipping_rate_id, :shipping_currency, :discount_amount, :total, "pending_payment", "pending"';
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
        'shipping_carrier' => $pickup ? 'Retrait à l’entrepôt' : ($freeShipping ? 'Gratuit d’office' : $shippingQuote['carrier']),
        'shipping_service' => $pickup ? 'Retrait client' : ($freeShipping ? 'Livraison 0,00 €' : $shippingQuote['service']),
        'shipping_rate_id' => $freeShipping ? null : (string) $shippingQuote['rate_id'],
        'shipping_currency' => $freeShipping ? 'EUR' : $shippingQuote['currency'],
        'discount_amount' => $discount,
        'total' => $total,
    ];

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

// Mémorise la commande en attente de paiement : si le client revient sur
// le panier après avoir payé sans passer par la page Confirmation, le
// panier sera vidé à ce moment-là (voir panier.php).
$_SESSION['pending_order'] = $orderNumber;

// IMPORTANT : le panier n'est PAS vidé ici. Le client peut revenir sans
// avoir payé — dans ce cas il doit retrouver son panier intact. Le panier
// n'est vidé qu'à la confirmation effective du paiement (confirmation.php).
redirect(BASE_URL . '/payment-method.php?order=' . urlencode($orderNumber));
