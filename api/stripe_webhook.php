<?php
/**
 * Webhook Stripe : confirmation asynchrone du paiement (fiable même si le client
 * ferme l'onglet avant de revenir sur confirmation.php).
 * À configurer dans le dashboard Stripe sur : https://tondomaine/api/stripe_webhook.php
 */
require_once __DIR__ . '/../includes/functions.php';

$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

function verify_stripe_signature(string $payload, string $sigHeader, string $secret, int $tolerance = 300): bool
{
    if (!$sigHeader || str_contains($secret, 'REMPLACE_MOI')) {
        return false;
    }
    $parts = [];
    foreach (explode(',', $sigHeader) as $chunk) {
        [$k, $v] = array_pad(explode('=', $chunk, 2), 2, '');
        $parts[$k][] = $v;
    }
    $timestamp = $parts['t'][0] ?? null;
    $signatures = $parts['v1'] ?? [];
    if (!$timestamp || empty($signatures)) {
        return false;
    }
    if (abs(time() - (int) $timestamp) > $tolerance) {
        return false;
    }
    $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    foreach ($signatures as $sig) {
        if (hash_equals($expected, $sig)) {
            return true;
        }
    }
    return false;
}

if (!verify_stripe_signature($payload, $sigHeader, STRIPE_WEBHOOK_SECRET)) {
    http_response_code(400);
    echo 'Signature invalide';
    exit;
}

$event = json_decode($payload, true);
if (!$event) {
    http_response_code(400);
    exit;
}

if ($event['type'] === 'checkout.session.completed') {
    $session = $event['data']['object'];
    $stmt = db()->prepare('SELECT id FROM orders WHERE stripe_session_id = :sid');
    $stmt->execute(['sid' => $session['id']]);
    if ($order = $stmt->fetch()) {
        mark_order_paid((int) $order['id']);
    }
}

http_response_code(200);
echo 'ok';
