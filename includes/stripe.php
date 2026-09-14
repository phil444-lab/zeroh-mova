<?php
/**
 * Client Stripe minimal (appels REST directs via cURL, sans SDK).
 * Doc : https://stripe.com/docs/api/checkout/sessions
 */
require_once __DIR__ . '/config.php';

class StripeException extends Exception {}

function stripe_is_configured(): bool
{
    return STRIPE_SECRET_KEY !== '' && !str_contains(STRIPE_SECRET_KEY, 'REMPLACE_MOI');
}

function stripe_request(string $method, string $path, array $params = []): array
{
    if (!stripe_is_configured()) {
        throw new StripeException("Clés Stripe non configurées : renseigne STRIPE_SECRET_KEY dans includes/config.php");
    }

    $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
    $ch = curl_init();

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . STRIPE_SECRET_KEY,
        ],
    ];

    if ($method === 'GET') {
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
    } else {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($params);
    }

    $options[CURLOPT_URL] = $url;
    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new StripeException('Erreur réseau Stripe : ' . $error);
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($response, true) ?? [];

    if ($status >= 400) {
        $message = $data['error']['message'] ?? 'Erreur Stripe inconnue';
        throw new StripeException($message);
    }

    return $data;
}

/**
 * Crée un coupon Stripe à usage unique pour appliquer une remise fixe (en euros) à une session.
 */
function stripe_create_one_time_coupon(float $amountOffEuros): array
{
    return stripe_request('POST', 'coupons', [
        'amount_off' => (int) round($amountOffEuros * 100),
        'currency' => 'eur',
        'duration' => 'once',
        'name' => 'Réduction ZEROH MOVA',
    ]);
}

/**
 * Crée une session Stripe Checkout et renvoie le tableau décodé (contient 'id' et 'url').
 *
 * @param array $lines Chaque ligne : ['name' => string, 'unit_price' => float (euros), 'quantity' => int]
 */
function stripe_create_checkout_session(array $lines, string $successUrl, string $cancelUrl, string $customerEmail, float $discountEuros = 0.0): array
{
    $params = [
        'mode' => 'payment',
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
        'customer_email' => $customerEmail,
    ];

    foreach (array_values($lines) as $i => $line) {
        $params['line_items'][$i]['quantity'] = $line['quantity'];
        $params['line_items'][$i]['price_data']['currency'] = 'eur';
        $params['line_items'][$i]['price_data']['unit_amount'] = (int) round($line['unit_price'] * 100);
        $params['line_items'][$i]['price_data']['product_data']['name'] = $line['name'];
    }

    if ($discountEuros > 0) {
        $coupon = stripe_create_one_time_coupon($discountEuros);
        $params['discounts'][0]['coupon'] = $coupon['id'];
    }
    // Sans remise : on n'envoie PAS allow_promotion_codes. L'API Stripe refuse les
    // booléens PHP (http_build_query() transforme false en "0" => erreur
    // "Invalid boolean: 0"). Le paramètre vaut false par défaut côté Stripe,
    // ce qui est le comportement voulu : les codes promo sont gérés par le site.

    return stripe_request('POST', 'checkout/sessions', $params);
}

function stripe_retrieve_session(string $sessionId): array
{
    return stripe_request('GET', 'checkout/sessions/' . urlencode($sessionId));
}

function stripe_verify_webhook_signature(string $payload, string $sig_header): array
{
    if (!defined('STRIPE_WEBHOOK_SECRET') || STRIPE_WEBHOOK_SECRET === '' || str_contains(STRIPE_WEBHOOK_SECRET, 'REMPLACE_MOI')) {
        throw new StripeException('STRIPE_WEBHOOK_SECRET non configuré');
    }

    if (empty($sig_header)) {
        throw new StripeException('En-tête de signature manquant');
    }

    // Format: t=timestamp,v1=signature
    $parts = [];
    foreach (explode(',', $sig_header) as $part) {
        [$key, $value] = explode('=', $part, 2) + [1 => null];
        $parts[$key] = $value;
    }

    $timestamp = $parts['t'] ?? null;
    $signature = $parts['v1'] ?? null;

    if (!$timestamp || !$signature) {
        throw new StripeException('Format de signature invalide');
    }

    // Vérifier que le timestamp n'est pas trop ancien (5 minutes)
    if (time() - (int) $timestamp > 300) {
        throw new StripeException('Signature expirée (plus de 5 minutes)');
    }

    // Vérifier la signature HMAC
    $signed_content = $timestamp . '.' . $payload;
    $expected_sig = hash_hmac('sha256', $signed_content, STRIPE_WEBHOOK_SECRET);

    if ($expected_sig !== $signature) {
        throw new StripeException('Signature invalide');
    }

    $event = json_decode($payload, true);
    if (!$event) {
        throw new StripeException('Payload JSON invalide');
    }

    return $event;
}
