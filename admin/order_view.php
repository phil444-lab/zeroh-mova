<?php
require_once __DIR__ . '/includes/auth.php';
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
    $allowed = ['pending_payment','paid','processing','shipped','delivered','cancelled'];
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

<h1>Commande <?= e($order['order_number']) ?></h1>

<?php if ($saved): ?><div class="alert alert-success">Statut mis à jour.</div><?php endif; ?>

<div class="card" style="max-width:800px;">
  <p><strong><?= e($order['full_name']) ?></strong> — <?= e($order['email']) ?> — <?= e($order['phone']) ?></p>
  <p><?= e($order['address']) ?>, <?= e($order['postal_code']) ?> <?= e($order['city']) ?>, <?= e($order['country']) ?></p>
  <p>Passée le <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
  <p>Paiement : <span class="badge <?= $order['payment_status'] === 'paid' ? 'badge-green' : 'badge-amber' ?>"><?= e($order['payment_status']) ?></span></p>

  <div class="table-wrap" style="margin:20px 0;">
    <table>
      <thead><tr><th>Article</th><th>Taille</th><th>Qté</th><th>Sous-total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?></td>
            <td><?= e($item['size']) ?></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td><?= format_prix((float) $item['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="summary-row"><span>Sous-total</span><span><?= format_prix((float) $order['subtotal']) ?></span></div>
  <div class="summary-row"><span>Livraison</span><span><?= format_prix((float) $order['shipping_fee']) ?></span></div>
  <div class="summary-row total"><span>Total</span><span><?= format_prix((float) $order['total']) ?></span></div>

  <form method="post" style="margin-top:24px; display:flex; gap:12px; align-items:center;">
    <?= csrf_field() ?>
    <select name="status" style="margin-bottom:0;">
      <?php foreach (['pending_payment','paid','processing','shipped','delivered','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= libelle_statut($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Mettre à jour le statut</button>
  </form>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
