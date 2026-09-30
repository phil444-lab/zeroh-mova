<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/migrations.php';
expire_stale_orders(); // annule les commandes en attente expirées (throttlé 1x/h)
$titre_page = 'Tableau de bord — Admin';
$active_nav = 'dashboard';

$pdo = db();
$totals = kpi_totals();
$revenueChart = kpi_revenue_by_day(30);
$statusChart = kpi_orders_by_status();
$topProducts = kpi_top_products(5);
$lowStock = get_low_stock_items();
$pendingMigrations = migrations_pending();

$recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();

$statusLabels = [];
$statusValues = [];
foreach (['pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled'] as $s) {
    $statusLabels[] = libelle_statut($s);
    $statusValues[] = $statusChart[$s] ?? 0;
}

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4">Tableau de bord</h1>

<?php if (!empty($pendingMigrations)): ?>
  <div class="low-stock-banner" style="border-color:#e0ac3f;">
    <i class="bi bi-database-exclamation fs-4" style="color:#e0ac3f;"></i>
    <div>
      <strong>Base de données pas à jour : <?= count($pendingMigrations) ?> migration<?= count($pendingMigrations) > 1 ? 's' : '' ?> en attente (<?= e(implode(', ', $pendingMigrations)) ?>).</strong>
      <div class="small" style="color:var(--zm-grey);">
        Lance <code style="color:#e0ac3f;">php database/migrate.php</code> en local, ou
        <code style="color:#e0ac3f;">docker-compose exec php php database/migrate.php</code> sous Docker.
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($lowStock)): ?>
  <div class="low-stock-banner">
    <i class="bi bi-exclamation-triangle-fill fs-4"></i>
    <div>
      <strong><?= count($lowStock) ?> taille(s) en stock bas.</strong>
      <a href="<?= BASE_URL ?>/admin/products.php" class="text-decoration-underline" style="color:#f28b96;">Voir les produits <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="icon icon-orange"><i class="bi bi-currency-euro"></i></div>
      <div class="value"><?= format_prix($totals['revenue']) ?></div>
      <div class="label">Chiffre d'affaires</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="icon icon-blue"><i class="bi bi-receipt"></i></div>
      <div class="value"><?= $totals['orders_count'] ?></div>
      <div class="label">Commandes payées</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="icon icon-purple"><i class="bi bi-basket"></i></div>
      <div class="value"><?= format_prix($totals['avg_basket']) ?></div>
      <div class="label">Panier moyen</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="icon <?= $totals['net_profit'] >= 0 ? 'icon-green' : 'icon-red' ?>"><i class="bi bi-graph-up-arrow"></i></div>
      <div class="value"><?= format_prix($totals['net_profit']) ?></div>
      <div class="label">Bénéfice net estimé</div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="panel">
      <div class="panel-title">Chiffre d'affaires (30 derniers jours)</div>
      <div class="chart-wrap"><canvas id="revenueChart"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel h-100">
      <div class="panel-title">Commandes par statut</div>
      <div class="chart-wrap-sm"><canvas id="statusChart"></canvas></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <div class="panel">
      <div class="panel-title">Top produits (quantité vendue)</div>
      <div class="chart-wrap-sm"><canvas id="topProductsChart"></canvas></div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-title">Répartition des coûts</div>
      <div class="chart-wrap-sm"><canvas id="costsChart"></canvas></div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-title">Dernières commandes</div>
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Statut</th><th>Total</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td><?= e($o['order_number']) ?></td>
            <td><?= e($o['full_name']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
            <td><span class="badge-status <?= badge_couleur_statut($o['status']) ?>"><?= libelle_statut($o['status']) ?></span></td>
            <td><?= format_prix((float) $o['total']) ?></td>
            <td><a href="<?= BASE_URL ?>/admin/order_view.php?id=<?= (int) $o['id'] ?>" class="text-decoration-none" style="color:var(--zm-orange);">Voir <i class="bi bi-arrow-right"></i></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recentOrders)): ?>
          <tr><td colspan="6" class="text-secondary">Aucune commande pour le moment.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function zmVar(name) { return getComputedStyle(document.documentElement).getPropertyValue(name).trim(); }

Chart.defaults.color = zmVar('--zm-grey');
Chart.defaults.borderColor = zmVar('--zm-border');
Chart.defaults.font.family = "'Inter', sans-serif";

const zmOrange = zmVar('--zm-orange');
const zmPanel = zmVar('--zm-panel');

new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($revenueChart['labels']) ?>,
    datasets: [{
      label: 'CA (€)',
      data: <?= json_encode($revenueChart['values']) ?>,
      borderColor: zmOrange,
      backgroundColor: 'rgba(255,106,0,0.12)',
      fill: true,
      tension: 0.35,
      pointRadius: 2,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true } }
  }
});

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($statusLabels) ?>,
    datasets: [{
      data: <?= json_encode($statusValues) ?>,
      backgroundColor: ['#b8860b','#1565c0','#7a2ff5','#009688','#2ea043','#dc3545'],
      borderColor: zmPanel,
      borderWidth: 2,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } } }
  }
});

new Chart(document.getElementById('topProductsChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($topProducts, 'product_name')) ?>,
    datasets: [{
      label: 'Quantité vendue',
      data: <?= json_encode(array_map('intval', array_column($topProducts, 'qty'))) ?>,
      backgroundColor: zmOrange,
      borderRadius: 4,
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { x: { beginAtZero: true } }
  }
});

new Chart(document.getElementById('costsChart'), {
  type: 'bar',
  data: {
    labels: ['Coût marchandises', 'Achats fournisseurs', 'Dépenses', 'Bénéfice net'],
    datasets: [{
      data: [<?= (float) $totals['cogs'] ?>, <?= (float) $totals['purchase_costs'] ?>, <?= (float) $totals['expenses_total'] ?>, <?= (float) $totals['net_profit'] ?>],
      backgroundColor: ['#dc3545', '#b8860b', '#6a5acd', '#2ea043'],
      borderRadius: 4,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true } }
  }
});
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
