<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Dépenses — Admin';
$active_nav = 'expenses';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        db()->prepare('DELETE FROM expenses WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        redirect(BASE_URL . '/admin/expenses.php');
    }

    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $amount = (float) str_replace(',', '.', $_POST['amount'] ?? '0');
    $expenseDate = $_POST['expense_date'] ?? date('Y-m-d');

    if ($category && $amount > 0) {
        if (!empty($_POST['id'])) {
            $stmt = db()->prepare('UPDATE expenses SET category=:cat, description=:desc, amount=:amount, expense_date=:date WHERE id=:id');
            $stmt->execute(['cat' => $category, 'desc' => $description, 'amount' => $amount, 'date' => $expenseDate, 'id' => (int) $_POST['id']]);
        } else {
            $stmt = db()->prepare('INSERT INTO expenses (category, description, amount, expense_date) VALUES (:cat, :desc, :amount, :date)');
            $stmt->execute(['cat' => $category, 'desc' => $description, 'amount' => $amount, 'date' => $expenseDate]);
        }
    }
    redirect(BASE_URL . '/admin/expenses.php');
}

$expenses = db()->query('SELECT * FROM expenses ORDER BY expense_date DESC')->fetchAll();
$totalExpenses = array_sum(array_column($expenses, 'amount'));

$byCategory = [];
foreach ($expenses as $exp) {
    $byCategory[$exp['category']] = ($byCategory[$exp['category']] ?? 0) + (float) $exp['amount'];
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Dépenses</h1>
  <button class="btn btn-brand" onclick="openExpenseModal()"><i class="bi bi-plus-lg"></i> Nouvelle dépense</button>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="kpi-card">
      <div class="icon icon-red"><i class="bi bi-cash-stack"></i></div>
      <div class="value"><?= format_prix($totalExpenses) ?></div>
      <div class="label">Total des dépenses</div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="panel h-100">
      <div class="panel-title">Répartition par catégorie</div>
      <div class="chart-wrap-sm"><canvas id="expenseChart"></canvas></div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Date</th><th>Catégorie</th><th>Description</th><th>Montant</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($expenses as $exp): ?>
          <tr>
            <td><?= date('d/m/Y', strtotime($exp['expense_date'])) ?></td>
            <td><?= e($exp['category']) ?></td>
            <td><?= e($exp['description']) ?></td>
            <td><?= format_prix((float) $exp['amount']) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-brand" onclick='openExpenseModal(<?= json_encode($exp, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette dépense ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $exp['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Suppr.</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($expenses)): ?>
          <tr><td colspan="5" class="text-secondary">Aucune dépense enregistrée.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="expenseModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="e_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title" id="expenseModalTitle">Nouvelle dépense</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Catégorie</label>
          <input type="text" name="category" id="e_category" class="form-control mb-3" list="categoryList" placeholder="Ex: Publicité, Packaging, Loyer..." required>
          <datalist id="categoryList">
            <option value="Publicité">
            <option value="Packaging">
            <option value="Transport">
            <option value="Loyer">
            <option value="Logiciels">
            <option value="Autre">
          </datalist>
          <label class="form-label">Description</label>
          <input type="text" name="description" id="e_description" class="form-control mb-3">
          <div class="row g-2 mb-3">
            <div class="col"><label class="form-label">Montant <i class="bi bi-currency-euro"></i></label><input type="text" name="amount" id="e_amount" class="form-control" required></div>
            <div class="col"><label class="form-label">Date</label><input type="date" name="expense_date" id="e_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
          </div>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="submit" class="btn btn-brand w-100">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openExpenseModal(exp) {
  document.getElementById('e_id').value = exp ? exp.id : '';
  document.getElementById('e_category').value = exp ? exp.category : '';
  document.getElementById('e_description').value = exp ? exp.description || '' : '';
  document.getElementById('e_amount').value = exp ? exp.amount : '';
  document.getElementById('e_date').value = exp ? exp.expense_date : '<?= date('Y-m-d') ?>';
  document.getElementById('expenseModalTitle').textContent = exp ? 'Modifier la dépense' : 'Nouvelle dépense';
  new bootstrap.Modal(document.getElementById('expenseModal')).show();
}

/* Chart.js est chargé par includes/layout-footer.php, APRÈS ce bloc dans le
   flux HTML. Un <script> inline s'exécute dès son parsing : `Chart` était donc
   undefined ici et le graphique des dépenses ne s'affichait pas. On attend
   `window.load`, où Chart.js est forcément disponible. */
function zmVar(name) { return getComputedStyle(document.documentElement).getPropertyValue(name).trim(); }

function zmInitExpenseChart() {
  if (typeof Chart === 'undefined') {
    console.error('[ZEROH MOVA] Chart.js non chargé : graphique des dépenses désactivé.');
    return;
  }
  const canvas = document.getElementById('expenseChart');
  if (!canvas) return;

  Chart.defaults.color = zmVar('--zm-grey');
  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";

  const categories = <?= json_encode(array_keys($byCategory)) ?>;
  const montants = <?= json_encode(array_values($byCategory)) ?>;
  const total = montants.reduce(function (a, b) { return a + Number(b); }, 0);

  new Chart(canvas, {
    type: 'doughnut',
    data: {
      labels: categories,
      datasets: [{
        data: montants,
        // Palette de 7 couleurs ; au-delà, Chart.js boucle sur le tableau.
        backgroundColor: ['#ff6a00','#dc3545','#6a5acd','#009688','#b8860b','#1565c0','#c084fc'],
        borderColor: zmVar('--zm-panel'),
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { position: 'right', labels: { boxWidth: 12, font: { size: 10 } } },
        // Montant au survol : le total des dépenses est l'information utile,
        // pas seulement la part en pourcentage.
        tooltip: {
          callbacks: {
            label: function (c) {
              const part = total > 0 ? Math.round((c.parsed / total) * 100) : 0;
              return c.label + ' : ' + Number(c.parsed).toLocaleString('fr-FR', {
                minimumFractionDigits: 2, maximumFractionDigits: 2
              }) + ' € (' + part + ' %)';
            }
          }
        }
      }
    }
  });
}

if (document.readyState === 'complete') {
  zmInitExpenseChart();
} else {
  window.addEventListener('load', zmInitExpenseChart);
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
