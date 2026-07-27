<?php
require_once __DIR__ . '/includes/auth.php';
$titre_page = 'Produits — Admin';
$active_nav = 'products';

$products = db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
  <h1 style="margin:0;">Produits</h1>
  <a href="<?= BASE_URL ?>/admin/product_form.php" class="btn">+ Nouveau produit</a>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Image</th><th>Nom</th><th>Prix</th><th>Statut</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($products as $p): ?>
        <?php $images = get_product_images($p['id']); ?>
        <tr>
          <td>
            <?php if (!empty($images)): ?>
              <img src="<?= BASE_URL . '/' . e($images[0]['path']) ?>" style="width:50px; height:50px; object-fit:cover; border-radius:4px;">
            <?php endif; ?>
          </td>
          <td><?= e($p['name']) ?></td>
          <td><?= format_prix((float) $p['price']) ?></td>
          <td><?= $p['active'] ? '<span class="badge badge-green">Actif</span>' : '<span class="badge badge-gray">Masqué</span>' ?></td>
          <td>
            <a href="<?= BASE_URL ?>/admin/product_form.php?id=<?= (int) $p['id'] ?>" style="color:var(--orange);">Modifier</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
        <tr><td colspan="5">Aucun produit.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
