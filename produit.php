<?php
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$product = $slug ? get_product_by_slug($slug) : null;

if (!$product) {
    http_response_code(404);
    $titre_page = 'Produit introuvable — ' . SITE_NOM;
    require __DIR__ . '/includes/site-header.php';
    echo '<div class="container section"><p>Ce produit n\'existe pas ou n\'est plus disponible.</p><a href="' . BASE_URL . '/boutique.php" class="btn">Retour à la boutique</a></div>';
    require __DIR__ . '/includes/site-footer.php';
    exit;
}

$titre_page = e($product['name']) . ' — ' . SITE_NOM;
$images = get_product_images($product['id']);
$sizes = get_product_sizes($product['id']);
require __DIR__ . '/includes/site-header.php';
?>

<div class="container">
  <div class="product-detail">
    <div class="product-gallery">
      <?php foreach ($images as $img): ?>
        <img src="<?= BASE_URL . '/' . e($img['path']) ?>" alt="<?= e($product['name']) ?>">
      <?php endforeach; ?>
    </div>
    <div class="product-info" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>">
      <h1><?= e($product['name']) ?></h1>
      <span class="price"><?= format_prix((float) $product['price']) ?></span>
      <p><?= nl2br(e($product['description'])) ?></p>

      <label>Taille</label>
      <div class="size-row" style="margin-bottom:20px;">
        <?php foreach ($sizes as $s): ?>
          <button type="button" class="size-btn" data-size="<?= e($s['size']) ?>" <?= $s['stock'] <= 0 ? 'disabled' : '' ?>><?= e($s['size']) ?></button>
        <?php endforeach; ?>
      </div>

      <button type="button" class="btn btn-block" data-add-btn disabled>Ajouter au panier</button>
      <div class="mini-msg" style="margin-top:10px; font-size:0.9rem;"></div>

      <p style="margin-top:30px; font-size:0.85rem;">
        <a href="<?= BASE_URL ?>/panier.php" class="btn-outline btn" style="padding:10px 20px;">Voir mon panier →</a>
      </p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
