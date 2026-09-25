<?php
require_once __DIR__ . '/../includes/functions.php';

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Session expirée.']);
        exit;
    }
    redirect(BASE_URL . '/panier.php');
}

$key = $_POST['key'] ?? '';
$qty = (int) ($_POST['qty'] ?? 1);
$removed = false;
$newQty = 0;

if ($key !== '') {
    $newQty = max(0, min(20, $qty));
    if ($newQty <= 0) {
        cart_remove($key);
        $removed = true;
    } else {
        cart_update($key, $newQty);
    }
}

if ($isAjax) {
    header('Content-Type: application/json');

    $lineSubtotal = 0.0;
    if (!$removed) {
        foreach (cart_lines() as $l) {
            if ($l['key'] === $key) {
                $lineSubtotal = $l['subtotal'];
                break;
            }
        }
    }

    $subtotal = cart_subtotal();
    $discount = cart_discount($subtotal);
    $country = trim($_POST['country'] ?? '');
    $quote = $country !== '' ? cart_shipping_quote($country) : null;
    $shipping = $quote ? (float) $quote['price'] : null;
    $total = max(0, $subtotal - $discount) + ($shipping ?? 0.0);

    echo json_encode([
        'ok' => true,
        'removed' => $removed,
        'qty' => $removed ? 0 : $newQty,
        'line_subtotal' => $lineSubtotal,
        'count' => cart_count(),
        'subtotal' => $subtotal,
        'discount' => $discount,
        'shipping' => $shipping,
        'total' => $total
    ]);
    exit;
}

redirect(BASE_URL . '/panier.php');
