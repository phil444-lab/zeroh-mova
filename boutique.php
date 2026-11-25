<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Boutique — ' . SITE_NOM;

$categorySlug = trim((string) ($_GET['categorie'] ?? ''));

// Catégories pour les boutons-filtres de la boutique (tolérant si la table n'existe pas encore)
try { $boutique_categories = get_categories(); } catch (Throwable $e) { $boutique_categories = []; }

// Catégorie affichée : celle de l'URL, sinon « Hommes » par défaut (repli : 1re catégorie, sinon tout afficher).
$currentCategory = $categorySlug !== '' ? get_category_by_slug($categorySlug) : null;
if (!$currentCategory) {
    $currentCategory = get_category_by_slug('hommes') ?? ($boutique_categories[0] ?? null);
}

$products = get_products(true, $currentCategory['id'] ?? null); // tri : prix croissant
require __DIR__ . '/includes/site-header.php';
?>

<section class="zm-section" style="padding-top:60px;">
  <div class="container">
    <?php if ($boutique_categories): ?>
      <div class="zm-cat-filters" data-aos="fade-up">
        <?php foreach ($boutique_categories as $cat): ?>
          <a class="zm-cat-filter<?= ((int) ($currentCategory['id'] ?? 0)) === (int) $cat['id'] ? ' active' : '' ?>" href="<?= BASE_URL ?>/boutique.php?categorie=<?= urlencode($cat['slug']) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (empty($products)): ?>
      <p class="text-center text-secondary">Aucun produit<?= $currentCategory ? ' dans cette catégorie' : '' ?> pour le moment.</p>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($products as $i => $product): ?>
        <?php
          $images = get_product_images($product['id']);
          $sizes = get_product_sizes($product['id']);
          $img = $images[0]['path'] ?? null;
          $imgAlt = $images[1]['path'] ?? null;
        ?>
        <div class="col-sm-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $i * 50 ?>">
          <div class="zm-card" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>">
            <a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="zm-thumb">
              <?php if ($img): ?>
                <img class="thumb-main" src="<?= BASE_URL . '/' . e($img) ?>" alt="<?= e($product['name']) ?>"
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
              <?php endif; ?>
              <?php if ($img): ?>
                <!-- Au survol : si l'article n'a qu'une seule image, on la réaffiche
                     (évite le fond noir quand il n'y a pas de deuxième photo). -->
                <img class="thumb-alt" src="<?= BASE_URL . '/' . e($imgAlt ?? $img) ?>" alt="<?= e($product['name']) ?>"
                     loading="lazy" decoding="async">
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
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
