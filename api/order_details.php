<?php
// Détails d'une commande pour le suivi AJAX (espace client : bouton « Suivre »
// et recherche manuelle). Renvoie le HTML de la carte déjà rendu côté serveur.
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    respond(['ok' => false, 'error' => 'Requête invalide.'], 403);
}

$orderNumber = trim($_POST['order_number'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($orderNumber === '') {
    respond(['ok' => false, 'error' => 'Numéro de commande manquant.'], 422);
}

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

// Accès autorisé si : la commande appartient au client connecté (pas besoin
// d'email), OU l'email fourni correspond exactement à celui de la commande
// (cas des commandes invités).
$allowed = false;
if ($order) {
    if (is_customer_logged_in() && (int) $order['customer_id'] === (int) $_SESSION['customer_id']) {
        $allowed = true;
    } elseif ($email !== '' && hash_equals(strtolower($order['email']), strtolower($email))) {
        $allowed = true;
    }
}

if (!$order || !$allowed) {
    $error = ($email === '')
        ? "Renseigne l'email utilisé lors de la commande pour consulter une commande passée sans compte."
        : 'Aucune commande trouvée avec ce numéro et cet email.';
    respond(['ok' => false, 'error' => $error], 404);
}

$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute(['id' => $order['id']]);
$items = $itemsStmt->fetchAll();

respond(['ok' => true, 'html' => zm_render_tracking_card($order, $items)]);
