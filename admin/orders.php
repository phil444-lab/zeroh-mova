<?php
require_once __DIR__ . '/includes/auth.php';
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

<h1>Commandes</h1>

<div style="margin-bottom:20px; display:flex; gap:10px; flex-wrap:wrap;">
  <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm <?= $statusFilter === '' ? '' : 'btn-outline' ?>">Toutes</a>
  <?php foreach (['pending_payment','paid','processing','shipped','delivered','cancelled'] as $s): ?>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter === $s ? '' : 'btn-outline' ?>"><?= libelle_statut($s) ?></a>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Commande</th><th>Client</th><th>Email</th><th>Date</th><th>Statut</th><th>Total</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= e($o['order_number']) ?></td>
          <td><?= e($o['full_name']) ?></td>
          <td><?= e($o['email']) ?></td>
          <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
          <td><span class="badge <?= badge_couleur_statut($o['status']) ?>"><?= libelle_statut($o['status']) ?></span></td>
          <td><?= format_prix((float) $o['total']) ?></td>
          <td><a href="<?= BASE_URL ?>/admin/order_view.php?id=<?= (int) $o['id'] ?>" style="color:var(--orange);">Voir →</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($orders)): ?>
        <tr><td colspan="7">Aucune commande.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
