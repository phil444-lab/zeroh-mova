<?php
/**
 * ZEROH MOVA — Validation définitive de la commande.
 *
 * Appelé depuis le récapitulatif (commande-recap.php) quand le client clique
 * « Valider ma commande ». Effets :
 *   1. la commande passe de 'pending_payment' (commande fantôme, en attente
 *      de validation) à 'pending_confirmation' (vraie commande validée, en
 *      attente de paiement) ;
 *   2. le message de commande est composé et enregistré (orders.instagram_message) ;
 *   3. le panier et le coupon sont vidés, la commande devient suivie ;
 *   4. une notification part vers l'admin (email) — filet de sécurité, car
 *      le DM Instagram n'est pas automatisable sans l'API Meta officielle ;
 *   5. redirection vers commande-validee.php, qui affiche la confirmation et
 *      le message à envoyer sur la messagerie Instagram du site.
 *
 * Idempotent : un double clic ne crée pas de doublon (la garde WHERE exige
 * le statut 'pending_payment').
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/paiement.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/panier.php');
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    $_SESSION['recap_error'] = 'Session expirée, recommence ta commande.';
    redirect(BASE_URL . '/panier.php');
}

$orderNumber = trim($_POST['order'] ?? '');
if ($orderNumber === '') {
    redirect(BASE_URL . '/panier.php');
}

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['recap_error'] = 'Commande introuvable.';
    redirect(BASE_URL . '/panier.php');
}

// Autorisation : la commande doit être celle de la session courante, ou
// appartenir au client connecté. Sans ce garde, n'importe qui pourrait
// valider la commande d'autrui en devinant son numéro.
$customer = current_customer();
$ownsOrder = ($_SESSION['recap_order'] ?? null) === $orderNumber
    || ($customer && (int) $order['customer_id'] === (int) $customer['id']);

if (!$ownsOrder) {
    $_SESSION['recap_error'] = 'Impossible de valider cette commande.';
    redirect(BASE_URL . '/panier.php');
}

$itemsStmt = db()->prepare('SELECT product_name, size, quantity, unit_price, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
$itemsStmt->execute(['id' => $order['id']]);
$items = $itemsStmt->fetchAll();

// Le message est construit AVANT le changement de statut : il doit refléter
// l'état de la commande telle que le client l'a validée.
$message = zm_build_instagram_message($order, $items);

// Passage à « en attente de paiement ». La garde WHERE rend l'opération
// idempotente et protège une commande déjà avancée par l'admin entre-temps.
$update = db()->prepare(
    "UPDATE orders
        SET status = 'pending_confirmation', instagram_message = :msg
      WHERE id = :id AND status = 'pending_payment'"
);
$update->execute(['msg' => $message, 'id' => $order['id']]);

if ($update->rowCount() === 0) {
    // Déjà validée (double clic) ou statut changé entre-temps : on ne crée
    // rien, on renvoie simplement vers la confirmation.
    redirect(BASE_URL . '/commande-validee.php?order=' . urlencode($orderNumber));
}

// La commande n'est plus « en attente de paiement » : on vide le panier une
// seule fois et on ouvre la page de suivi dans l'espace client.
cart_clear();
unset($_SESSION['coupon'], $_SESSION['payment_method'], $_SESSION['pending_order'], $_SESSION['recap_order']);

// Autorise commande-validee.php à afficher la confirmation : le numéro sert
// de preuve (session) que c'est bien CETTE commande-ci qui vient d'être
// validée. Sans ça, un visiteur non connecté serait renvoyé au panier.
$_SESSION['last_confirmed_order'] = $orderNumber;

// Notification à l'admin (jamais bloquante : la commande est déjà validée).
// + confirmation au CLIENT (jamais bloquante non plus) : sans elle, seul
// l'admin recevait un email et le client n'avait aucune preuve par email.
zm_notify_admin_new_order((int) $order['id']);
zm_notify_customer_new_order((int) $order['id']);

redirect(BASE_URL . '/commande-validee.php?order=' . urlencode($orderNumber));
