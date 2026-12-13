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

// Bande défilante précommande : affichée uniquement pour la catégorie « I FEEL THE ZEROH ».
$showPreorderBanner = ($currentCategory['slug'] ?? '') === 'i-feel-the-zeroh';

$products = get_products(true, $currentCategory['id'] ?? null); // tri : prix croissant

// Pré-chargement en une seule requête de toutes les images et tailles des produits
// (évite les requêtes N+1 dans la boucle ci-dessous).
$productIds = array_map(fn($p) => (int) $p['id'], $products);
$allImages = [];
$allSizes = [];
if (!empty($productIds)) {
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id IN ($placeholders) ORDER BY sort_order ASC");
    $stmt->execute($productIds);
    foreach ($stmt->fetchAll() as $img) {
        $allImages[$img['product_id']][] = $img;
    }
    $stmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id IN ($placeholders) ORDER BY FIELD(size,'XS','S','M','L','XL','2XL')");
    $stmt->execute($productIds);
    foreach ($stmt->fetchAll() as $s) {
        $allSizes[$s['product_id']][] = $s;
    }
}

// Masquer la bande précommande si tous les articles de la catégorie sont épuisés.
if ($showPreorderBanner && !empty($products)) {
    $categorieEpuisee = true;
    foreach ($products as $p) {
        if (!zm_produit_epuise($allSizes[(int) $p['id']] ?? [])) {
            $categorieEpuisee = false;
            break; // au moins un article dispo : on garde la bande
        }
    }
    $showPreorderBanner = !$categorieEpuisee;
}

require __DIR__ . '/includes/site-header.php';
?>

<?php if ($showPreorderBanner): ?>
    <?php $textePrecommande = t('boutique.precommande_banniere'); ?>
  <div class="zm-preorder-marquee">
    <div class="zm-marquee-track">
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= $textePrecommande ?></span>
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= $textePrecommande ?></span>
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= $textePrecommande ?></span>
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= $textePrecommande ?></span>
    </div>
  </div>
<?php endif; ?>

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
      <p class="text-center text-secondary"><?= sprintf(t('boutique.aucun_produit'), $currentCategory ? t('boutique.aucun_produit_categorie') : '') ?></p>
    <?php endif; ?>

    <div class="row g-5 justify-content-center">
      <?php foreach ($products as $i => $product): ?>
        <?php
          $images = $allImages[(int) $product['id']] ?? [];
          $sizes = $allSizes[(int) $product['id']] ?? [];
          // Stock à zéro sur toutes les tailles : bouton « Épuisé ».
          $estEpuise = zm_produit_epuise($sizes);
          $img = $images[0]['path'] ?? null;
          $imgAlt = $images[1]['path'] ?? null;
          $isMovaCap = str_contains((string)($product['slug'] ?? ''), 'mova-cap');
        ?>
        <div class="col-12 col-sm-6 col-lg-4 col-xl-4" data-aos="fade-up">
          <div class="zm-card" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>" <?= $isMovaCap ? 'data-is-movcap="1"' : '' ?>>
            <a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="zm-thumb">
              <?php if ($img): ?>
                <img class="thumb-main" src="<?= e(image_url($img)) ?>"
                     srcset="<?= e(image_url($img)) ?> 400w, <?= e(image_url($img)) ?> 800w"
                     sizes="(max-width: 576px) 100vw, 33vw"
                     alt="<?= e($product['name']) ?>" width="400" height="400"
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
              <?php endif; ?>
              <?php if ($img): ?>
                <!-- Au survol : si l'article n'a qu'une seule image, on la réaffiche
                     (évite le fond noir quand il n'y a pas de deuxième photo). -->
                <img class="thumb-alt" src="<?= e(image_url($imgAlt ?? $img)) ?>"
                     srcset="<?= e(image_url($imgAlt ?? $img)) ?> 400w, <?= e(image_url($imgAlt ?? $img)) ?> 800w"
                     sizes="(max-width: 576px) 100vw, 33vw"
                     alt="<?= e($product['name']) ?>" width="400" height="400"
                     loading="lazy" decoding="async">
              <?php endif; ?>
            </a>
            <div class="card-body">
              <h3 class="zm-card-title"><a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="text-white text-decoration-none"><?= e($product['name']) ?></a></h3>
              <p class="zm-card-desc"><?= e(zm_product_description($product)) ?></p>
              <span class="zm-price"><?= format_prix((float) $product['price']) ?></span>
              <?php
              $isSleeve = str_contains((string)($product['slug'] ?? ''), 'sleeve');
              $slugLower = strtolower((string)($product['slug'] ?? ''));
              $nameLower = strtolower((string)($product['name'] ?? ''));
              if (str_contains($slugLower, 'black') || str_contains($nameLower, 'noir')) {
                  $productColor = 'black';
              } elseif (str_contains($slugLower, 'red') || str_contains($nameLower, 'rouge')) {
                  $productColor = 'red';
              } elseif (str_contains($slugLower, 'pink') || str_contains($nameLower, 'rose')) {
                  $productColor = 'pink';
              } else {
                  $productColor = 'other';
              }
              $lateDecemberSizes = [];
                            if ($isSleeve) {
                  switch ($productColor) {
                      case 'black': $lateDecemberSizes = ['S', 'L', 'M']; break;
                      case 'red':   $lateDecemberSizes = ['S', 'M']; break;
                      case 'pink':  $lateDecemberSizes = ['S', 'L', 'M']; break;
                  }
              }
              ?>
              <?php if (!$isMovaCap): ?>
              <div class="size-row">
                <?php foreach ($sizes as $s): ?>
                  <button type="button" class="size-btn" data-size="<?= e($s['size']) ?>" <?= $isSleeve ? 'data-long-sleeve="1"' : '' ?> <?= in_array($s['size'], $lateDecemberSizes) ? 'data-late-december="1"' : '' ?> <?= $s['stock'] <= 0 ? 'disabled' : '' ?>><?= e($s['size']) ?></button>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
              <?php if ($estEpuise): ?>
                <button type="button" class="btn btn-epuise w-100 zm-card-cta" disabled aria-disabled="true"><?= t('btn.epuise') ?></button>
              <?php else: ?>
                <button type="button" class="btn btn-brand w-100 zm-card-cta" data-add-btn <?= $isMovaCap ? '' : 'disabled' ?>><?= t('boutique.ajouter_au_panier') ?></button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
