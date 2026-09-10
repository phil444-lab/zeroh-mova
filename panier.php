<?php
require_once __DIR__ . '/includes/functions.php';

// Retour de paiement (Stripe) : on récupère la commande mémorisée à la
// création de la session pour déterminer quoi faire du panier.
//  - payée → on vide panier + coupon (une seule fois).
//  - annulée / abandonnée → on SUPPRIME la commande fantôme en base
//    (jamais payée ; ses order_items partent en CASCADE). Elle ne doit pas
//    rester en « En attente de paiement » dans l'admin.
//  - webhook Stripe en retard → interrogé ici pour trancher.
$pendingOrder = $_SESSION['pending_order'] ?? null;
if ($pendingOrder !== null) {
    $poStmt = db()->prepare('SELECT id, payment_status, status, stripe_session_id FROM orders WHERE order_number = :n');
    $poStmt->execute(['n' => $pendingOrder]);
    $po = $poStmt->fetch() ?: null;

    if ($po !== null) {
        $poPaid = ($po['payment_status'] ?? '') === 'paid';

        // Le webhook Stripe peut arriver après la redirection : on interroge
        // l'API pour trancher et éviter de supprimer une commande payée.
        if (!$poPaid && !empty($po['stripe_session_id'])) {
            require_once __DIR__ . '/includes/stripe.php';
            try {
                $session = stripe_retrieve_session($po['stripe_session_id']);
                if (($session['payment_status'] ?? '') === 'paid') {
                    mark_order_paid((int) $po['id']);
                    $poPaid = true;
                }
            } catch (Throwable $e) {
                // Réseau/API Stripe injoignable : PRUDENCE — on ne supprime
                // rien (expire_stale_orders() annulera de toute façon après
                // ORDER_EXPIRY_HOURS). On vide simplement la mémoire.
                $po = null;
            }
        }

        if ($poPaid) {
            cart_clear();
            unset($_SESSION['coupon']);
        } elseif ($po !== null && ($po['payment_status'] ?? '') === 'pending') {
            // Paiement annulé ou abandonné : la commande n'a aucun sens en
            // base. La garde WHERE évite de toucher une commande qui aurait
            // été payée/avancée entre-temps.
            db()->prepare('DELETE FROM orders WHERE id = :id AND status = "pending_payment" AND payment_status = "pending"')
                ->execute(['id' => $po['id']]);
        }
    }
    unset($_SESSION['pending_order']);
}

$titre_page = 'Panier — ' . SITE_NOM;
$lines = cart_lines();
$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
// Livraison : calculée en TEMPS RÉEL via EasyShip dès que le client renseigne
// pays / ville / code postal (api/shipping_quote.php). Plus de forfait fixe
// affiché par défaut — le total final est recalculé côté serveur au paiement.
$shipping = null;
$total = max(0, $subtotal - $discount);
$freeShipping = is_free_shipping($total);
$customer = current_customer();
$coupon = $_SESSION['coupon'] ?? null;

$error = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);
$couponError = $_SESSION['coupon_error'] ?? null;
unset($_SESSION['coupon_error']);

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <p class="zm-breadcrumb">
    <a href="<?= BASE_URL ?>/index.php">Accueil</a>
    <span class="sep">/</span>
    <span class="current">Mon panier</span>
  </p>
  <h1 class="zm-section-title" data-aos="fade-up">Mon panier</h1>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if (empty($lines)): ?>
    <div class="zm-empty">
      <p>Ton panier est vide.</p>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand">Découvrir la boutique</a>
    </div>
  <?php else: ?>
  <div class="row g-5">
    <div class="col-lg-6">
      <?php foreach ($lines as $line): ?>
        <div class="zm-cart-item">
          <?php if ($line['image']): ?>
            <img src="<?= BASE_URL . '/' . e($line['image']) ?>" alt="<?= e($line['name']) ?>">
          <?php endif; ?>
          <div class="flex-grow-1">
            <strong><?= e($line['name']) ?></strong>
            <div class="small text-secondary">Taille <?= e($line['size']) ?> · <?= format_prix($line['price']) ?></div>
          </div>
          <form method="post" action="<?= BASE_URL ?>/api/cart_update.php" class="zm-qty-form d-flex align-items-center gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($line['key']) ?>">
            <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-step="-1" aria-label="Diminuer la quantité"><i class="bi bi-dash"></i></button>
            <span class="zm-qty-value fw-bold"><?= (int) $line['qty'] ?></span>
            <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-step="1" aria-label="Augmenter la quantité"><i class="bi bi-plus"></i></button>
          </form>
          <div class="zm-cart-foot">
            <div class="ms-3 fw-bold" style="width:90px; text-align:right;" id="line-subtotal-<?= e($line['key']) ?>"><?= format_prix($line['subtotal']) ?></div>
            <form method="post" action="<?= BASE_URL ?>/api/cart_remove.php" class="zm-cart-remove">
              <?= csrf_field() ?>
              <input type="hidden" name="key" value="<?= e($line['key']) ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="col-lg-6">
              <?php if ($couponError): ?>
          <div class="alert alert-danger py-2 small"><?= e($couponError) ?></div>
        <?php endif; ?>

        <?php if ($coupon): ?>
          <div class="d-flex justify-content-between align-items-center mb-3 p-2" style="background:rgba(46,160,67,0.1); border-radius:6px;">
            <span class="small"><i class="bi bi-tag-fill text-success me-1"></i> Code <strong><?= e($coupon['code']) ?></strong> appliqué</span>
            <form method="post" action="<?= BASE_URL ?>/api/remove_coupon.php">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-link text-danger p-0">Retirer</button>
            </form>
          </div>
        <?php else: ?>
          <form method="post" action="<?= BASE_URL ?>/api/apply_coupon.php" class="d-flex gap-2 mb-3">
            <?= csrf_field() ?>
            <input type="text" name="code" class="form-control form-control-sm" placeholder="Code promo">
            <button type="submit" class="btn btn-brand-outline btn-sm text-nowrap">Appliquer</button>
          </form>
        <?php endif; ?>

        <div class="zm-summary" data-free-shipping-threshold="<?= (float) get_setting('free_shipping_threshold', '150') ?>">
        <div class="row-line"><span>Sous-total</span><span id="sum-subtotal"><?= format_prix($subtotal) ?></span></div>
        <div class="row-line text-success" id="sum-discount" style="<?= $discount > 0 ? '' : 'display:none;' ?>"><span>Réduction</span><span id="sum-discount-val">&minus;<?= format_prix($discount) ?></span></div>
        <div class="row-line"><span>Livraison</span><span id="sum-shipping">—</span></div>
        <div class="small text-secondary" id="shipping-carrier" style="display:none;"></div>
        <div class="row-line total"><span>Total</span><span id="sum-total"><?= format_prix($total) ?></span></div>

        <form method="post" action="<?= BASE_URL ?>/api/create_checkout.php" class="mt-4">
          <?= csrf_field() ?>

          <label class="form-label">Nom complet</label>
          <input type="text" name="full_name" class="form-control mb-3" required value="<?= e($customer['name'] ?? '') ?>">

          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control mb-3" required value="<?= e($customer['email'] ?? '') ?>">

          <label class="form-label">Téléphone</label>
          <input type="tel" name="phone" class="form-control mb-3" required value="<?= e($customer['phone'] ?? '') ?>">

          <label class="form-label">Adresse de livraison</label>
          <input type="text" name="address" class="form-control mb-3" required>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Pays</label>
              <input type="text" name="country" id="ship-country" class="form-control" required value="<?= e($customer['country'] ?? '') ?>">
            </div>
            <div class="col-6">
              <label class="form-label">Ville</label>
              <input type="text" name="city" id="ship-city" class="form-control" required>
            </div>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">État / Province <span class="text-secondary">(Optionnel)</span></label>
              <input type="text" name="state" id="ship-state" class="form-control">
            </div>
            <div class="col-6">
              <label class="form-label">Quartier <span class="text-secondary">(optionnel)</span></label>
              <input type="text" name="district" class="form-control">
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label" for="ship-postal">Code postal <span class="text-secondary" id="ship-postal-hint"><?= $freeShipping ? '(optionnel — livraison offerte)' : '(requis)' ?></span></label>
              <input type="text" name="postal_code" id="ship-postal" class="form-control"<?= $freeShipping ? '' : ' required' ?>>
            </div>
          </div>
          <input type="hidden" name="shipping_fee_applied" id="shipping-fee-applied" value="">
           <button type="button" id="checkout-btn" data-state="apply" class="btn btn-brand w-100 btn-lg" disabled>Appliquer les frais</button>
           <p class="small text-secondary mt-2 mb-0 text-center" id="shipping-hint"></p>
          <p class="small text-secondary mt-2 mb-0 text-center"><i class="bi bi-shield-lock"></i> Paiement sécurisé par Stripe. Aucun compte requis.</p>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
