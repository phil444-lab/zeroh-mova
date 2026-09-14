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
        <label class="form-label">Opérateur Mobile Money</label>
        <select name="operator" id="operator" class="form-select" required>
          <option value="">-- Sélectionne un opérateur --</option>
          <option value="mtn">MTN Mobile Money</option>
          <option value="moov">Moov Money</option>
          <option value="orange">Orange Money</option>
          <option value="vodafone">Vodafone Cash</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">Numéro de téléphone</label>
        <input type="tel" name="phone" id="phone" class="form-control" placeholder="Exemple: 237654321098" required>
        <small class="text-secondary">Au format international (code pays + numéro)</small>
      </div>

      <div id="error-message" class="alert alert-danger" role="alert" style="display:none;"></div>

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
  const errorDiv = document.getElementById('error-message');

  submitBtn.disabled = true;
  spinner.style.display = 'inline-block';
  buttonText.style.display = 'none';
  errorDiv.style.display = 'none';

  const operator = document.getElementById('operator').value;
  const phone = document.getElementById('phone').value;

  const response = await fetch('<?= BASE_URL ?>/api/process_payment.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      payment_method: 'fedapay',
      order: '<?= htmlspecialchars($orderNumber, ENT_QUOTES) ?>',
      operator: operator,
      phone: phone,
      csrf_token: document.querySelector('input[name="csrf_token"]').value || ''
    })
  });

  const result = await response.json();

  if (result.ok) {
    if (result.redirect_url) {
      // Rediriger vers FedaPay
      window.location.href = result.redirect_url;
    } else {
      window.location.href = '<?= BASE_URL ?>/confirmation.php';
    }
  } else {
    errorDiv.textContent = result.error || 'Erreur de paiement';
    errorDiv.style.display = 'block';
    submitBtn.disabled = false;
    spinner.style.display = 'none';
    buttonText.style.display = 'inline';
  }
});
</script>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
