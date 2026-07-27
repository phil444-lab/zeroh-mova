<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Tableau de bord — Admin';
$active_nav = 'dashboard';

$pdo = db();
$totalOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$revenue = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'paid'")->fetchColumn();
$customersCount = (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();

$recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 10')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<h1>Tableau de bord</h1>

<div class="stat-grid">
  <div class="stat-card"><div class="value"><?= $totalOrders ?></div><div class="label">Commandes payées</div></div>
  <div class="stat-card"><div class="value"><?= format_prix($revenue) ?></div><div class="label">Chiffre d'affaires</div></div>
  <div class="stat-card"><div class="value"><?= $pendingOrders ?></div><div class="label">À préparer</div></div>
  <div class="stat-card"><div class="value"><?= $customersCount ?></div><div class="label">Comptes clients</div></div>
</div>

<h3>Dernières commandes</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Statut</th><th>Total</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td><?= e($o['order_number']) ?></td>
          <td><?= e($o['full_name']) ?></td>
          <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
          <td><span class="badge <?= badge_couleur_statut($o['status']) ?>"><?= libelle_statut($o['status']) ?></span></td>
          <td><?= format_prix((float) $o['total']) ?></td>
          <td><a href="<?= BASE_URL ?>/admin/order_view.php?id=<?= (int) $o['id'] ?>" style="color:var(--orange);">Voir →</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($recentOrders)): ?>
        <tr><td colspan="6">Aucune commande pour le moment.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
