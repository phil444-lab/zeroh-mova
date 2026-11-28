<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/paiement.php';
$active_nav = 'orders';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM orders WHERE id = :id');
$stmt->execute(['id' => $id]);
$order = $stmt->fetch();
if (!$order) {
    redirect(BASE_URL . '/admin/orders.php');
}

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $newStatus = $_POST['status'] ?? '';
    $allowed = ['pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled'];
    if (in_array($newStatus, $allowed, true)) {
        db()->prepare('UPDATE orders SET status = :status WHERE id = :id')->execute(['status' => $newStatus, 'id' => $id]);
        $order['status'] = $newStatus;
        $saved = true;
    }
}

$titre_page = 'Commande ' . $order['order_number'] . ' — Admin';
$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute(['id' => $id]);
$items = $itemsStmt->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4">Commande <?= e($order['order_number']) ?></h1>

<?php if ($saved): $toasts[] = ['message' => 'Statut mis à jour.', 'variant' => 'success']; endif; ?>

<div class="panel" style="max-width:800px;">
  <p class="mb-1"><strong><?= e($order['full_name']) ?></strong> — <?= e($order['email']) ?> — <?= e($order['phone']) ?></p>
  <?php if (zm_order_is_pickup($order)): ?>
    <p class="text-secondary mb-1">
      <span class="badge-status badge-teal">Retrait en main propre</span>
      — le lieu de retrait est communiqué au client sur la messagerie Instagram (aucune adresse enregistrée).
    </p>
  <?php else: ?>
    <p class="text-secondary mb-1"><?= e($order['address']) ?>, <?= e($order['postal_code']) ?> <?= e($order['city']) ?>, <?= e($order['country']) ?></p>
  <?php endif; ?>
  <p class="text-secondary mb-1">Passée le <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
  <?php if ($order['coupon_code']): ?>
    <p class="text-secondary mb-1">Code promo : <strong><?= e($order['coupon_code']) ?></strong></p>
  <?php endif; ?>
  <p>Paiement : <span class="badge-status <?= $order['payment_status'] === 'paid' ? 'badge-green' : 'badge-amber' ?>"><?= e($order['payment_status']) ?></span></p>
  <p class="text-secondary mb-1">Mode de paiement choisi : <strong><?= e(zm_payment_method_label($order['payment_method'] ?? null)) ?></strong></p>

  <?php if (!empty($order['instagram_message'])): ?>
    <details class="mt-3">
      <summary class="text-secondary small" style="cursor:pointer;">Message envoyé / à envoyer sur Instagram</summary>
      <pre class="small mt-2 p-3" style="white-space:pre-wrap;background:var(--zm-overlay-softer);border:1px solid var(--zm-border);border-radius:8px;"><?= e($order['instagram_message']) ?></pre>
    </details>
  <?php endif; ?>

  <div class="table-responsive my-3">
    <table class="table table-admin">
      <thead><tr><th>Article</th><th>Taille</th><th>Noms personnalisation</th><th>Couleur motif</th><th>Qté</th><th>Sous-total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?></td>
            <td><?= e($item['size']) ?></td>
            <td><?= zm_format_personnalisation_noms($item) ?></td>
            <td><?= zm_format_couleur_motif($item) ?></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td><?= format_prix((float) $item['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-between text-secondary small"><span>Sous-total</span><span><?= format_prix((float) $order['subtotal']) ?></span></div>
  <?php if ($order['discount_amount'] > 0): ?>
    <div class="d-flex justify-content-between text-success small"><span>Remise</span><span>&minus;<?= format_prix((float) $order['discount_amount']) ?></span></div>
  <?php endif; ?>
  <div class="d-flex justify-content-between text-secondary small mb-2"><span>Livraison</span><span><?= format_prix((float) $order['shipping_fee']) ?></span></div>
  <?php if (!empty($order['shipping_service']) || !empty($order['shipping_carrier'])): ?>
    <div class="d-flex justify-content-between text-secondary small mb-2"><span>Transporteur</span><span><?= e(trim(($order['shipping_carrier'] ?? '') . ' — ' . ($order['shipping_service'] ?? ''), ' —')) ?></span></div>
  <?php endif; ?>
  <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2" style="border-color:var(--zm-border) !important; color:var(--zm-orange);"><span>Total</span><span><?= format_prix((float) $order['total']) ?></span></div>

  <form method="post" class="mt-4 d-flex gap-2 align-items-center">
    <?= csrf_field() ?>
    <select name="status" class="form-select" style="max-width:240px;">
      <?php foreach (['pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= libelle_statut($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-brand">Mettre à jour le statut</button>
  </form>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
