<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Boutique — ' . SITE_NOM;
$products = get_products();
require __DIR__ . '/includes/site-header.php';
?>

<section class="zm-section" style="padding-top:60px;">
  <div class="container">
    <p class="zm-breadcrumb">
      <a href="<?= BASE_URL ?>/index.php">Accueil</a>
      <span class="sep">/</span>
      <span class="current">Boutique</span>
    </p>
    <h1 class="zm-section-title" data-aos="fade-up">La boutique</h1>
    <div class="row g-4">
      <?php foreach ($products as $i => $product): ?>
        <?php
          $images = get_product_images($product['id']);
          $sizes = get_product_sizes($product['id']);
          $img = $images[0]['path'] ?? null;
          $imgAlt = $images[1]['path'] ?? null;
        ?>
        <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $i * 50 ?>">
          <div class="zm-card" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>">
            <a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="zm-thumb">
              <?php if ($img): ?>
                <img class="thumb-main" src="<?= BASE_URL . '/' . e($img) ?>" alt="<?= e($product['name']) ?>">
              <?php endif; ?>
              <?php if ($imgAlt): ?>
                <img class="thumb-alt" src="<?= BASE_URL . '/' . e($imgAlt) ?>" alt="<?= e($product['name']) ?>">
              <?php endif; ?>
            </a>
            <div class="card-body">
              <h3 class="h6 mb-1"><a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="text-white text-decoration-none"><?= e($product['name']) ?></a></h3>
              <p class="small text-secondary mb-1"><?= e($product['description']) ?></p>
              <span class="zm-price"><?= format_prix((float) $product['price']) ?></span>
              <div class="size-row">
                <?php foreach ($sizes as $s): ?>
                  <button type="button" class="size-btn" data-size="<?= e($s['size']) ?>" <?= $s['stock'] <= 0 ? 'disabled' : '' ?>><?= e($s['size']) ?></button>
                <?php endforeach; ?>
              </div>
              <button type="button" class="btn btn-brand btn-sm w-100" data-add-btn disabled>Ajouter au panier</button>
              <div class="mini-msg"></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
