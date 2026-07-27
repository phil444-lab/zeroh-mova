<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Clients — Admin';
$active_nav = 'customers';

$customers = db()->query("SELECT c.*,
    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.payment_status = 'paid') AS orders_count,
    (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id = c.id AND o.payment_status = 'paid') AS total_spent
    FROM customers c ORDER BY c.created_at DESC")->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Clients</h1>
  <a href="<?= BASE_URL ?>/admin/export.php?type=customers" class="btn btn-outline-brand btn-sm"><i class="bi bi-download"></i> Exporter en CSV</a>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Inscrit le</th><th>Commandes</th><th>Total dépensé</th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['email']) ?></td>
            <td><?= e($c['phone']) ?></td>
            <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
            <td><?= (int) $c['orders_count'] ?></td>
            <td><?= format_prix((float) $c['total_spent']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($customers)): ?>
          <tr><td colspan="6" class="text-secondary">Aucun compte client.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
