<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'ZEROH MOVA — Zéro excuse, zéro doute';
$products = get_products();
require __DIR__ . '/includes/site-header.php';
?>

<section class="zm-hero">
  <div class="container" data-aos="fade-up">
    <h1>ZEROH <span class="gradient-text">MOVA</span></h1>
    <p class="lead">Zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-lg">Voir la boutique <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</section>

<section class="zm-manifesto">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <p class="zm-eyebrow" data-aos="fade-up">◆ Le manifeste</p>
        <blockquote data-aos="fade-up" data-aos-delay="50">
          "Il n'existe aucun monde, aucune galaxie,<br>
          où tu es destiné à échouer."
        </blockquote>

        <p data-aos="fade-up" data-aos-delay="100">ZEROH MOVA n'est pas né dans un bureau. C'est né d'une conviction simple : rien n'est impossible à celui qui y croit. Le nom de la marque le dit tout seul — zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>

        <p data-aos="fade-up" data-aos-delay="150">"U gotta be dumb to not believe that" — il faut être bête pour ne pas y croire. Si tu ne crois pas en toi-même, personne d'autre ne le fera à ta place. Ce n'est pas un slogan, c'est une règle de vie : ne jamais douter de soi, toujours avancer.</p>

        <p data-aos="fade-up" data-aos-delay="200">Chaque pièce ZEROH MOVA porte cette mentalité avant de porter un style. La beauté du vêtement vient en second plan — ce qui compte d'abord, c'est ce qu'il représente. Une mentalité universelle, pensée pour Paris comme pour Londres, New York, Cotonou ou Pékin. Une seule règle, pour tout le monde : jamais douter de soi-même.</p>

        <p class="zm-signature" data-aos="fade-up" data-aos-delay="250">— ZEROH MOVA</p>
      </div>
    </div>
  </div>
</section>

<section class="zm-section">
  <div class="container">
    <h2 class="zm-section-title" data-aos="fade-up">La collection</h2>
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
