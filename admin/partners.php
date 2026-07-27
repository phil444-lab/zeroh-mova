<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Partenaires — Admin';
$active_nav = 'partners';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        db()->prepare('DELETE FROM partners WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        redirect(BASE_URL . '/admin/partners.php');
    }

    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'autre';
    $contactName = trim($_POST['contact_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $commission = $_POST['commission_rate'] !== '' ? (float) str_replace(',', '.', $_POST['commission_rate']) : null;
    $status = $_POST['status'] ?? 'actif';
    $notes = trim($_POST['notes'] ?? '');

    if ($name) {
        if (!empty($_POST['id'])) {
            $stmt = db()->prepare('UPDATE partners SET name=:name, type=:type, contact_name=:contact_name, email=:email, phone=:phone, commission_rate=:commission, status=:status, notes=:notes WHERE id=:id');
            $stmt->execute(['name' => $name, 'type' => $type, 'contact_name' => $contactName, 'email' => $email, 'phone' => $phone, 'commission' => $commission, 'status' => $status, 'notes' => $notes, 'id' => (int) $_POST['id']]);
        } else {
            $stmt = db()->prepare('INSERT INTO partners (name, type, contact_name, email, phone, commission_rate, status, notes) VALUES (:name, :type, :contact_name, :email, :phone, :commission, :status, :notes)');
            $stmt->execute(['name' => $name, 'type' => $type, 'contact_name' => $contactName, 'email' => $email, 'phone' => $phone, 'commission' => $commission, 'status' => $status, 'notes' => $notes]);
        }
    }
    redirect(BASE_URL . '/admin/partners.php');
}

$partners = db()->query('SELECT * FROM partners ORDER BY name ASC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Partenaires</h1>
  <button class="btn btn-brand" onclick="openPartnerModal()"><i class="bi bi-plus-lg"></i> Nouveau partenaire</button>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Nom</th><th>Type</th><th>Contact</th><th>Commission</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($partners as $p): ?>
          <tr>
            <td><strong><?= e($p['name']) ?></strong></td>
            <td><?= libelle_type_partenaire($p['type']) ?></td>
            <td><?= e($p['email']) ?> <?= $p['phone'] ? '· ' . e($p['phone']) : '' ?></td>
            <td><?= $p['commission_rate'] !== null ? number_format((float) $p['commission_rate'], 1) . ' %' : '—' ?></td>
            <td><span class="badge-status <?= $p['status'] === 'actif' ? 'badge-green' : 'badge-gray' ?>"><?= ucfirst($p['status']) ?></span></td>
            <td>
              <button class="btn btn-sm btn-outline-brand" onclick='openPartnerModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce partenaire ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Suppr.</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($partners)): ?>
          <tr><td colspan="6" class="text-secondary">Aucun partenaire.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="partnerModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="p_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title" id="partnerModalTitle">Nouveau partenaire</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Nom</label>
          <input type="text" name="name" id="p_name" class="form-control mb-3" required>
          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label">Type</label>
              <select name="type" id="p_type" class="form-select">
                <option value="influenceur">Influenceur</option>
                <option value="revendeur">Revendeur</option>
                <option value="collab">Collaboration</option>
                <option value="autre">Autre</option>
              </select>
            </div>
            <div class="col">
              <label class="form-label">Statut</label>
              <select name="status" id="p_status" class="form-select">
                <option value="actif">Actif</option>
                <option value="inactif">Inactif</option>
              </select>
            </div>
          </div>
          <label class="form-label">Nom du contact</label>
          <input type="text" name="contact_name" id="p_contact_name" class="form-control mb-3">
          <div class="row g-2 mb-3">
            <div class="col"><label class="form-label">Email</label><input type="email" name="email" id="p_email" class="form-control"></div>
            <div class="col"><label class="form-label">Téléphone</label><input type="text" name="phone" id="p_phone" class="form-control"></div>
          </div>
          <label class="form-label">Commission (%)</label>
          <input type="text" name="commission_rate" id="p_commission" class="form-control mb-3" placeholder="Ex: 10">
          <label class="form-label">Notes</label>
          <textarea name="notes" id="p_notes" class="form-control" rows="3"></textarea>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="submit" class="btn btn-brand w-100">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openPartnerModal(p) {
  document.getElementById('p_id').value = p ? p.id : '';
  document.getElementById('p_name').value = p ? p.name : '';
  document.getElementById('p_type').value = p ? p.type : 'autre';
  document.getElementById('p_status').value = p ? p.status : 'actif';
  document.getElementById('p_contact_name').value = p ? p.contact_name || '' : '';
  document.getElementById('p_email').value = p ? p.email || '' : '';
  document.getElementById('p_phone').value = p ? p.phone || '' : '';
  document.getElementById('p_commission').value = p ? (p.commission_rate || '') : '';
  document.getElementById('p_notes').value = p ? p.notes || '' : '';
  document.getElementById('partnerModalTitle').textContent = p ? 'Modifier le partenaire' : 'Nouveau partenaire';
  new bootstrap.Modal(document.getElementById('partnerModal')).show();
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
