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

// Vérification de la signature FedaPay
// FedaPay envoie le header « X-FEDAPAY-SIGNATURE » (format « t=<timestamp>,s=<hmac> »),
// avec hmac = HMAC-SHA256("<timestamp>.<payload>", FEDAPAY_WEBHOOK_SECRET).
$signature = $_SERVER['HTTP_X_FEDAPAY_SIGNATURE'] ?? '';

function verify_fedapay_signature(string $payload, string $header, string $secret, int $tolerance = 300): bool
{
    if (!$header || $secret === '') {
        return false;
    }
    // Format officiel FedaPay (SDK PHP) : « t=<timestamp>,s=<hmac> »
    // avec hmac = HMAC-SHA256("<timestamp>.<payload>", secret)
    $parts = [];
    foreach (explode(',', $header) as $chunk) {
        [$k, $v] = array_pad(explode('=', $chunk, 2), 2, '');
        $parts[trim($k)] = trim($v);
    }

    // Cas 1 : format officiel « t=...,s=... »
    if (isset($parts['t'], $parts['s']) && is_numeric($parts['t'])) {
        $timestamp = (int) $parts['t'];
        if (abs(time() - $timestamp) > $tolerance) {
            return false; // Timestamp hors tolérance (rejeu)
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        return hash_equals($expected, $parts['s']);
    }

    // Cas 2 (repli) : simple HMAC brut du payload (sha256 ou sha1), sans timestamp
    return hash_equals(hash_hmac('sha256', $payload, $secret), $header)
        || hash_equals(hash_hmac('sha1', $payload, $secret), $header);
}

if (!verify_fedapay_signature($payload, $signature, FEDAPAY_WEBHOOK_SECRET)) {
    error_log('[FEDAPAY WEBHOOK] Signature invalide ou absente — requête rejetée. Header reçu : ' . ($signature ?: '(aucun)'));
    http_response_code(401);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

try {
    // Structure d'un webhook FedaPay (doc officielle) :
    // {"id":..., "klass":"v1/event", "name":"transaction.approved", "entity":{...transaction...}}
    // Le type d'événement est dans « name » (racine), pas « event.type ».
    $event_type = $data['name'] ?? $data['event']['type'] ?? null; // compat ancien format
    $transaction = $data['entity'] ?? $data['event']['entity'] ?? null;

    // Tracer chaque événement reçu pour le debug (visible dans docker logs).
    // Les champs « mode », « last_error_code », « last_error_message »,
    // « declined_at » et « payment_method_id » sont les seuls indices que
    // FedaPay fournit pour comprendre un refus (souvent tous vides en sandbox).
    error_log('[FEDAPAY WEBHOOK] Événement reçu : ' . json_encode([
        'type' => $event_type ?? '(inconnu)',
        'entity' => is_array($transaction) ? [
            'id' => $transaction['id'] ?? null,
            'status' => $transaction['status'] ?? null,
            'reference' => $transaction['reference'] ?? null,
            'mode' => $transaction['mode'] ?? null,
            'last_error_code' => $transaction['last_error_code'] ?? null,
            'last_error_message' => $transaction['last_error_message'] ?? null,
            'declined_at' => $transaction['declined_at'] ?? null,
            'payment_method_id' => $transaction['payment_method_id'] ?? null,
            'order_number' => $transaction['custom_metadata']['order_number'] ?? null,
        ] : null,
    ]));

    if ($event_type && $transaction) {
        switch ($event_type) {
            case 'transaction.approved':
            case 'transaction.completed':
                handle_transaction_approved($transaction);
                break;
            case 'transaction.declined':
                handle_transaction_declined($transaction);
                break;
            case 'transaction.canceled':
            case 'transaction.created':
            case 'transaction.updated':
            case 'transaction.transferred':
                // Journalisés via le log d'événement ci-dessus ; rien à faire.
                break;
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
    // ⚠️ « reference » de FedaPay est SA propre référence (trx_...), pas notre
    // numéro de commande. Notre n° est dans custom_metadata.order_number.
    $orderNumber = $transaction['custom_metadata']['order_number'] ?? null;

    if (!$transactionId) {
        error_log('[FEDAPAY WEBHOOK] Missing transaction ID');
        return;
    }

    // 1) Retrouver la commande par l'ID de transaction FedaPay (stocké à la
    //    création du paiement dans process_payment.php) — source la plus fiable.
    $order = null;
    $stmt = db()->prepare('SELECT id FROM orders WHERE fedapay_transaction_id = :tid LIMIT 1');
    $stmt->execute(['tid' => $transactionId]);
    $order = $stmt->fetch();

    // 2) Repli : numéro de commande transmis dans custom_metadata.
    if (!$order && $orderNumber) {
        $stmt = db()->prepare('SELECT id FROM orders WHERE order_number = :ref LIMIT 1');
        $stmt->execute(['ref' => $orderNumber]);
        $order = $stmt->fetch();
    }

    if ($order) {
        mark_order_paid((int) $order['id']);
        error_log('[FEDAPAY WEBHOOK] Order ' . ($orderNumber ?: '(?)') . ' marked as paid (transaction ' . $transactionId . ')');
    } else {
        error_log('[FEDAPAY WEBHOOK] Aucune commande pour transaction ' . $transactionId . ' / order_number ' . ($orderNumber ?: '(absent)'));
    }
}

function handle_transaction_completed($transaction)
{
    // Même chose que approved
    handle_transaction_approved($transaction);
}

function handle_transaction_declined($transaction)
{
    $transactionId = $transaction['id'] ?? null;
    // ⚠️ « reference » de FedaPay est SA propre référence (trx_...), pas notre
    // numéro de commande. Notre n° est dans custom_metadata.order_number.
    $reference = $transaction['reference'] ?? null;
    $orderNumber = $transaction['custom_metadata']['order_number'] ?? null;

    // Le refus arrive de la page de paiement FedaPay (simulation « momo_test »
    // en sandbox). FedaPay ne fournit presque jamais de code d'erreur.
    error_log('[FEDAPAY WEBHOOK] Transaction refusée : reference=' . ($reference ?? '(?)')
        . ' mode=' . ($transaction['mode'] ?? '(?)')
        . ' last_error_code=' . var_export($transaction['last_error_code'] ?? null, true)
        . ' last_error_message=' . var_export($transaction['last_error_message'] ?? null, true)
        . ' payment_method_id=' . ($transaction['payment_method_id'] ?? '(?)')
        . ' declined_at=' . ($transaction['declined_at'] ?? '(?)'));

    if (!$transactionId) {
        error_log('[FEDAPAY WEBHOOK] Missing transaction ID');
        return;
    }

    // 1) Retrouver la commande par l'ID de transaction FedaPay (stocké à la
    //    création du paiement) — source la plus fiable.
    $stmt = db()->prepare('SELECT id, payment_status FROM orders WHERE fedapay_transaction_id = :tid LIMIT 1');
    $stmt->execute(['tid' => $transactionId]);
    $order = $stmt->fetch();

    // 2) Repli : numéro de commande transmis dans custom_metadata.
    if (!$order && $orderNumber) {
        $stmt = db()->prepare('SELECT id, payment_status FROM orders WHERE order_number = :ref LIMIT 1');
        $stmt->execute(['ref' => $orderNumber]);
        $order = $stmt->fetch();
    }

    if (!$order) {
        error_log('[FEDAPAY WEBHOOK] Aucune commande pour transaction ' . $transactionId . ' / order_number ' . ($orderNumber ?: '(absent)'));
        return;
    }

    // Reflète le refus dans la base (payment_status « failed »), SANS toucher à
    // order.status qui reste « pending_payment » : le client peut réessayer.
    // Une nouvelle tentative réussie repassera la commande en « paid ».
    // Ne JAMAIS écraser un paiement déjà encaissé ('paid') ni un remboursement
    // ('refunded'). Une commande annulée (abandon du client) garde ici son
    // payment_status, qu'un refus tardif peut basculer en 'failed' sans impact :
    // son statut de commande reste 'cancelled', et un paiement réellement abouti
    // la repasserait de toute façon en 'paid' via le webhook « approved ».
    if (!in_array($order['payment_status'] ?? '', ['paid', 'refunded'], true)) {
        db()->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = :id")->execute(['id' => $order['id']]);
        error_log('[FEDAPAY WEBHOOK] Commande ' . ($orderNumber ?: $order['id']) . ' : payment_status = failed (paiement refusé, réessayable).');
    }
}
