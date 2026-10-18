<?php
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$product = $slug ? get_product_by_slug($slug) : null;

if (!$product) {
    http_response_code(404);
    $titre_page = 'Produit introuvable — ' . SITE_NOM;
    require __DIR__ . '/includes/site-header.php';
    echo '<div class="container zm-section text-center"><p>Ce produit n\'existe pas ou n\'est plus disponible.</p><a href="' . BASE_URL . '/boutique.php" class="btn btn-brand">Retour à la boutique</a></div>';
    require __DIR__ . '/includes/site-footer.php';
    exit;
}

$titre_page = e($product['name']) . ' — ' . SITE_NOM;
$images = get_product_images($product['id']);
$sizes = get_product_sizes($product['id']);
require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <p class="zm-breadcrumb">
    <a href="<?= BASE_URL ?>/index.php">Accueil</a>
    <span class="sep">/</span>
    <a href="<?= BASE_URL ?>/boutique.php">Boutique</a>
    <span class="sep">/</span>
    <span class="current"><?= e($product['name']) ?></span>
  </p>
  <div class="row g-5">
    <div class="col-lg-6 zm-gallery" data-aos="fade-right" data-pdp-gallery>
      <?php foreach ($images as $img): ?>
        <!-- Seule la première photo est chargée en priorité (c'est celle
             visible sans défiler) ; les suivantes attendent d'approcher de
             l'écran, pour que la fiche s'affiche immédiatement.
             data-lightbox="pdp" : clic sur l'image = ouverture dans la
             visionneuse plein écran (voir main.js, module LIGHTBOX) ;
             toutes les images de la fiche forment une série navigable. -->
        <img src="<?= BASE_URL . '/' . e($img['path']) ?>" alt="<?= e($product['name']) ?>"
             data-lightbox="pdp" role="button" tabindex="0"
             aria-label="Agrandir l'image <?= e($product['name']) ?>"
             decoding="async" <?= $loop_index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
      <?php endforeach; ?>
    </div>
    <div class="col-lg-6" data-aos="fade-left" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>" data-pdp-details>
      <h1 class="display-5"><?= e($product['name']) ?></h1>
      <span class="zm-price fs-3 d-block mb-3"><?= format_prix((float) $product['price']) ?></span>
      <p class="text-secondary"><?= nl2br(e($product['description'])) ?></p>

      <label class="form-label mt-4">Taille</label>
      <div class="size-row mb-4">
        <?php foreach ($sizes as $s): ?>
          <button type="button" class="size-btn" data-size="<?= e($s['size']) ?>" <?= $s['stock'] <= 0 ? 'disabled' : '' ?>><?= e($s['size']) ?></button>
        <?php endforeach; ?>
      </div>

      <label class="form-label">Quantité</label>
      <div class="zm-pdp-qty mb-4" data-pdp-qty>
        <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-pdp-step="-1" aria-label="Diminuer la quantité"><i class="bi bi-dash"></i></button>
        <span class="zm-qty-value fw-bold" data-pdp-qty-value>1</span>
        <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-pdp-step="1" aria-label="Augmenter la quantité"><i class="bi bi-plus"></i></button>
      </div>

      <button type="button" class="btn btn-brand btn-lg w-100" data-add-btn disabled>Ajouter au panier</button>

      <p class="mt-4 d-lg-none">
        <a href="<?= BASE_URL ?>/panier.php" class="btn btn-brand-outline">Voir mon panier <i class="bi bi-arrow-right ms-1"></i></a>
      </p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
