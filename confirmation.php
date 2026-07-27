<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stripe.php';

$titre_page = 'Confirmation de commande — ' . SITE_NOM;
$orderNumber = $_GET['order'] ?? '';
$sessionId = $_GET['session_id'] ?? '';

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

$error = null;

if (!$order) {
    $error = "Commande introuvable.";
} elseif ($order['payment_status'] !== 'paid') {
    if (!$sessionId || $sessionId !== $order['stripe_session_id']) {
        $error = "Impossible de vérifier ce paiement.";
    } else {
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
    }
}

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; max-width:640px;">
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand">Retour à la boutique</a>
  <?php else: ?>
    <div class="zm-panel-card text-center" data-aos="zoom-in">
      <div class="display-3 text-success mb-3"><i class="bi bi-check-circle"></i></div>
      <h1 class="h2">Merci <?= e($order['full_name']) ?> !</h1>
      <p class="text-secondary">Ta commande est confirmée.</p>
      <p class="zm-price fs-3"><?= e($order['order_number']) ?></p>
      <p class="text-secondary">Un email de confirmation a été envoyé à <?= e($order['email']) ?>.</p>
      <a href="<?= BASE_URL ?>/suivi.php" class="btn btn-brand mt-3">Suivre ma commande</a>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
