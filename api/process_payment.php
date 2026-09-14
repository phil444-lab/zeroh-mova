<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

$payment_method = $_POST['payment_method'] ?? '';
$orderNumber = trim($_POST['order'] ?? '');

if (!$orderNumber) {
    echo json_encode(['ok' => false, 'error' => 'Commande manquante']);
    exit;
}

// Récupérer la commande
$stmt = db()->prepare('SELECT id, email, full_name, phone, address, city, postal_code, country, subtotal, shipping_fee, discount_amount, total FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['ok' => false, 'error' => 'Commande introuvable']);
    exit;
}

try {
    if ($payment_method === 'stripe') {
        handle_stripe_payment($orderNumber, $order);
    } elseif ($payment_method === 'fedapay') {
        handle_fedapay_payment($orderNumber, $order);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Méthode de paiement invalide']);
    }
} catch (Throwable $e) {
    error_log('[PAYMENT ERROR] ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Erreur lors du paiement']);
}

function handle_stripe_payment($orderNumber, $order)
{
    try {
        // Récupérer les lignes de la commande
        $stmt = db()->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = (SELECT id FROM orders WHERE order_number = :n)');
        $stmt->execute(['n' => $orderNumber]);
        $items = $stmt->fetchAll();

        $lines = [];
        foreach ($items as $item) {
            $lines[] = [
                'name' => $item['product_name'],
                'unit_price' => (float) $item['unit_price'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        // Ajouter la livraison si applicable
        if ((float) $order['shipping_fee'] > 0) {
            $lines[] = ['name' => 'Livraison', 'unit_price' => (float) $order['shipping_fee'], 'quantity' => 1];
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $origin = $protocol . $_SERVER['HTTP_HOST'] . BASE_URL;
        $discount = (float) $order['discount_amount'];

        $successUrl = $origin . '/confirmation.php?order=' . urlencode($orderNumber) . '&session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = $origin . '/payment-method.php?order=' . urlencode($orderNumber);

        error_log('[STRIPE] Creating session with:');
        error_log('[STRIPE] Lines: ' . json_encode($lines));
        error_log('[STRIPE] Success URL: ' . $successUrl);
        error_log('[STRIPE] Cancel URL: ' . $cancelUrl);
        error_log('[STRIPE] Email: ' . $order['email']);
        error_log('[STRIPE] Discount: ' . $discount);

        $session = stripe_create_checkout_session(
            $lines,
            $successUrl,
            $cancelUrl,
            $order['email'],
            $discount
        );

        error_log('[STRIPE] Session created: ' . json_encode($session));

        if (!isset($session['id'])) {
            echo json_encode([
                'ok' => false,
                'error' => 'Session Stripe invalide (pas d\'ID)',
                'debug' => $session
            ]);
            exit;
        }

        $update = db()->prepare('UPDATE orders SET stripe_session_id = :sid WHERE order_number = :on');
        $update->execute(['sid' => $session['id'], 'on' => $orderNumber]);

        echo json_encode([
            'ok' => true,
            'session_id' => $session['id'],
            'session_url' => $session['url']
        ]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
}

function handle_fedapay_payment($orderNumber, $order)
{
    $operator = $_POST['operator'] ?? '';
    $phone = $_POST['phone'] ?? '';

    if (!$operator || !$phone) {
        echo json_encode(['ok' => false, 'error' => 'Opérateur et numéro requis']);
        exit;
    }

    if (!defined('FEDAPAY_SECRET_KEY')) {
        echo json_encode(['ok' => false, 'error' => 'FedaPay non configuré']);
        exit;
    }

    try {
        // Créer une transaction FedaPay
        $payload = [
            'description' => 'Commande ' . $orderNumber,
            'amount' => (int) ceil((float) $order['total']),
            'currency' => [
                'iso' => 'EUR'
            ],
            'customer' => [
                'phone_number' => [
                    'number' => $phone
                ]
            ]
        ];

        error_log('[FEDAPAY] Payload: ' . json_encode($payload));

        $ch = curl_init('https://sandbox-api.fedapay.com/v1/transactions');
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . FEDAPAY_SECRET_KEY,
        ];

        error_log('[FEDAPAY] Secret Key: ' . substr(FEDAPAY_SECRET_KEY, 0, 20) . '...');
        error_log('[FEDAPAY] Headers: ' . json_encode($headers));

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false, // Pour debug
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        error_log('[FEDAPAY] HTTP Code: ' . $httpCode);
        error_log('[FEDAPAY] Response: ' . $response);
        error_log('[FEDAPAY] Response Length: ' . strlen($response));
        error_log('[FEDAPAY] Error: ' . $error);

        if ($error) {
            throw new Exception('Erreur curl: ' . $error);
        }

        if ($httpCode >= 400) {
            throw new Exception('FedaPay error HTTP ' . $httpCode . ': ' . $response);
        }

        if (!$response) {
            throw new Exception('FedaPay a retourné une réponse vide (HTTP ' . $httpCode . ')');
        }

        $data = json_decode($response, true);

        if ($data && isset($data['v1/transaction'])) {
            $transaction = $data['v1/transaction'];
            $_SESSION['pending_transaction'] = $transaction['id'];

            // Sauvegarder la transaction FedaPay en base
            $update = db()->prepare('UPDATE orders SET fedapay_transaction_id = :tid WHERE order_number = :on');
            $update->execute(['tid' => $transaction['id'], 'on' => $orderNumber]);

            echo json_encode([
                'ok' => true,
                'redirect_url' => $origin . '/confirmation.php?order=' . urlencode($orderNumber),
            ]);
        } else {
            echo json_encode([
                'ok' => false,
                'error' => 'Réponse FedaPay invalide',
                'debug' => $data
            ]);
        }
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
}
