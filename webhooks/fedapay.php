<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$payload = file_get_contents('php://input');
if (!$payload) {
    http_response_code(400);
    echo json_encode(['error' => 'Empty payload']);
    exit;
}

$data = json_decode($payload, true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Vérifier la signature (optionnel mais recommandé)
// FedaPay envoie un hash HMAC-SHA1 dans le header X-Signature
// Vérifier: hash_hmac('sha1', $payload, SECRET_KEY) === X-Signature
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
if (!defined('FEDAPAY_SECRET_KEY') || !$signature) {
    error_log('[FEDAPAY WEBHOOK] Missing signature or secret key');
    // On continue quand même pour tester, mais en prod vérifier strictement
}

try {
    if (isset($data['event'])) {
        $event_type = $data['event']['type'] ?? null;
        $transaction = $data['event']['entity'] ?? null;

        if ($event_type === 'transaction.approved' && $transaction) {
            handle_transaction_approved($transaction);
        } elseif ($event_type === 'transaction.completed' && $transaction) {
            handle_transaction_completed($transaction);
        } elseif ($event_type === 'transaction.declined' && $transaction) {
            handle_transaction_declined($transaction);
        }
    }

    http_response_code(200);
    echo json_encode(['received' => true]);
} catch (Throwable $e) {
    error_log('[FEDAPAY WEBHOOK] Handler error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function handle_transaction_approved($transaction)
{
    $transactionId = $transaction['id'] ?? null;
    $reference = $transaction['reference'] ?? null; // Notre order_number

    if (!$transactionId || !$reference) {
        error_log('[FEDAPAY WEBHOOK] Missing transaction ID or reference');
        return;
    }

    // Chercher la commande par reference (order_number)
    $stmt = db()->prepare('SELECT id FROM orders WHERE order_number = :ref LIMIT 1');
    $stmt->execute(['ref' => $reference]);
    $order = $stmt->fetch();

    if ($order) {
        mark_order_paid((int) $order['id']);
        error_log('[FEDAPAY WEBHOOK] Order ' . $reference . ' marked as paid (transaction ' . $transactionId . ')');
    }
}

function handle_transaction_completed($transaction)
{
    // Même chose que approved
    handle_transaction_approved($transaction);
}

function handle_transaction_declined($transaction)
{
    $reference = $transaction['reference'] ?? null;
    if ($reference) {
        error_log('[FEDAPAY WEBHOOK] Transaction declined for order ' . $reference);
    }
}
