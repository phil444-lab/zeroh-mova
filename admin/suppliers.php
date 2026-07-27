<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Fournisseurs — Admin';
$active_nav = 'suppliers';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        db()->prepare('DELETE FROM suppliers WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        redirect(BASE_URL . '/admin/suppliers.php');
    }

    $name = trim($_POST['name'] ?? '');
    $contactName = trim($_POST['contact_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($name) {
        if (!empty($_POST['id'])) {
            $stmt = db()->prepare('UPDATE suppliers SET name=:name, contact_name=:contact_name, email=:email, phone=:phone, address=:address, notes=:notes WHERE id=:id');
            $stmt->execute(['name' => $name, 'contact_name' => $contactName, 'email' => $email, 'phone' => $phone, 'address' => $address, 'notes' => $notes, 'id' => (int) $_POST['id']]);
        } else {
            $stmt = db()->prepare('INSERT INTO suppliers (name, contact_name, email, phone, address, notes) VALUES (:name, :contact_name, :email, :phone, :address, :notes)');
            $stmt->execute(['name' => $name, 'contact_name' => $contactName, 'email' => $email, 'phone' => $phone, 'address' => $address, 'notes' => $notes]);
        }
    }
    redirect(BASE_URL . '/admin/suppliers.php');
}

$suppliers = db()->query('SELECT s.*, (SELECT COUNT(*) FROM purchase_orders po WHERE po.supplier_id = s.id) AS orders_count,
    (SELECT COALESCE(SUM(cost),0) FROM purchase_orders po WHERE po.supplier_id = s.id AND po.status != "cancelled") AS total_spent
    FROM suppliers s ORDER BY s.name ASC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Fournisseurs</h1>
  <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#supplierModal" onclick="openSupplierModal()"><i class="bi bi-plus-lg"></i> Nouveau fournisseur</button>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Nom</th><th>Contact</th><th>Email</th><th>Téléphone</th><th>Achats</th><th>Total dépensé</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($suppliers as $s): ?>
          <tr>
            <td><strong><?= e($s['name']) ?></strong></td>
            <td><?= e($s['contact_name']) ?></td>
            <td><?= e($s['email']) ?></td>
            <td><?= e($s['phone']) ?></td>
            <td><a href="<?= BASE_URL ?>/admin/purchase_orders.php?supplier_id=<?= (int) $s['id'] ?>" style="color:var(--zm-orange);"><?= (int) $s['orders_count'] ?></a></td>
            <td><?= format_prix((float) $s['total_spent']) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-brand" onclick='openSupplierModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce fournisseur ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Suppr.</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($suppliers)): ?>
          <tr><td colspan="7" class="text-secondary">Aucun fournisseur.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="supplierModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="s_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title" id="supplierModalTitle">Nouveau fournisseur</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Nom</label>
          <input type="text" name="name" id="s_name" class="form-control mb-3" required>
          <label class="form-label">Nom du contact</label>
          <input type="text" name="contact_name" id="s_contact_name" class="form-control mb-3">
          <div class="row g-2 mb-3">
            <div class="col"><label class="form-label">Email</label><input type="email" name="email" id="s_email" class="form-control"></div>
            <div class="col"><label class="form-label">Téléphone</label><input type="text" name="phone" id="s_phone" class="form-control"></div>
          </div>
          <label class="form-label">Adresse</label>
          <input type="text" name="address" id="s_address" class="form-control mb-3">
          <label class="form-label">Notes</label>
          <textarea name="notes" id="s_notes" class="form-control" rows="3"></textarea>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="submit" class="btn btn-brand w-100">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openSupplierModal(s) {
  document.getElementById('s_id').value = s ? s.id : '';
  document.getElementById('s_name').value = s ? s.name : '';
  document.getElementById('s_contact_name').value = s ? s.contact_name || '' : '';
  document.getElementById('s_email').value = s ? s.email || '' : '';
  document.getElementById('s_phone').value = s ? s.phone || '' : '';
  document.getElementById('s_address').value = s ? s.address || '' : '';
  document.getElementById('s_notes').value = s ? s.notes || '' : '';
  document.getElementById('supplierModalTitle').textContent = s ? 'Modifier le fournisseur' : 'Nouveau fournisseur';
  new bootstrap.Modal(document.getElementById('supplierModal')).show();
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
