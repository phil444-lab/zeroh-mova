<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';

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
$city = trim($_POST['city'] ?? '');
$postalCode = trim($_POST['postal_code'] ?? '');
$country = trim($_POST['country'] ?? '');

if (!$fullName || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$phone || !$address || !$city || !$postalCode || !$country) {
    $_SESSION['checkout_error'] = 'Merci de remplir correctement toutes les informations de livraison.';
    redirect(BASE_URL . '/panier.php');
}

$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
$shipping = shipping_fee_for($subtotal - $discount);
$total = max(0, $subtotal - $discount) + $shipping;
$couponCode = $_SESSION['coupon']['code'] ?? null;

$pdo = db();
$orderNumber = generer_numero_commande();
$customerId = is_customer_logged_in() ? $_SESSION['customer_id'] : null;

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO orders (order_number, customer_id, email, full_name, phone, address, city, postal_code, country, coupon_code, subtotal, shipping_fee, discount_amount, total, status, payment_status)
        VALUES (:order_number, :customer_id, :email, :full_name, :phone, :address, :city, :postal_code, :country, :coupon_code, :subtotal, :shipping_fee, :discount_amount, :total, "pending_payment", "pending")');
    $stmt->execute([
        'order_number' => $orderNumber,
        'customer_id' => $customerId,
        'email' => $email,
        'full_name' => $fullName,
        'phone' => $phone,
        'address' => $address,
        'city' => $city,
        'postal_code' => $postalCode,
        'country' => $country,
        'coupon_code' => $couponCode,
        'subtotal' => $subtotal,
        'shipping_fee' => $shipping,
        'discount_amount' => $discount,
        'total' => $total,
    ]);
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

    cart_clear();
    unset($_SESSION['coupon']);
    redirect($session['url']);
} catch (StripeException $e) {
    $_SESSION['checkout_error'] = 'Paiement momentanément indisponible : ' . $e->getMessage();
    redirect(BASE_URL . '/panier.php');
}
