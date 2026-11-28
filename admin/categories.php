<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Catégories — Admin';
$active_nav = 'categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    // Suppression : les liaisons produits partent en CASCADE (product_categories).
    if ($action === 'delete') {
        db()->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        redirect(BASE_URL . '/admin/categories.php?deleted=1');
    }

    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $pdo = db();
        // Slug unique (suffixe -2, -3… en cas de collision, comme pour les produits).
        $baseSlug = slugify($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'categorie';
        $suffix = 1;
        while (true) {
            $check = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug AND id != :id');
            $check->execute(['slug' => $slug, 'id' => (int) ($_POST['id'] ?? 0)]);
            if (!$check->fetch()) break;
            $suffix++;
            $slug = $baseSlug . '-' . $suffix;
        }

        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare('UPDATE categories SET name = :name, slug = :slug WHERE id = :id');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'id' => (int) $_POST['id']]);
        } else {
            $max = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn();
            $stmt = $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (:name, :slug, :sort)');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'sort' => $max + 1]);
        }
    }
    redirect(BASE_URL . '/admin/categories.php');
}

// product_count : nombre total de produits rattachés (actifs + masqués).
$categories = db()->query('SELECT c.*, (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) AS product_count
    FROM categories c
    ORDER BY c.sort_order ASC, c.name ASC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h1 class="h3 mb-0">Catégories</h1>
  <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="openCategoryModal()"><i class="bi bi-plus-lg"></i> Nouvelle catégorie</button>
</div>

<?php if (!empty($_GET['deleted'])): $toasts[] = ['message' => 'Catégorie supprimée.', 'variant' => 'success']; endif; ?>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Nom</th><th>Slug</th><th>Produits rattachés</th><th>Créée le</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td><strong><?= e($c['name']) ?></strong></td>
            <td class="text-secondary"><?= e($c['slug']) ?></td>
            <td>
              <?php if ((int) $c['product_count'] > 0): ?>
                <a href="<?= BASE_URL ?>/admin/products.php" style="color:var(--zm-orange);"><?= (int) $c['product_count'] ?> produit<?= $c['product_count'] > 1 ? 's' : '' ?></a>
              <?php else: ?>
                <span class="text-secondary">Aucun produit</span>
              <?php endif; ?>
            <td class="text-secondary"><?= e(date('d/m/Y', strtotime($c['created_at']))) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-brand" onclick='openCategoryModal(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
              <button type="button" class="btn btn-sm btn-outline-danger" onclick='openDeleteCategoryModal(<?= json_encode(['id' => $c['id'], 'name' => $c['name']], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Suppr.</button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($categories)): ?>
          <tr><td colspan="5" class="text-secondary">Aucune catégorie. Crée-en une : Hommes, Femmes, Colliers, Bonnets…</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="c_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title" id="categoryModalTitle">Nouvelle catégorie</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Nom</label>
          <input type="text" name="name" id="c_name" class="form-control" required placeholder="Ex. Hommes, Colliers…">
          <div class="form-text">Le slug (URL) est généré automatiquement à partir du nom.</div>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="submit" class="btn btn-brand w-100">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delc_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title">Supprimer cette catégorie ?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
            <div>
              <strong>Action irréversible</strong><br>
              <small>La catégorie sera supprimée définitivement.</small>
            </div>
          </div>
          <label class="form-label fw-bold">Catégorie à supprimer</label>
          <div class="p-2 mb-3" style="background:rgba(255,255,255,0.05); border-radius:6px;">
            <strong id="delc_name_display"></strong>
          </div>
          <small class="text-secondary">Les produits rattachés resteront en ligne, simplement sans cette catégorie.</small>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Supprimer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openCategoryModal(c) {
  document.getElementById('c_id').value = c ? c.id : '';
  document.getElementById('c_name').value = c ? c.name : '';
  document.getElementById('categoryModalTitle').textContent = c ? 'Modifier la catégorie' : 'Nouvelle catégorie';
  new bootstrap.Modal(document.getElementById('categoryModal')).show();
}

function openDeleteCategoryModal(c) {
  document.getElementById('delc_id').value = c.id;
  document.getElementById('delc_name_display').textContent = c.name;
  new bootstrap.Modal(document.getElementById('deleteCategoryModal')).show();
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>