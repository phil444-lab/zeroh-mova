<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$payload = file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if (!$payload || !$sig_header) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing payload or signature']);
    exit;
}

try {
    $event = stripe_verify_webhook_signature($payload, $sig_header);
} catch (Throwable $e) {
    error_log('[STRIPE WEBHOOK] Signature verification failed: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['error' => 'Signature verification failed']);
    exit;
}

try {
    if ($event['type'] === 'checkout.session.completed') {
        $session = $event['data']['object'];
        handle_checkout_completed($session);
    } elseif ($event['type'] === 'payment_intent.succeeded') {
        $intent = $event['data']['object'];
        handle_payment_intent_succeeded($intent);
    }

    http_response_code(200);
    echo json_encode(['received' => true]);
} catch (Throwable $e) {
    error_log('[STRIPE WEBHOOK] Handler error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function handle_checkout_completed($session)
{
    $sessionId = $session['id'] ?? null;
    $clientRefId = $session['client_reference_id'] ?? null;

    if (!$sessionId) {
        throw new Exception('No session ID in webhook');
    }

    // Chercher la commande par session_id
    $stmt = db()->prepare('SELECT id, order_number FROM orders WHERE stripe_session_id = :sid LIMIT 1');
    $stmt->execute(['sid' => $sessionId]);
    $order = $stmt->fetch();

    if ($order) {
        // Paiement confirmé par Stripe
        mark_order_paid((int) $order['id']);
        error_log('[STRIPE WEBHOOK] Order ' . $order['order_number'] . ' marked as paid');
    }
}

function handle_payment_intent_succeeded($intent)
{
    $intentId = $intent['id'] ?? null;
    if (!$intentId) {
        return;
    }

    // Optionnel : on pourrait aussi chercher par intent_id si on le sauvegarde en base
    // Pour l'instant, on fait confiance au checkout.session.completed
}
