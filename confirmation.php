<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stripe.php';
require_once __DIR__ . '/includes/fedapay.php';

$titre_page = 'Confirmation de commande — ' . SITE_NOM;
$orderNumber = $_GET['order'] ?? '';
$sessionId = $_GET['session_id'] ?? '';

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

$error = null;
// État du retour FedaPay : 'declined' | 'canceled' | 'pending' | 'mismatch' | null.
// null = paiement déjà confirmé (webhook) ou flux Stripe.
$fedapayRetour = null;

if (!$order) {
    $error = "Commande introuvable.";
} elseif ($order['payment_status'] === 'paid') {
    // Déjà confirmé côté serveur (ex. : webhook FedaPay/Stripe arrivé avant le
    // retour navigateur) : page de succès directement.
} elseif ($order['fedapay_transaction_id'] !== null && isset($_GET['id'])) {
    // Retour du client depuis la page de paiement FedaPay : FedaPay ajoute
    // « id » et « status » au callback_url. Le statut passé dans l'URL n'est
    // PAS fiable (doc officielle) : on revérifie le statut réel via l'API.
    $fedapayId = (string) $_GET['id'];

    // « close=true » est ajouté par FedaPay quand le client FERME la page de
    // paiement sans terminer. Ce n'est PAS une preuve qu'aucun débit n'a été
    // déclenché (un push Mobile Money peut être en cours et validé plus tard
    // sur le téléphone) : on annule donc la commande (statut explicite au lieu
    // d'un « en attente » fantôme), mais la ligne reste en base — un paiement
    // aboutissant après coup la fera automatiquement repasser en « payée ».
    $fermeture = in_array(strtolower((string) ($_GET['close'] ?? '')), ['true', '1'], true);
    $annulerCommande = function () use (&$order): void {
        if (cancel_pending_order((int) $order['id'])) {
            error_log('[FEDAPAY] Commande ' . $order['order_number'] . ' : abandon du paiement (close=true) -> annulée.');
        }
        $order['status'] = 'cancelled';
    };

    if ($fedapayId !== (string) $order['fedapay_transaction_id']) {
        $fedapayRetour = 'mismatch';
        $error = "Le paiement ne correspond pas à cette commande.";
    } else {
        $transaction = fedapay_retrieve_transaction($fedapayId);

        if (!$transaction) {
            // API injoignable : la confirmation arrivera par le webhook
            // (webhooks/fedapay.php marque la commande payée côté serveur).
            // Si le client a en plus fermé la page (close=true), on annule la
            // commande — le webhook la ressuscitera si le paiement aboutit.
            if ($fermeture) {
                $annulerCommande();
                $fedapayRetour = 'canceled';
            } else {
                $fedapayRetour = 'pending';
            }
        } else {
            switch ($transaction['status'] ?? '') {
                case 'approved':
                    mark_order_paid((int) $order['id']);
                    $order['status'] = 'paid';
                    $order['payment_status'] = 'paid';
                    break;
                case 'declined':
                    // Reflète le refus en base si le webhook n'est pas encore passé.
                    if ($order['payment_status'] === 'pending') {
                        db()->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = :id")->execute(['id' => $order['id']]);
                    }
                    $fedapayRetour = 'declined';
                    break;
                case 'canceled':
                    // FedaPay a annulé/expiré la transaction : plus aucun
                    // paiement possible, annulation définitive de la commande.
                    $annulerCommande();
                    $fedapayRetour = 'canceled';
                    break;
                default:
                    // Transaction encore « pending » : si le client a fermé la
                    // page (close=true) on considère le paiement abandonné.
                    if ($fermeture) {
                        $annulerCommande();
                        $fedapayRetour = 'canceled';
                    } else {
                        $fedapayRetour = 'pending';
                    }
            }
        }
    }
} elseif ($sessionId && $sessionId === $order['stripe_session_id']) {
    try {
        $session = stripe_retrieve_session($sessionId);
        if (($session['payment_status'] ?? '') === 'paid') {
            mark_order_paid((int) $order['id']);
            $order['status'] = 'paid';
            $order['payment_status'] = 'paid';
        } else {
            $error = "Le paiement n'a pas encore été confirmé par Stripe.";
        }
    } catch (StripeException $e) {
        $error = "Vérification du paiement impossible : " . $e->getMessage();
    }
} else {
    $error = "Impossible de vérifier ce paiement.";
}

// Paiement confirmé (via cette page ou déjà marqué par le webhook) :
// c'est le SEUL endroit où le panier est vidé. Un retour de Stripe sans
// paiement (statut encore en attente) conserve le panier intact.
if (!$error && $order['status'] === 'paid') {
    cart_clear();
    unset($_SESSION['coupon']);
    unset($_SESSION['pending_order']);
}

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; max-width:640px;">
  <?php if ($error): ?>
    <div data-zm-flash="<?= e($error) ?>" data-zm-flash-type="error" hidden></div>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand">Retour à la boutique</a>
  <?php elseif ($fedapayRetour === 'declined'): ?>
    <div class="zm-panel-card text-center" data-aos="zoom-in">
      <div class="display-3 text-danger mb-3"><i class="bi bi-x-octagon"></i></div>
      <h1 class="h4">Paiement refusé</h1>
      <p class="text-secondary">Le paiement Mobile Money de la commande <strong><?= e($order['order_number']) ?></strong> a été refusé. Aucun montant n'a été débité.</p>
      <p class="text-secondary small mb-4">Ta commande reste en attente : tu peux réessayer tout de suite.</p>
      <a href="<?= BASE_URL ?>/payment/fedapay.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-brand">Réessayer le paiement</a>
      <a href="<?= BASE_URL ?>/payment-method.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-outline-secondary btn-sm ms-2">Changer de mode</a>
    </div>
  <?php elseif ($fedapayRetour === 'canceled'): ?>
    <div class="zm-panel-card text-center" data-aos="zoom-in">
      <div class="display-3 text-warning mb-3"><i class="bi bi-slash-circle"></i></div>
      <h1 class="h4">Paiement non finalisé</h1>
      <p class="text-secondary">Tu as quitté la page de paiement avant la fin : la commande <strong><?= e($order['order_number']) ?></strong> a été annulée. Aucun montant n'a été débité.</p>
      <p class="text-secondary small mb-4">Un paiement validé après coup sur ton téléphone reconfirmerait automatiquement la commande.</p>
      <a href="<?= BASE_URL ?>/payment/fedapay.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-brand mt-2">Reprendre le paiement</a>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-outline-secondary btn-sm ms-2">Retour à la boutique</a>
    </div>
  <?php elseif ($fedapayRetour === 'pending'): ?>
    <div class="zm-panel-card text-center" data-aos="zoom-in">
      <div class="display-3 text-warning mb-3"><i class="bi bi-hourglass-split"></i></div>
      <h1 class="h4">Paiement en cours de vérification</h1>
      <p class="text-secondary">La confirmation du paiement de la commande <strong><?= e($order['order_number']) ?></strong> est en cours. Elle est validée automatiquement en quelques secondes.</p>
      <a href="<?= BASE_URL ?>/suivi.php" class="btn btn-brand mt-2">Suivre ma commande</a>
    </div>
  <?php else: ?>
    <div class="zm-panel-card text-center" data-aos="zoom-in">
      <div class="display-3 text-success mb-3"><i class="bi bi-check-circle"></i></div>
      <h1 class="h2">Merci <?= e($order['full_name']) ?> !</h1>
      <p class="text-secondary">Ta commande est confirmée.</p>
      <p class="zm-price fs-3"><?= e($order['order_number']) ?></p>
      <?php $receiptSent = array_key_exists('receipt_sent_at', $order) && $order['receipt_sent_at'] !== null; ?>
      <?php if ($receiptSent): ?>
        <p class="text-secondary">Un reçu détaillé vient de t'être envoyé par email à <strong><?= e($order['email']) ?></strong> (pense à vérifier tes spams).</p>
      <?php else: ?>
        <p class="text-secondary">Ta commande est confirmée. Son statut est consultable à tout moment depuis le <a href="<?= BASE_URL ?>/suivi.php">suivi de commande</a>.</p>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/suivi.php" class="btn btn-brand mt-3">Suivre ma commande</a>
      </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
