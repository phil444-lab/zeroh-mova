<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Panier — ' . SITE_NOM;
$lines = cart_lines();
$subtotal = cart_subtotal();
$discount = cart_discount($subtotal);
$shipping = shipping_fee_for($subtotal - $discount);
$total = max(0, $subtotal - $discount) + $shipping;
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
    <div class="col-lg-8">
      <?php foreach ($lines as $line): ?>
        <div class="zm-cart-item">
          <?php if ($line['image']): ?>
            <img src="<?= BASE_URL . '/' . e($line['image']) ?>" alt="<?= e($line['name']) ?>">
          <?php endif; ?>
          <div class="flex-grow-1">
            <strong><?= e($line['name']) ?></strong>
            <div class="small text-secondary">Taille <?= e($line['size']) ?> · <?= format_prix($line['price']) ?></div>
          </div>
          <form method="post" action="<?= BASE_URL ?>/api/cart_update.php" class="d-flex align-items-center gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($line['key']) ?>">
            <input type="number" name="qty" value="<?= (int) $line['qty'] ?>" min="0" max="20" class="form-control form-control-sm" style="width:70px;">
            <button type="submit" class="btn btn-brand-outline btn-sm">MAJ</button>
          </form>
          <form method="post" action="<?= BASE_URL ?>/api/cart_remove.php" class="ms-2">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($line['key']) ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
          </form>
          <div class="ms-3 fw-bold" style="width:90px; text-align:right;"><?= format_prix($line['subtotal']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="col-lg-4">
      <div class="zm-summary">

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

        <div class="row-line"><span>Sous-total</span><span><?= format_prix($subtotal) ?></span></div>
        <?php if ($discount > 0): ?>
          <div class="row-line text-success"><span>Réduction</span><span>&minus;<?= format_prix($discount) ?></span></div>
        <?php endif; ?>
        <div class="row-line"><span>Livraison</span><span><?= $shipping > 0 ? format_prix($shipping) : 'Offerte' ?></span></div>
        <div class="row-line total"><span>Total</span><span><?= format_prix($total) ?></span></div>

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
            <div class="col">
              <label class="form-label">Ville</label>
              <input type="text" name="city" class="form-control" required>
            </div>
            <div class="col">
              <label class="form-label">Code postal</label>
              <input type="text" name="postal_code" class="form-control" required>
            </div>
          </div>

          <label class="form-label">Pays</label>
          <input type="text" name="country" class="form-control mb-4" required value="France">

          <button type="submit" class="btn btn-brand w-100 btn-lg">Payer maintenant</button>
          <p class="small text-secondary mt-2 mb-0 text-center"><i class="bi bi-shield-lock"></i> Paiement sécurisé par Stripe. Aucun compte requis.</p>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
