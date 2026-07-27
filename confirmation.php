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
                $upd = db()->prepare('UPDATE orders SET status = "paid", payment_status = "paid" WHERE id = :id');
                $upd->execute(['id' => $order['id']]);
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

<div class="container narrow">
  <?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn">Retour à la boutique</a>
  <?php else: ?>
    <div class="card" style="text-align:center;">
      <h1>Merci <?= e($order['full_name']) ?> !</h1>
      <p>Ta commande est confirmée.</p>
      <p style="font-size:1.4rem; font-weight:900; color:var(--orange);"><?= e($order['order_number']) ?></p>
      <p>Un email de confirmation a été envoyé à <?= e($order['email']) ?>.</p>
      <p style="margin-top:24px;">
        <a href="<?= BASE_URL ?>/suivi.php" class="btn">Suivre ma commande</a>
      </p>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
