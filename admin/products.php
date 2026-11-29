<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Produits — Admin';
$active_nav = 'products';

$products = db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$lowStockThreshold = (int) get_setting('low_stock_threshold', '3');

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h1 class="h3 mb-0">Produits</h1>
  <div class="d-flex gap-2">
    <a href="<?= BASE_URL ?>/admin/export.php?type=products" class="btn btn-outline-brand btn-sm"><i class="bi bi-download"></i> Exporter en CSV</a>
    <a href="<?= BASE_URL ?>/admin/product_form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Nouveau produit</a>
  </div>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Image</th><th>Nom</th><th>Catégories</th><th>Prix</th><th>Coût</th><th>Poids</th><th>Stock (par taille)</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <?php $images = get_product_images($p['id']); $sizes = get_product_sizes($p['id']); $pCats = get_product_categories($p['id']); ?>
          <tr>
            <td>
              <?php if (!empty($images)): ?>
                <img src="<?= e(image_url($images[0]['path'])) ?>" style="width:46px; height:46px; object-fit:cover; border-radius:6px;">
              <?php endif; ?>
            </td>
            <td><?= e($p['name']) ?></td>
            <td>
              <?php if ($pCats): ?>
                <?php foreach ($pCats as $pc): ?>
                  <span class="badge-status badge-gray"><?= e($pc['name']) ?></span>
                <?php endforeach; ?>
              <?php else: ?>
                <span class="text-secondary">—</span>
              <?php endif; ?>
            </td>
            <td><?= format_prix((float) $p['price']) ?></td>
            <td class="text-secondary"><?= format_prix((float) $p['cost_price']) ?></td>
            <td><?= e(format_poids((float) $p['weight_kg'])) ?></td>
            <td>
              <?php foreach ($sizes as $s): ?>
                <span class="badge-status <?= $s['stock'] <= $lowStockThreshold ? 'badge-red' : 'badge-gray' ?>" title="<?= e($s['size']) ?>"><?= e($s['size']) ?>: <?= (int) $s['stock'] ?></span>
              <?php endforeach; ?>
            </td>
            <td><?= $p['active'] ? '<span class="badge-status badge-green">Actif</span>' : '<span class="badge-status badge-gray">Masqué</span>' ?></td>
            <td>
              <a href="<?= BASE_URL ?>/admin/product_form.php?id=<?= (int) $p['id'] ?>" class="text-decoration-none" style="color:var(--zm-orange);">Modifier</a>
              <button type="button" class="btn btn-outline-danger btn-sm zm-delete-product" data-id="<?= (int) $p['id'] ?>" data-name="<?= e($p['name']) ?>" title="Supprimer ce produit"><i class="bi bi-trash"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
          <tr><td colspan="9" class="text-secondary">Aucun produit.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>

<script>
document.querySelectorAll('.zm-delete-product').forEach(btn => {
  btn.addEventListener('click', function () {
    const id = this.dataset.id;
    const name = this.dataset.name;
    if (!confirm('Supprimer le produit « ' + name + '" ?\n\nCette action est irréversible : le produit, ses tailles, ses images et ses catégories seront supprimés.\nLes commandes passées garderont l\'historique des articles (le produit sera dissocié des lignes de commande).')) {
      return;
    }

    const form = new FormData();
    form.append('csrf_token', '<?= e(csrf_token()) ?>');
    form.append('product_id', id);

    fetch('<?= BASE_URL ?>/admin/api/delete_product.php', {
      method: 'POST',
      body: form
    })
      .then(r => r.json())
      .then(data => {
        if (data.ok) {
          this.closest('tr').remove();
        } else {
          alert(data.error || 'Erreur lors de la suppression.');
        }
      })
      .catch(() => alert('Erreur réseau lors de la suppression.'));
  });
});
</script>
