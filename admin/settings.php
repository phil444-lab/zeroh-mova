<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Paramètres — Admin';
$active_nav = 'settings';

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    set_setting('shop_name', trim($_POST['shop_name'] ?? SITE_NOM));
    set_setting('order_prefix', trim($_POST['order_prefix'] ?? 'ZM'));
    set_setting('shipping_fee', (string) (float) str_replace(',', '.', $_POST['shipping_fee'] ?? '4.90'));
    set_setting('free_shipping_threshold', (string) (float) str_replace(',', '.', $_POST['free_shipping_threshold'] ?? '150'));
    set_setting('low_stock_threshold', (string) (int) ($_POST['low_stock_threshold'] ?? 3));

    $saved = true;
}

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4">Paramètres</h1>

<?php if ($saved): $toasts[] = ['message' => 'Paramètres enregistrés.', 'variant' => 'success']; endif; ?>

<form method="post" class="panel" style="max-width:600px;">
  <?= csrf_field() ?>

  <label class="form-label">Nom de la boutique</label>
  <input type="text" name="shop_name" class="form-control mb-3" value="<?= e(get_setting('shop_name', SITE_NOM)) ?>">

  <label class="form-label">Préfixe des numéros de commande</label>
  <input type="text" name="order_prefix" class="form-control mb-3" value="<?= e(get_setting('order_prefix', 'ZM')) ?>">

  <div class="row g-3 mb-3">
    <div class="col">
      <label class="form-label">Frais de livraison (€)</label>
      <input type="text" name="shipping_fee" class="form-control" value="<?= e(get_setting('shipping_fee', '4.90')) ?>">
    </div>
    <div class="col">
      <label class="form-label">Livraison offerte dès (€)</label>
      <input type="text" name="free_shipping_threshold" class="form-control" value="<?= e(get_setting('free_shipping_threshold', '150')) ?>">
    </div>
  </div>

  <label class="form-label">Seuil d'alerte stock bas</label>
  <input type="number" name="low_stock_threshold" class="form-control mb-4" min="0" value="<?= e(get_setting('low_stock_threshold', '3')) ?>">

  <button type="submit" class="btn btn-brand">Enregistrer</button>
</form>

<div class="panel mt-4" style="max-width:600px;">
  <h3 class="h6">Clés Stripe</h3>
  <p class="text-secondary small">Les clés Stripe se configurent directement dans le fichier <code>includes/config.php</code> (elles ne doivent jamais transiter par un formulaire web pour des raisons de sécurité).</p>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
