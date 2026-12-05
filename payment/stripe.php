<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stripe.php';

// Initialiser le token CSRF en session
csrf_token();

$orderNumber = trim($_GET['order'] ?? '');
if (!$orderNumber) {
    die('<h1 style="color:red;">❌ Paramètre order manquant</h1><p>URL attendue: ?order=ABC123</p>');
}

$stmt = db()->prepare('SELECT id, customer_id, email, full_name, phone, address, city, postal_code, country, subtotal, shipping_fee, discount_amount, total FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order_data = $stmt->fetch();

if (!$order_data) {
    die('<h1 style="color:red;">❌ Commande non trouvée</h1><p>Order: ' . htmlspecialchars($orderNumber) . '</p>');
}

$titre_page = 'Paiement Stripe — ' . SITE_NOM;

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:80px; padding-bottom:80px;">
  <div style="max-width:600px; margin:0 auto;">
    <h1 class="h3 text-center mb-4">Redirection vers Stripe...</h1>

    <!-- Résumé commande -->
    <div class="card mb-4" style="background:rgba(100,150,200,0.05); border:none;">
      <div class="card-body">
        <div class="d-flex justify-content-between mb-2">
          <span>Sous-total</span>
          <span><?= DEVISE ?> <?= number_format($order_data['subtotal'], 2, ',', ' ') ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span>Livraison</span>
          <span><?= DEVISE ?> <?= number_format((float) $order_data['shipping_fee'], 2, ',', ' ') ?></span>
        </div>
        <?php if ((float) $order_data['discount_amount'] > 0): ?>
          <div class="d-flex justify-content-between mb-2 text-success">
            <span>Réduction</span>
            <span>- <?= DEVISE ?> <?= number_format((float) $order_data['discount_amount'], 2, ',', ' ') ?></span>
          </div>
        <?php endif; ?>
        <hr>
        <div class="d-flex justify-content-between fw-bold h5">
          <span>Total</span>
          <span><?= DEVISE ?> <?= number_format($order_data['total'], 2, ',', ' ') ?></span>
        </div>
      </div>
    </div>

    <div class="text-center mb-4">
      <div class="spinner-border mb-3" role="status">
        <span class="visually-hidden">Chargement...</span>
      </div>
      <p class="text-secondary">Tu vas être redirigé vers Stripe pour compléter ton paiement...</p>
    </div>

    <div class="mt-4 text-center">
      <a href="<?= BASE_URL ?>/payment-method.php?order=<?= urlencode($orderNumber) ?>" class="btn btn-outline-secondary btn-sm">
        Revenir au choix de paiement
      </a>
    </div>

    <p class="small text-secondary text-center mt-4">
      <i class="bi bi-shield-lock"></i> Paiement sécurisé par Stripe.
    </p>
  </div>
</div>

<?= csrf_field() ?>

<script>
// Créer directement la session Stripe et rediriger
fetch('<?= BASE_URL ?>/api/process_payment.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
  body: new URLSearchParams({
    payment_method: 'stripe',
    order: '<?= htmlspecialchars($orderNumber, ENT_QUOTES) ?>',
    csrf_token: document.querySelector('input[name="csrf_token"]')?.value || ''
  })
})
.then(r => r.json())
.then(data => {
  if (data.ok && data.session_url) {
    window.location.href = data.session_url;
  } else {
    // Toast au lieu d'un alert() natif ; redirection différée sinon le
    // toast disparaît instantanément à la navigation.
    if (typeof showToast === 'function') showToast(<?= json_encode(t('payment.toast_prefix_erreur')) ?> + ' ' + (data.error || <?= json_encode(t('payment.toast_session_impossible')) ?>), 'error');
    setTimeout(function () {
      window.location.href = '<?= BASE_URL ?>/payment-method.php?order=<?= urlencode($orderNumber) ?>';
    }, 1800);
  }
})
.catch(err => {
  if (typeof showToast === 'function') showToast(<?= json_encode(t('payment.toast_prefix_erreur')) ?> + ' ' + err.message, 'error');
  setTimeout(function () {
    window.location.href = '<?= BASE_URL ?>/payment-method.php?order=<?= urlencode($orderNumber) ?>';
  }, 1800);
});
</script>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
