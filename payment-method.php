<?php
require_once __DIR__ . '/includes/functions.php';

// Récupérer le numéro de commande
$orderNumber = trim($_GET['order'] ?? '');
if (!$orderNumber) {
    redirect(BASE_URL . '/panier.php');
}

// Récupérer la commande en base
$stmt = db()->prepare('SELECT id, customer_id, email, full_name, phone, total FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    redirect(BASE_URL . '/panier.php');
}

$titre_page = 'Choisir un mode de paiement — ' . SITE_NOM;
$customer = current_customer();

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:80px; padding-bottom:80px;">
  <div style="max-width:700px; margin:0 auto;">
    <h1 class="h2 text-center mb-2" data-aos="fade-up">Choisir ton mode de paiement</h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up" data-aos-delay="100">
      Sélectionne la méthode qui te convient le mieux
    </p>

    <div class="row g-4">
      <!-- Stripe - Carte de crédit -->
      <div class="col-md-6">
        <a href="<?= BASE_URL ?>/payment/stripe.php?order=<?= urlencode($orderNumber) ?>" class="text-decoration-none">
          <div class="card h-100 payment-card" style="border: 2px solid transparent; cursor: pointer; transition: all 0.3s;">
            <div class="card-body text-center p-5">
              <div class="mb-4">
                <i class="bi bi-credit-card" style="font-size: 3rem; color: #635BFF;"></i>
              </div>
              <h5 class="card-title mb-2">Carte de crédit</h5>
              <p class="text-secondary small mb-3">Visa, Mastercard, American Express</p>
              <div class="badge bg-primary">Paiement sécurisé</div>
            </div>
          </div>
        </a>
      </div>

      <!-- FedaPay - Mobile Money -->
      <div class="col-md-6">
        <a href="<?= BASE_URL ?>/payment/fedapay.php?order=<?= urlencode($orderNumber) ?>" class="text-decoration-none">
          <div class="card h-100 payment-card" style="border: 2px solid transparent; cursor: pointer; transition: all 0.3s;">
            <div class="card-body text-center p-5">
              <div class="mb-4">
                <i class="bi bi-phone" style="font-size: 3rem; color: #FF6B6B;"></i>
              </div>
              <h5 class="card-title mb-2">Mobile Money</h5>
              <p class="text-secondary small mb-3">MTN, Moov, Orange Money, Vodafone</p>
              <div class="badge bg-danger">Paiement instantané</div>
            </div>
          </div>
        </a>
      </div>
    </div>

    <div class="mt-5 p-4" style="background: rgba(100,150,200,0.1); border-radius: 8px;">
      <p class="small text-secondary mb-0">
        <i class="bi bi-shield-lock"></i> Tous les paiements sont sécurisés et chiffrés. Aucune donnée de carte n'est stockée sur nos serveurs.
      </p>
    </div>

    <div class="mt-4 text-center">
      <a href="<?= BASE_URL ?>/panier.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Retour au panier
      </a>
    </div>
  </div>
</div>

<style>
.payment-card:hover {
  border-color: var(--zm-orange) !important;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  transform: translateY(-2px);
}

.payment-card {
  border-radius: 12px;
  transition: all 0.3s ease;
}
</style>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
