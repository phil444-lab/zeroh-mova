<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/paiement.php';
expire_stale_orders(); // annule les commandes en attente expirées (throttlé 1x/h)
$titre_page = 'Commandes — Admin';
$active_nav = 'orders';

$statusFilter = $_GET['status'] ?? '';
$sql = 'SELECT * FROM orders';
$params = [];
if ($statusFilter !== '') {
    $sql .= ' WHERE status = :status';
    $params['status'] = $statusFilter;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h1 class="h3 mb-0">Commandes</h1>
  <a href="<?= BASE_URL ?>/admin/export.php?type=orders" class="btn btn-outline-brand btn-sm"><i class="bi bi-download"></i> Exporter en CSV</a>
</div>

<div class="mb-3 d-flex gap-2 flex-wrap">
  <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm <?= $statusFilter === '' ? 'btn-brand' : 'btn-outline-brand' ?>">Toutes</a>
  <?php foreach (['pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled'] as $s): ?>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter === $s ? 'btn-brand' : 'btn-outline-brand' ?>"><?= libelle_statut($s) ?></a>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Commande</th><th>Client</th><th>Email</th><th>Paiement choisi</th><th>Date</th><th>Statut</th><th>Remise</th><th>Total</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><?= e($o['order_number']) ?></td>
            <td><?= e($o['full_name']) ?></td>
            <td><?= e($o['email']) ?></td>
            <td><?= e(zm_payment_method_label($o['payment_method'] ?? null)) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
            <td><span class="badge-status <?= badge_couleur_statut($o['status']) ?>"><?= libelle_statut($o['status']) ?></span></td>
            <td><?= $o['discount_amount'] > 0 ? '-' . format_prix((float) $o['discount_amount']) : '—' ?></td>
            <td><?= format_prix((float) $o['total']) ?></td>
            <td><a href="<?= BASE_URL ?>/admin/order_view.php?id=<?= (int) $o['id'] ?>" class="text-decoration-none" style="color:var(--zm-orange);">Voir <i class="bi bi-arrow-right"></i></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?>
          <tr><td colspan="9" class="text-secondary">Aucune commande.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
