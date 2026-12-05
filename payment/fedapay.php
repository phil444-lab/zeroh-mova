<?php
require_once __DIR__ . '/../includes/functions.php';

// Initialiser le token CSRF en session
csrf_token();

$orderNumber = trim($_GET['order'] ?? '');
if (!$orderNumber) {
    redirect(BASE_URL . '/panier.php');
}

$stmt = db()->prepare('SELECT id, customer_id, email, full_name, phone, address, city, postal_code, country, subtotal, shipping_fee, discount_amount, total FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order_data = $stmt->fetch();

if (!$order_data) {
    redirect(BASE_URL . '/panier.php');
}

$titre_page = 'Paiement FedaPay — ' . SITE_NOM;

// Mode sandbox : la méthode « Momo Test » de FedaPay n'approuve que le numéro
// de test dédié +229 0166000001 (0166000001 au format local). Tout autre
// numéro est systématiquement décliné (status « declined » sans code d'erreur).
// On pré-remplit donc le champ avec ce numéro en sandbox ; en production, on
// part du téléphone saisi à la commande.
$isSandbox = defined('FEDAPAY_SECRET_KEY') && strpos(FEDAPAY_SECRET_KEY, 'sk_sandbox_') === 0;
$defaultPhone = $isSandbox ? '0166000001' : (string) ($order_data['phone'] ?? '');

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:80px; padding-bottom:80px;">
  <div style="max-width:600px; margin:0 auto;">
    <h1 class="h3 text-center mb-4">Paiement par Mobile Money</h1>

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

    <!-- Formulaire FedaPay -->
    <form id="fedapay-form">
      <?= csrf_field() ?>

      <div class="mb-3">
        <label class="form-label">Numéro de téléphone Mobile Money</label>
        <input type="tel" name="phone" id="phone" class="form-control"
               value="<?= htmlspecialchars($defaultPhone, ENT_QUOTES) ?>"
               placeholder="<?= $isSandbox ? t('placeholder.telephone_fedapay_sandbox') : t('placeholder.telephone_fedapay') ?>" required>
        <small class="text-secondary d-block mt-1">Format local (ex : 0166000001) ou international (+229 0166000001).</small>
      </div>

      

      <button type="submit" id="submit-btn" class="btn btn-brand w-100 btn-lg">
        <span id="button-text">Payer <?= DEVISE ?> <?= number_format($order_data['total'], 2, ',', ' ') ?></span>
        <span id="spinner" class="spinner-border spinner-border-sm ms-2" role="status" style="display:none;">
          <span class="visually-hidden">Chargement...</span>
        </span>
      </button>
    </form>

    <div class="mt-4 text-center">
      <a href="<?= BASE_URL ?>/payment-method.php" class="btn btn-outline-secondary btn-sm">
        Changer de mode
      </a>
    </div>

    <p class="small text-secondary text-center mt-4">
      <i class="bi bi-shield-lock"></i> Paiement sécurisé par FedaPay. Confirmation instantanée.
    </p>
  </div>
</div>

<script>
document.getElementById('fedapay-form').addEventListener('submit', async (e) => {
  e.preventDefault();

  const submitBtn = document.getElementById('submit-btn');
  const buttonText = document.getElementById('button-text');
  const spinner = document.getElementById('spinner');

  submitBtn.disabled = true;
  spinner.style.display = 'inline-block';
  buttonText.style.display = 'none';

  const phone = document.getElementById('phone').value;

  const response = await fetch('<?= BASE_URL ?>/api/process_payment.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      payment_method: 'fedapay',
      order: '<?= htmlspecialchars($orderNumber, ENT_QUOTES) ?>',
      phone: phone,
      csrf_token: document.querySelector('input[name="csrf_token"]').value || ''
    })
  });

  const result = await response.json();

  if (result.ok) {
    // 1) Page de paiement FedaPay (hosted checkout) ; 2) sinon confirmation
    window.location.href = result.redirect_url || result.fallback_url || '<?= BASE_URL ?>/confirmation.php';
  } else {
    // Erreur affichée en toast (showToast, main.js) plutôt qu'un bloc
    // d'alerte statique dans la page.
    if (typeof showToast === 'function') showToast(result.error || <?= json_encode(t('payment.toast_erreur_paiement')) ?>, 'error');
    submitBtn.disabled = false;
    spinner.style.display = 'none';
    buttonText.style.display = 'inline';
  }
});
</script>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
