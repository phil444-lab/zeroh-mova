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
      <thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Inscrit le</th><th>Commandes</th><th>Total dépensé</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['email']) ?></td>
            <td><?= e($c['phone']) ?></td>
            <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
            <td><?= (int) $c['orders_count'] ?></td>
            <td><?= format_prix((float) $c['total_spent']) ?></td>
            <td class="text-end">
              <button type="button" class="btn btn-sm btn-outline-danger"
                      onclick='openDeleteCustomerModal(<?= json_encode([
                        'id' => $c['id'],
                        'name' => $c['name'],
                        'email' => $c['email'],
                        'orders_count' => $c['orders_count']
                      ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                      title="Supprimer ce client">
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($customers)): ?>
          <tr><td colspan="7" class="text-secondary">Aucun compte client.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="deleteCustomerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form id="deleteCustomerForm" method="post" action="<?= BASE_URL ?>/admin/api/delete_customer.php">
        <?= csrf_field() ?>
        <input type="hidden" name="customer_id" id="dc_id">

        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title">Supprimer ce compte ?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
            <div>
              <strong>Action irréversible</strong><br>
              <small>Le compte client sera supprimé définitivement.</small>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Client à supprimer</label>
            <div class="p-3" style="background:rgba(255,255,255,0.05); border-radius:6px;">
              <div class="mb-2">
                <strong id="dc_name_display"></strong><br>
                <small class="text-secondary" id="dc_email_display"></small>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label text-secondary small">Ce qui sera supprimé :</label>
            <ul class="small mb-0">
              <li>✓ Compte client (identifiants, mot de passe, coordonnées)</li>
              <li>✓ Commandes en cours (en attente de paiement, non payées)</li>
              <li>✗ Commandes payées (conservées pour l'historique avec les infos du client)</li>
            </ul>
          </div>

          <div class="mb-3">
            <label class="form-label">Confirmer le nom du client pour supprimer</label>
            <input type="text" id="dc_confirm" class="form-control form-control-sm" placeholder="Tapez le nom du client">
            <small class="text-secondary">Saisir : <strong id="dc_name_confirm"></strong></small>
          </div>
        </div>

        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" id="deleteCustomerBtn" class="btn btn-danger btn-sm" disabled>
            <i class="bi bi-trash"></i> Supprimer définitivement
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openDeleteCustomerModal(customer) {
  document.getElementById('dc_id').value = customer.id;
  document.getElementById('dc_name_display').textContent = customer.name;
  document.getElementById('dc_email_display').textContent = customer.email;
  document.getElementById('dc_name_confirm').textContent = customer.name;
  document.getElementById('dc_confirm').value = '';
  document.getElementById('deleteCustomerBtn').disabled = true;

  // Vérifier la confirmation au fur et à mesure
  document.getElementById('dc_confirm').addEventListener('input', function() {
    document.getElementById('deleteCustomerBtn').disabled = this.value.trim() !== customer.name;
  });

  const modal = new bootstrap.Modal(document.getElementById('deleteCustomerModal'));
  modal.show();
}

// Gérer la soumission du formulaire
document.getElementById('deleteCustomerForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();

  const btn = document.getElementById('deleteCustomerBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Suppression...';

  try {
    const response = await fetch(this.action, {
      method: 'POST',
      body: new FormData(this)
    });
    const data = await response.json();

    if (data.ok) {
      // Fermer le modal et recharger
      bootstrap.Modal.getInstance(document.getElementById('deleteCustomerModal')).hide();

      // Afficher un message de succès
      const alert = document.createElement('div');
      alert.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3';
      alert.style.zIndex = '9999';
      alert.innerHTML = `
        <strong>✓ Succès</strong> Client supprimé avec succès.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      `;
      document.body.appendChild(alert);

      // Recharger après 1 seconde
      setTimeout(() => location.reload(), 1000);
    } else {
      alert('Erreur : ' + (data.error || 'Impossible de supprimer le client'));
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-trash"></i> Supprimer définitivement';
    }
  } catch (err) {
    console.error(err);
    alert('Erreur réseau');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-trash"></i> Supprimer définitivement';
  }
});
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
