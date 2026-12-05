<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Achats — Admin';
$active_nav = 'purchase_orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        db()->prepare('DELETE FROM purchase_orders WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        redirect(BASE_URL . '/admin/purchase_orders.php');
    }

    $supplierId = (int) ($_POST['supplier_id'] ?? 0);
    $orderDate = $_POST['order_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $cost = (float) str_replace(',', '.', $_POST['cost'] ?? '0');
    $status = $_POST['status'] ?? 'ordered';
    $notes = trim($_POST['notes'] ?? '');

    if ($supplierId && $description) {
        if (!empty($_POST['id'])) {
            $stmt = db()->prepare('UPDATE purchase_orders SET supplier_id=:sid, order_date=:date, description=:desc, cost=:cost, status=:status, notes=:notes WHERE id=:id');
            $stmt->execute(['sid' => $supplierId, 'date' => $orderDate, 'desc' => $description, 'cost' => $cost, 'status' => $status, 'notes' => $notes, 'id' => (int) $_POST['id']]);
        } else {
            $stmt = db()->prepare('INSERT INTO purchase_orders (supplier_id, order_date, description, cost, status, notes) VALUES (:sid, :date, :desc, :cost, :status, :notes)');
            $stmt->execute(['sid' => $supplierId, 'date' => $orderDate, 'desc' => $description, 'cost' => $cost, 'status' => $status, 'notes' => $notes]);
        }
    }
    redirect(BASE_URL . '/admin/purchase_orders.php');
}

$supplierFilter = (int) ($_GET['supplier_id'] ?? 0);
$sql = 'SELECT po.*, s.name AS supplier_name FROM purchase_orders po JOIN suppliers s ON s.id = po.supplier_id';
$params = [];
if ($supplierFilter) {
    $sql .= ' WHERE po.supplier_id = :sid';
    $params['sid'] = $supplierFilter;
}
$sql .= ' ORDER BY po.order_date DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$purchaseOrders = $stmt->fetchAll();

$suppliers = db()->query('SELECT id, name FROM suppliers ORDER BY name ASC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Achats fournisseurs</h1>
  <button class="btn btn-brand" onclick="openPOModal()"><i class="bi bi-plus-lg"></i> Nouvel achat</button>
</div>

<?php if (empty($suppliers)): ?>
  <div class="alert alert-warning">Ajoute d'abord un <a href="<?= BASE_URL ?>/admin/suppliers.php">fournisseur</a> avant de créer un achat.</div>
<?php endif; ?>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Date</th><th>Fournisseur</th><th>Description</th><th>Coût</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($purchaseOrders as $po): ?>
          <tr>
            <td><?= date('d/m/Y', strtotime($po['order_date'])) ?></td>
            <td><?= e($po['supplier_name']) ?></td>
            <td><?= e($po['description']) ?></td>
            <td><?= format_prix((float) $po['cost']) ?></td>
            <td><span class="badge-status <?= $po['status'] === 'received' ? 'badge-green' : ($po['status'] === 'cancelled' ? 'badge-red' : 'badge-amber') ?>"><?= libelle_statut_achat($po['status']) ?></span></td>
            <td>
              <button class="btn btn-sm btn-outline-brand" onclick='openPOModal(<?= json_encode($po, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cet achat ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $po['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Suppr.</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($purchaseOrders)): ?>
          <tr><td colspan="6" class="text-secondary">Aucun achat enregistré.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="poModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="po_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title" id="poModalTitle">Nouvel achat</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Fournisseur</label>
          <select name="supplier_id" id="po_supplier_id" class="form-select mb-3" required>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="row g-2 mb-3">
            <div class="col"><label class="form-label">Date</label><input type="date" name="order_date" id="po_order_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
            <div class="col"><label class="form-label">Coût <i class="bi bi-currency-euro"></i></label><input type="text" name="cost" id="po_cost" class="form-control"></div>
          </div>
          <label class="form-label">Description</label>
          <input type="text" name="description" id="po_description" class="form-control mb-3" placeholder="Ex: 50 t-shirts blancs" required>
          <label class="form-label">Statut</label>
          <select name="status" id="po_status" class="form-select mb-3">
            <option value="ordered">Commandé</option>
            <option value="received">Reçu</option>
            <option value="cancelled">Annulé</option>
          </select>
          <label class="form-label">Notes</label>
          <textarea name="notes" id="po_notes" class="form-control" rows="2"></textarea>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="submit" class="btn btn-brand w-100">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openPOModal(po) {
  document.getElementById('po_id').value = po ? po.id : '';
  document.getElementById('po_supplier_id').value = po ? po.supplier_id : <?= (int) ($suppliers[0]['id'] ?? 0) ?>;
  document.getElementById('po_order_date').value = po ? po.order_date : '<?= date('Y-m-d') ?>';
  document.getElementById('po_cost').value = po ? po.cost : '';
  document.getElementById('po_description').value = po ? po.description : '';
  document.getElementById('po_status').value = po ? po.status : 'ordered';
  document.getElementById('po_notes').value = po ? po.notes || '' : '';
  document.getElementById('poModalTitle').textContent = po ? 'Modifier l\'achat' : 'Nouvel achat';
  new bootstrap.Modal(document.getElementById('poModal')).show();
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
