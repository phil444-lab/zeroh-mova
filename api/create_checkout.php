<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/paiement.php';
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

// Mode de paiement choisi dans le formulaire du panier. Validé côté serveur :
// le navigateur n'a jamais le droit d'imposer un libellé arbitraire.
$paymentMethod = trim($_POST['payment_method'] ?? '');
if (!zm_payment_method_is_valid($paymentMethod)) {
    $_SESSION['checkout_error'] = t('checkout.paiement_requis');
    unset($_SESSION['payment_method']);
    redirect(BASE_URL . '/panier.php');
}
// Mémorisé pour pré-sélectionner le select si le client revient au panier.
$_SESSION['payment_method'] = $paymentMethod;

$customerId = is_customer_logged_in() ? (int) $_SESSION['customer_id'] : null;
$addressChoice = ($_POST['address_choice'] ?? 'other') === 'saved' ? 'saved' : 'other';

if ($customerId !== null && $addressChoice === 'saved') {
    $addressStmt = db()->prepare('SELECT * FROM customer_addresses WHERE id = :id AND customer_id = :customer_id');
    $addressStmt->execute(['id' => (int) ($_POST['address_id'] ?? 0), 'customer_id' => $customerId]);
    $savedAddress = $addressStmt->fetch();
    if (!$savedAddress) {
        $_SESSION['checkout_error'] = t('checkout.adresse_introuvable');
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

// Le retrait n'exige AUCUNE information de livraison de la part du client : il
// vient récupérer sa commande lui-même, et le récapitulatif n'affiche donc
// AUCUNE adresse (il montre « Retrait en main propre » via orders.pickup). Le
// lieu de retrait lui est communiqué sur la messagerie Instagram : il n'y a
// donc aucune adresse d'entrepôt à rattacher à la commande.
if (!$fullName || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$phone || (!$pickup && (!$address || !$city || !$postalCode || !$country))) {
    $_SESSION['checkout_error'] = t('checkout.infos_incompletes');
    redirect(BASE_URL . '/panier.php');
}

// En retrait, on neutralise l'adresse : les colonnes restent NOT NULL en base,
// elles portent un libellé interne. Aucune adresse de livraison (ni celle du
// client, ni celle de la boutique) n'est enregistrée ni affichée.
if ($pickup) {
    $address = 'Retrait en main propre';
    $district = '';
    $city = 'Retrait en main propre';
    $postalCode = '';
    $country = 'Retrait en main propre';
}

$shippingQuote = $pickup ? null : cart_shipping_quote($country);
$freeShipping = $pickup;
if (!$shippingQuote && !$freeShipping) {
    $zone = shipping_zone_for_country($country);
    $_SESSION['checkout_error'] = $zone
        ? t('checkout.pays_non_deserve_zone')
        : t('checkout.pays_non_deserve_pays');
    redirect(BASE_URL . '/panier.php');
}

$subtotal = cart_subtotal();
$discount = cart_discount();
$net = max(0, $subtotal - $discount);
$shipping = $freeShipping ? 0.0 : (float) $shippingQuote['price'];
$total = $net + $shipping;
$couponCode = $_SESSION['coupon']['code'] ?? null;

// Vérification rapide du coupon avant de créer la commande
if (!empty($couponCode)) {
    $couponCheck = db()->prepare('SELECT usage_limit, used_count, active FROM coupons WHERE code = :code');
    $couponCheck->execute(['code' => $couponCode]);
    $couponRow = $couponCheck->fetch();
    if (!$couponRow || !$couponRow['active']) {
        $_SESSION['checkout_error'] = t('checkout.code_promo_invalide');
        redirect(BASE_URL . '/panier.php');
    }
    if ($couponRow['usage_limit'] !== null && (int) $couponRow['used_count'] >= (int) $couponRow['usage_limit']) {
        $_SESSION['checkout_error'] = t('checkout.code_promo_limite');
        redirect(BASE_URL . '/panier.php');
    }
}

$pdo = db();
$orderNumber = generer_numero_commande();

// --- Vérification rapide du stock avant d'ouvrir la transaction ---
foreach ($lines as $line) {
    if (!empty($line['stock_suffisant']) && $line['stock_suffisant'] === true) {
        continue;
    }
    $stock = get_product_size_stock($line['product_id'], $line['size']);
    if ($stock === null || (int) $stock < (int) $line['qty']) {
        $_SESSION['checkout_error'] = t('checkout.stock_insuffisant', [$line['name'], $line['size']]);
        redirect(BASE_URL . '/panier.php');
    }
}

$pdo->beginTransaction();
try {
    // Verrouiller les lignes de stock pour éviter la survente concurrente.
    // SELECT ... FOR UPDATE bloque les autres transactions tant que la nôtre
    // n'est pas commise ou annulée.
    foreach ($lines as $line) {
        $lockStmt = $pdo->prepare(
            'SELECT stock FROM product_sizes WHERE product_id = :pid AND size = :size FOR UPDATE'
        );
        $lockStmt->execute(['pid' => $line['product_id'], 'size' => $line['size']]);
        $stockRow = $lockStmt->fetch();
        if (!$stockRow || (int) $stockRow['stock'] < (int) $line['qty']) {
            throw new Exception('Stock insuffisant pour « ' . $line['name'] . ' » (taille ' . $line['size'] . ').');
        }
    }

    // Colonnes ajoutées après la création initiale du tunnel : leur absence
    // (migration non appliquée) ne doit pas faire échouer la commande.
    $optionalColumns = [];
    foreach (['payment_method' => 'payment_method', 'pickup' => 'pickup'] as $colonne => $param) {
        $presente = (bool) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE() AND table_name = 'orders'
                AND column_name = '$colonne'"
        )->fetchColumn();
        if ($presente) {
            $optionalColumns[$colonne] = $param;
        }
    }

    // Langue du client au moment de la commande : sert à envoyer les emails
    // clients (reçu, confirmation commande, confirmation paiement) dans la
    // bonne langue. L'email admin reste en français.
    $lang = zm_langue();

    $optionalColumns = [];
    foreach (['payment_method' => 'payment_method', 'pickup' => 'pickup', 'lang' => 'lang'] as $colonne => $param) {
        $presente = (bool) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE() AND table_name = 'orders'
                AND column_name = '$colonne'"
        )->fetchColumn();
        if ($presente) {
            $optionalColumns[$colonne] = $param;
        }
    }

    $cols = 'order_number, customer_id, email, full_name, phone, address, district, city, postal_code, country, coupon_code, subtotal, shipping_fee, shipping_carrier, shipping_service, shipping_rate_id, shipping_currency, discount_amount, total, status, payment_status';
    $ph   = ':order_number, :customer_id, :email, :full_name, :phone, :address, :district, :city, :postal_code, :country, :coupon_code, :subtotal, :shipping_fee, :shipping_carrier, :shipping_service, :shipping_rate_id, :shipping_currency, :discount_amount, :total, "pending_payment", "pending"';
    foreach ($optionalColumns as $param) {
        $cols .= ', ' . $param;
        $ph   .= ', :' . $param;
    }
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
        'shipping_carrier' => $pickup ? 'Retrait en main propre' : ($freeShipping ? 'Gratuit d’office' : $shippingQuote['carrier']),
        'shipping_service' => $pickup ? 'Retrait en main propre' : ($freeShipping ? 'Livraison 0,00 <i class="bi bi-currency-euro"></i>' : $shippingQuote['service']),
        'shipping_rate_id' => $freeShipping ? null : (string) $shippingQuote['rate_id'],
        'shipping_currency' => $freeShipping ? 'EUR' : $shippingQuote['currency'],
        'discount_amount' => $discount,
        'total' => $total,
    ];
    if (isset($optionalColumns['payment_method'])) {
        $params['payment_method'] = $paymentMethod;
    }
    if (isset($optionalColumns['pickup'])) {
        $params['pickup'] = $pickup ? 1 : 0;
    }
    if (isset($optionalColumns['lang'])) {
        $params['lang'] = $lang;
    }

    $stmt = $pdo->prepare("INSERT INTO orders ($cols) VALUES ($ph)");
    $stmt->execute($params);
    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, quantity, subtotal, color_mode, color_value, color_angle, personnalisation_noms)
        VALUES (:order_id, :product_id, :product_name, :size, :unit_price, :quantity, :subtotal, :color_mode, :color_value, :color_angle, :personnalisation_noms)');
    foreach ($lines as $line) {
        // Noms de personnalisation : acceptés même si le nombre ne correspond pas
        // exactement à la quantité (stockés tels quels).
        $product = get_product_by_id($line['product_id']);
        if ($product && zm_produit_requiert_noms($product)) {
            $noms = zm_get_personnalisation_noms($line);
            $nomsJson = json_encode(array_values($noms), JSON_UNESCAPED_UNICODE);
        } else {
            $nomsJson = null;
        }
        $itemStmt->execute([
            'order_id' => $orderId,
            'product_id' => $line['product_id'],
            'product_name' => $line['name'],
            'size' => $line['size'],
            'unit_price' => $line['price'],
            'quantity' => $line['qty'],
            'subtotal' => $line['subtotal'],
            'color_mode' => $line['color_mode'] ?? null,
            'color_value' => $line['color_value'] ?? null,
            'color_angle' => $line['color_angle'] ?? null,
            'personnalisation_noms' => $nomsJson,
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    // Journaliser la raison EXACTE de l'échec (colonne manquante, contrainte...)
    // pour diagnostiquer vite, sans jamais exposer le détail technique au client.
    error_log('[ZEROH MOVA][COMMANDE] Echec création de commande : ' . $e->getMessage());
    $_SESSION['checkout_error'] = t('checkout.echec_creation');
    redirect(BASE_URL . '/panier.php');
}

// Mémorise la commande en attente de validation : si le client revient sur
// le panier sans avoir validé le récapitulatif, la commande fantôme est
// supprimée (voir panier.php) et il retrouve son panier intact.
$_SESSION['pending_order'] = $orderNumber;
// Mémorise aussi le numéro dans une clé dédiée au récapitulatif : c'est
// elle qui autorise la validation (empêche de valider la commande d'autrui
// en devinant un numéro, qui est court et devinable).
$_SESSION['recap_order'] = $orderNumber;

// IMPORTANT : le panier n'est PAS vidé ici. Le client peut revenir sans
// avoir validé — il doit alors retrouver son panier intact. Le panier n'est
// vidé qu'à la validation de la commande (api/confirm_order.php).
redirect(BASE_URL . '/commande-recap.php?order=' . urlencode($orderNumber));
