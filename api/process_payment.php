<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => t('payment.erreur_methode')]);
    exit;
}

$payment_method = $_POST['payment_method'] ?? '';
$orderNumber = trim($_POST['order'] ?? '');

if (!$orderNumber) {
    echo json_encode(['ok' => false, 'error' => t('payment.erreur_commande_manquante')]);
    exit;
}

// Récupérer la commande
$stmt = db()->prepare('SELECT id, email, full_name, phone, address, city, postal_code, country, subtotal, shipping_fee, discount_amount, total FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['ok' => false, 'error' => t('payment.erreur_commande_introuvable')]);
    exit;
}

try {
    if ($payment_method === 'stripe') {
        handle_stripe_payment($orderNumber, $order);
    } elseif ($payment_method === 'fedapay') {
        handle_fedapay_payment($orderNumber, $order);
    } else {
        echo json_encode(['ok' => false, 'error' => t('payment.erreur_methode_invalide')]);
    }
} catch (Throwable $e) {
    error_log('[PAYMENT ERROR] ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => t('payment.erreur_generique')]);
}

function handle_stripe_payment($orderNumber, $order)
{
    try {
        // Récupérer les lignes de la commande
        $stmt = db()->prepare('SELECT product_name, unit_price, quantity, color_mode, color_value, color_angle FROM order_items WHERE order_id = (SELECT id FROM orders WHERE order_number = :n)');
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
                'error' => t('payment.erreur_session_stripe'),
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
        error_log('[PAYMENT ERROR][STRIPE] ' . $e->getMessage());
        echo json_encode(['ok' => false, 'error' => t('payment.erreur_generique')]);
    }
}

function handle_fedapay_payment($orderNumber, $order)
{
    $phone = trim($_POST['phone'] ?? '');

    if (!$phone) {
        echo json_encode(['ok' => false, 'error' => t('payment.erreur_telephone_requis')]);
        exit;
    }

    if (!defined('FEDAPAY_SECRET_KEY')) {
        echo json_encode(['ok' => false, 'error' => t('payment.erreur_fedapay_config')]);
        exit;
    }

    // Normalisation du numéro : on ne garde que les chiffres, sans le « + ».
    // Formats acceptés : 0166000001 (local Bénin 10 chiffres, 2024+),
    // 66000001 (ancien format 8 chiffres), 2290166000001 / 01166000001
    // (+ indicatif), +2290166000001.
    $digits = preg_replace('/\D+/', '', $phone);
    if (strpos($digits, '229') === 0) {
        $digits = substr($digits, 3);
    }
    if (strlen($digits) === 8) {
        // Ancien format 8 chiffres -> nouveau format 10 chiffres Bénin :
        // les mobiles commencent par 01/02/03 + ancien préfixe opérateur.
        // 66/67/68 (MTN), 61/62 (Moov/Celtiis) -> préfixe « 01 » par défaut.
        $digits = '01' . $digits;
    }
    if (strlen($digits) !== 10) {
        echo json_encode(['ok' => false, 'error' => t('payment.erreur_numero_invalide')]);
        exit;
    }

    $isSandbox = strpos(FEDAPAY_SECRET_KEY, 'sk_sandbox_') === 0;
    if ($isSandbox) {
        // Sandbox FedaPay : la méthode « Momo Test » n'approuve QUE le numéro
        // de test dédié +229 0166000001. Tout autre numéro est décliné sans
        // code d'erreur (vérifié : 0166000001 = approved, 66000001 et
        // 62000001 = declined). On force donc ce numéro en sandbox.
        if ($digits !== '0166000001') {
            $digits = '0166000001';
        }
        error_log('[FEDAPAY] Sandbox : numéro forcé au numéro de test 0166000001 (soumis : ' . $phone . ')');
    }

    try {
        // Origine du site (comme dans handle_stripe_payment) pour les URLs de retour
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $origin = $protocol . $_SERVER['HTTP_HOST'] . BASE_URL;

        // Client complet (recommandé par la doc FedaPay) : la page de paiement
        // affiche sinon « Unknown Unknown » et peut rester bloquée.
        $nameParts = preg_split('/\s+/', trim((string) $order['full_name']), 2) ?: [];
        $firstname = $nameParts[0] ?? 'Client';
        $lastname  = $nameParts[1] ?? 'ZEROH MOVA';

        // Créer une transaction FedaPay
        // Montant : les prix du site sont en EUR, mais FedaPay facture le Mobile
        // Money en XOF → conversion au taux fixe officiel (1 EUR = 655,957 XOF).
        $currencyIso = defined('FEDAPAY_CURRENCY') ? FEDAPAY_CURRENCY : 'XOF';
        $amountEur = (float) $order['total'];
        if ($currencyIso === 'XOF') {
            $amount = (int) round($amountEur * (defined('FEDAPAY_EUR_TO_XOF') ? FEDAPAY_EUR_TO_XOF : 655.957));
        } else {
            $amount = (int) ceil($amountEur);
        }
        error_log('[FEDAPAY] Montant : ' . $amountEur . ' EUR -> ' . $amount . ' ' . $currencyIso);

        $payload = [
            'description' => 'Commande ' . $orderNumber,
            'amount' => $amount,
            // ATTENTION : les méthodes Mobile Money du sandbox sont en XOF.
            // Pour tester avec les numéros de test FedaPay, laisser FEDAPAY_CURRENCY
            // à 'XOF' dans includes/config.php (EUR ne fonctionne qu'avec la carte).
            'currency' => [
                'iso' => defined('FEDAPAY_CURRENCY') ? FEDAPAY_CURRENCY : 'XOF'
            ],
            'customer' => [
                'firstname' => $firstname,
                'lastname'  => $lastname,
                'email'     => $order['email'],
                'phone_number' => [
                    'number'  => $digits,
                    'country' => defined('FEDAPAY_PHONE_COUNTRY') ? FEDAPAY_PHONE_COUNTRY : 'bj'
                ]
            ],
            // URL où FedaPay renvoie le NAVIGATEUR du client après le paiement
            // (redirection navigateur : localhost fonctionne en dev, pas besoin de ngrok)
            'callback_url' => $origin . '/confirmation.php?order=' . urlencode($orderNumber),
            // Pour rapprocher la transaction FedaPay de notre commande
            'custom_metadata' => [
                'order_number' => $orderNumber
            ],
        ];

        error_log('[FEDAPAY] Payload: ' . json_encode($payload));

        $ch = curl_init('https://sandbox-api.fedapay.com/v1/transactions');
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . FEDAPAY_SECRET_KEY,
        ];

        error_log('[FEDAPAY] Secret Key: ' . substr(FEDAPAY_SECRET_KEY, 0, 14) . '...');
        // Ne JAMAIS logger l'en-tête complet : il contient la clé secrète en clair.
        error_log('[FEDAPAY] Headers: [Content-Type: application/json, Authorization: Bearer ' . substr(FEDAPAY_SECRET_KEY, 0, 14) . '...]');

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
                // Rediriger le client vers la page de paiement FedaPay (hosted checkout)
                'redirect_url' => $transaction['payment_url'] ?? null,
                'fallback_url' => $origin . '/confirmation.php?order=' . urlencode($orderNumber),
            ]);
        } else {
            echo json_encode([
                'ok' => false,
                'error' => t('payment.erreur_reponse_fedapay'),
                'debug' => $data
            ]);
        }
    } catch (Throwable $e) {
        error_log('[PAYMENT ERROR][FEDAPAY] ' . $e->getMessage());
        echo json_encode(['ok' => false, 'error' => t('payment.erreur_generique')]);
    }
}
