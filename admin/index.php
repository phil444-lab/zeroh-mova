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

// Données du graphique « commandes par statut ».
// La liste des statuts vient de zm_order_status_list() (source unique, partagée
// avec zm_status_color()) : plus de tableau codé en dur ici, donc plus de
// risque d'oublier un statut — le graphique avait 6 couleurs pour 7 statuts,
// la dernière s'affichait sans couleur et restait noire.
$statusLabels = [];
$statusValues = [];
$statusColors = [];
$statusTotal = 0;
foreach (zm_order_status_list() as $s) {
    $nb = (int) ($statusChart[$s] ?? 0);
    $statusLabels[] = libelle_statut($s);
    $statusValues[] = $nb;
    $statusColors[] = zm_status_color($s);
    $statusTotal += $nb;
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
      <div class="chart-wrap"><canvas id="revenueChart" role="img"
        aria-label="Évolution du chiffre d'affaires payé sur les 30 derniers jours"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel h-100">
      <div class="panel-title">Commandes par statut</div>
      <?php if ($statusTotal > 0): ?>
        <div class="chart-wrap-sm"><canvas id="statusChart" role="img"
          aria-label="Répartition des commandes par statut"></canvas></div>
      <?php else: ?>
        <p class="zm-chart-empty"><i class="bi bi-pie-chart"></i> Aucune commande pour le moment.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <div class="panel">
      <div class="panel-title">Top produits (quantité vendue)</div>
      <?php if (!empty($topProducts)): ?>
        <div class="chart-wrap-sm"><canvas id="topProductsChart" role="img"
          aria-label="Produits les plus vendus"></canvas></div>
      <?php else: ?>
        <p class="zm-chart-empty"><i class="bi bi-bar-chart"></i> Aucune vente payée pour le moment.</p>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-title">Répartition des coûts</div>
      <div class="chart-wrap-sm"><canvas id="costsChart" role="img"
        aria-label="Répartition des coûts et bénéfice net"></canvas></div>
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
/* Initialisation des graphiques du tableau de bord.
 *
 * Chart.js est chargé par includes/layout-footer.php, include() APRÈS ce
 * bloc dans le flux HTML. Or un <script> inline est exécuté dès son parsing :
 * `Chart` était donc undefined au moment du `new Chart(...)`, et AUCUN
 * graphique ne s'affichait (le reste du tableau de bord, lui, restait
 * normal — d'où l'impression que « les chiffres marchent, pas les
 * graphiques »).
 *
 * On attend donc `window.load` : à ce stade Chart.js est forcément chargé.
 * Le test `typeof` évite en plus de casser la page si le CDN est injoignable
 * (hors-ligne, bloque) : les KPI en texte restent alors lisibles.
 */
function zmVar(name) {
  return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function zmEuro(v) {
  return Number(v).toLocaleString('fr-FR', {
    minimumFractionDigits: 2, maximumFractionDigits: 2
  }) + ' <i class="bi bi-currency-euro"></i>';
}

function zmInitCharts() {
  if (typeof Chart === 'undefined') {
    console.error('[ZEROH MOVA] Chart.js non chargé (CDN inaccessible ?) : graphiques désactivés.');
    return;
  }

  Chart.defaults.color = zmVar('--zm-grey');
  Chart.defaults.borderColor = zmVar('--zm-border');
  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";

  const zmOrange = zmVar('--zm-orange');
  const zmPanel = zmVar('--zm-panel');

  // Un <canvas> absent ne doit pas empêcher les graphiques suivants de
  // s'afficher : c'est le cas quand le panneau affiche un message « aucune
  // donnée » (voir .zm-chart-empty) au lieu du graphique.
  const mount = function (id, config) {
    const canvas = document.getElementById(id);
    return canvas ? new Chart(canvas, config) : null;
  };

  // Chiffre d'affaires sur 30 jours
  mount('revenueChart', {
    type: 'line',
    data: {
      labels: <?= json_encode($revenueChart['labels']) ?>,
      datasets: [{
        label: 'CA <i class="bi bi-currency-euro"></i>',
        data: <?= json_encode($revenueChart['values']) ?>,
        borderColor: zmOrange,
        backgroundColor: 'rgba(255,106,0,0.12)',
        fill: true,
        tension: 0.35,
        pointRadius: 2,
        pointHoverRadius: 5,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (c) { return 'CA : ' + zmEuro(c.parsed.y); } } }
      },
      scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return zmEuro(v); } } } }
    }
  });

  // Commandes par statut.
  // Les couleurs reprennent celles des badges du tableau des commandes
  // (voir zM_status_color() côté PHP) : un statut garde la même couleur
  // d'une page à l'autre, ce qui évite de réapprendre la légende.
  mount('statusChart', {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($statusLabels) ?>,
      datasets: [{
        data: <?= json_encode($statusValues) ?>,
        backgroundColor: <?= json_encode($statusColors) ?>,
        borderColor: zmPanel,
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { boxWidth: 12, font: { size: 10 } }
        },
        tooltip: {
          callbacks: {
            label: function (c) {
              const total = <?= (int) $statusTotal ?>;
              const part = total > 0 ? Math.round((c.parsed / total) * 100) : 0;
              return c.label + ' : ' + c.parsed + ' (' + part + ' %)';
            }
          }
        }
      }
    }
  });

  // Top produits (quantité vendue)
  mount('topProductsChart', {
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
      // `precision: 0` : sans ça, l'axe propose des fractions de pièce
      // (« 2,5 articles »), ce qui n'a pas de sens pour un nombre d'unités.
      scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  // Répartition des coûts.
  // Pas de `beginAtZero` ici : le bénéfice peut être NÉGATIF, et forcer
  // l'axe à partir de 0 masquerait la perte (barre dessinée vers le haut alors
  // que l'on perd de l'argent). La couleur du bénéfice suit son signe.
  mount('costsChart', {
    type: 'bar',
    data: {
      labels: ['Coût marchandises', 'Achats fournisseurs', 'Dépenses', 'Bénéfice net'],
      datasets: [{
        data: [<?= (float) $totals['cogs'] ?>, <?= (float) $totals['purchase_costs'] ?>, <?= (float) $totals['expenses_total'] ?>, <?= (float) $totals['net_profit'] ?>],
        backgroundColor: ['#dc3545', '#b8860b', '#6a5acd', <?= $totals['net_profit'] >= 0 ? "'#2ea043'" : "'#f28b96'" ?>],
        borderRadius: 4,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (c) { return zmEuro(c.parsed.y); } } }
      },
      scales: { y: { ticks: { callback: function (v) { return zmEuro(v); } } } }
    }
  });
}

if (document.readyState === 'complete') {
  zmInitCharts();
} else {
  window.addEventListener('load', zmInitCharts);
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
