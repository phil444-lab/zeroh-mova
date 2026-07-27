<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Panier — ' . SITE_NOM;
$lines = cart_lines();
$subtotal = cart_subtotal();
$shipping = shipping_fee_for($subtotal);
$total = $subtotal + $shipping;
$customer = current_customer();

$error = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);

require __DIR__ . '/includes/site-header.php';
?>

<div class="container">
  <h1 class="section-title">Mon panier</h1>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if (empty($lines)): ?>
    <div class="empty-state">
      <p>Ton panier est vide.</p>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn">Découvrir la boutique</a>
    </div>
  <?php else: ?>
  <div class="cart-layout">
    <div>
      <?php foreach ($lines as $line): ?>
        <div class="cart-item">
          <?php if ($line['image']): ?>
            <img src="<?= BASE_URL . '/' . e($line['image']) ?>" alt="<?= e($line['name']) ?>">
          <?php endif; ?>
          <div class="grow">
            <strong><?= e($line['name']) ?></strong>
            <div class="meta">Taille <?= e($line['size']) ?> · <?= format_prix($line['price']) ?></div>
          </div>
          <form method="post" action="<?= BASE_URL ?>/api/cart_update.php" style="display:flex; align-items:center; gap:8px;">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($line['key']) ?>">
            <input type="number" name="qty" value="<?= (int) $line['qty'] ?>" min="0" max="20" class="qty-input">
            <button type="submit" class="btn btn-sm btn-outline">MAJ</button>
          </form>
          <form method="post" action="<?= BASE_URL ?>/api/cart_remove.php">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($line['key']) ?>">
            <button type="submit" class="btn btn-sm btn-danger">✕</button>
          </form>
          <div style="width:90px; text-align:right; font-weight:700;"><?= format_prix($line['subtotal']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="summary-box">
      <div class="summary-row"><span>Sous-total</span><span><?= format_prix($subtotal) ?></span></div>
      <div class="summary-row"><span>Livraison</span><span><?= $shipping > 0 ? format_prix($shipping) : 'Offerte' ?></span></div>
      <div class="summary-row total"><span>Total</span><span><?= format_prix($total) ?></span></div>

      <form method="post" action="<?= BASE_URL ?>/api/create_checkout.php" style="margin-top:24px;">
        <?= csrf_field() ?>

        <label>Nom complet</label>
        <input type="text" name="full_name" required value="<?= e($customer['name'] ?? '') ?>">

        <label>Email</label>
        <input type="email" name="email" required value="<?= e($customer['email'] ?? '') ?>">

        <label>Téléphone</label>
        <input type="tel" name="phone" required value="<?= e($customer['phone'] ?? '') ?>">

        <label>Adresse de livraison</label>
        <input type="text" name="address" required>

        <div class="form-row">
          <div>
            <label>Ville</label>
            <input type="text" name="city" required>
          </div>
          <div>
            <label>Code postal</label>
            <input type="text" name="postal_code" required>
          </div>
        </div>

        <label>Pays</label>
        <input type="text" name="country" required value="France">

        <button type="submit" class="btn btn-block">Payer maintenant</button>
        <p style="font-size:0.75rem; margin-top:12px;">Paiement sécurisé par Stripe. Aucun compte requis.</p>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
