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
    respond(['ok' => false, 'error' => t('account.erreur_requete')], 403);
}

$orderNumber = trim($_POST['order_number'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($orderNumber === '') {
    respond(['ok' => false, 'error' => t('account.erreur_numero_manquant')], 422);
}

// Même règle d'accès que suivi.php et account/dashboard.php, via la fonction
// partagée : c'est important, sinon l'API validerait des commandes que les
// pages refusent (ou l'inverse). zm_load_order_for_tracking couvre les trois
// modes : client connecté, commande de la session, email correspondant.
$loaded = zm_load_order_for_tracking($orderNumber, $email, $error);

if (!$loaded) {
    respond(['ok' => false, 'error' => $error], 404);
}

respond(['ok' => true, 'html' => zm_render_tracking_card($loaded['order'], $loaded['items'])]);
