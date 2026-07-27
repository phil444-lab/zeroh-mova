<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Boutique — ' . SITE_NOM;
$products = get_products();
require __DIR__ . '/includes/site-header.php';
?>

<section class="section">
  <div class="container">
    <h1 class="section-title">La boutique</h1>
    <div class="product-grid">
      <?php foreach ($products as $product): ?>
        <?php
          $images = get_product_images($product['id']);
          $sizes = get_product_sizes($product['id']);
          $img = $images[0]['path'] ?? null;
          $imgAlt = $images[1]['path'] ?? null;
        ?>
        <div class="product-card" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>">
          <a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="thumb">
            <?php if ($img): ?>
              <img class="thumb-main" src="<?= BASE_URL . '/' . e($img) ?>" alt="<?= e($product['name']) ?>">
            <?php endif; ?>
            <?php if ($imgAlt): ?>
              <img class="thumb-alt" src="<?= BASE_URL . '/' . e($imgAlt) ?>" alt="<?= e($product['name']) ?>">
            <?php endif; ?>
          </a>
          <div class="body">
            <h3><a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>"><?= e($product['name']) ?></a></h3>
            <p style="margin:0; font-size:0.85rem;"><?= e($product['description']) ?></p>
            <span class="price"><?= format_prix((float) $product['price']) ?></span>
            <div class="size-row">
              <?php foreach ($sizes as $s): ?>
                <button type="button" class="size-btn" data-size="<?= e($s['size']) ?>" <?= $s['stock'] <= 0 ? 'disabled' : '' ?>><?= e($s['size']) ?></button>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-block btn-sm" data-add-btn disabled>Ajouter au panier</button>
            <div class="mini-msg"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
