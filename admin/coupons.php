<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Codes promo — Admin';
$active_nav = 'coupons';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        db()->prepare('DELETE FROM coupons WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        redirect(BASE_URL . '/admin/coupons.php');
    }

    $code = strtoupper(trim($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'percent';
    $value = (float) str_replace(',', '.', $_POST['value'] ?? '0');
    $active = isset($_POST['active']) ? 1 : 0;
    $usageLimit = $_POST['usage_limit'] !== '' ? (int) $_POST['usage_limit'] : null;
    $expiresAt = $_POST['expires_at'] !== '' ? $_POST['expires_at'] : null;
    $categoryId = $_POST['category_id'] !== '' ? (int) $_POST['category_id'] : null;

    if ($code && $value > 0) {
        if (!empty($_POST['id'])) {
            $stmt = db()->prepare('UPDATE coupons SET code=:code, type=:type, value=:value, active=:active, usage_limit=:limit, expires_at=:expires, category_id=:category_id WHERE id=:id');
            $stmt->execute(['code' => $code, 'type' => $type, 'value' => $value, 'active' => $active, 'limit' => $usageLimit, 'expires' => $expiresAt, 'category_id' => $categoryId, 'id' => (int) $_POST['id']]);
        } else {
            $stmt = db()->prepare('INSERT INTO coupons (code, type, value, active, usage_limit, expires_at, category_id) VALUES (:code, :type, :value, :active, :limit, :expires, :category_id)');
            try {
                $stmt->execute(['code' => $code, 'type' => $type, 'value' => $value, 'active' => $active, 'limit' => $usageLimit, 'expires' => $expiresAt, 'category_id' => $categoryId]);
            } catch (PDOException $e) {
                $_SESSION['coupon_admin_error'] = 'Ce code existe déjà.';
            }
        }
    }
    redirect(BASE_URL . '/admin/coupons.php');
}

$error = $_SESSION['coupon_admin_error'] ?? null;
unset($_SESSION['coupon_admin_error']);

$coupons = db()->query('SELECT * FROM coupons ORDER BY created_at DESC')->fetchAll();
$categories = db()->query('SELECT * FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Codes promo</h1>
  <button class="btn btn-brand" onclick="openCouponModal()"><i class="bi bi-plus-lg"></i> Nouveau code</button>
</div>

<?php if ($error): $toasts[] = ['message' => e($error), 'variant' => 'danger', 'delay' => 6000]; endif; ?>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Code</th><th>Catégorie</th><th>Réduction</th><th>Utilisation</th><th>Expire le</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($coupons as $c): ?>
          <tr>
            <td><strong><?= e($c['code']) ?></strong></td>
            <td><?= $c['category_id'] !== null ? e(nom_categorie_par_id((int) $c['category_id']) ?? '—') : 'Toutes' ?></td>
            <td><?= $c['type'] === 'percent' ? number_format((float) $c['value'], 0) . ' %' : format_prix((float) $c['value']) ?></td>
            <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] !== null ? ' / ' . (int) $c['usage_limit'] : '' ?></td>
            <td><?= $c['expires_at'] ? date('d/m/Y', strtotime($c['expires_at'])) : '—' ?></td>
            <td><span class="badge-status <?= $c['active'] ? 'badge-green' : 'badge-gray' ?>"><?= $c['active'] ? 'Actif' : 'Inactif' ?></span></td>
            <td>
              <button class="btn btn-sm btn-outline-brand" onclick='openCouponModal(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce code ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Suppr.</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($coupons)): ?>
          <tr><td colspan="7" class="text-secondary">Aucun code promo.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="couponModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="c_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title" id="couponModalTitle">Nouveau code promo</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Code</label>
          <input type="text" name="code" id="c_code" class="form-control mb-3 text-uppercase" placeholder="ZEROH10" required>
          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label">Type</label>
              <select name="type" id="c_type" class="form-select">
                <option value="percent">Pourcentage (%)</option>
                <option value="fixed">Montant fixe <i class="bi bi-currency-euro"></i></option>
              </select>
            </div>
            <div class="col">
              <label class="form-label">Valeur</label>
              <input type="text" name="value" id="c_value" class="form-control" required>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label">Catégorie</label>
              <select name="category_id" id="c_category_id" class="form-select">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-text mt-1 mb-0">Vide = le code s'applique à tous les articles.</p>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col"><label class="form-label">Limite d'utilisation</label><input type="number" name="usage_limit" id="c_usage_limit" class="form-control" placeholder="Illimité"></div>
            <div class="col"><label class="form-label">Expire le</label><input type="date" name="expires_at" id="c_expires_at" class="form-control"></div>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="active" id="c_active" checked>
            <label class="form-check-label" for="c_active">Actif</label>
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
function openCouponModal(c) {
  document.getElementById('c_id').value = c ? c.id : '';
  document.getElementById('c_code').value = c ? c.code : '';
  document.getElementById('c_type').value = c ? c.type : 'percent';
  document.getElementById('c_value').value = c ? c.value : '';
  document.getElementById('c_category_id').value = c ? (c.category_id || '') : '';
  document.getElementById('c_usage_limit').value = c ? (c.usage_limit || '') : '';
  document.getElementById('c_expires_at').value = c ? (c.expires_at || '') : '';
  document.getElementById('c_active').checked = c ? !!parseInt(c.active) : true;
  document.getElementById('couponModalTitle').textContent = c ? 'Modifier le code' : 'Nouveau code promo';
  new bootstrap.Modal(document.getElementById('couponModal')).show();
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
