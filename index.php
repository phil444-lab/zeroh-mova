<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'ZEROH MOVA — Zéro excuse, zéro doute';
$products = get_products();
require __DIR__ . '/includes/site-header.php';
?>

<section class="hero">
  <div class="container">
    <h1>ZEROH <span>MOVA</span></h1>
    <p class="lead">Zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn">Voir la boutique</a>
  </div>
</section>

<section class="manifesto">
  <div class="container">
    <p class="eyebrow">◆ Le manifeste</p>
    <blockquote>
      "Il n'existe aucun monde, aucune galaxie,<br>
      où tu es destiné à échouer."
    </blockquote>

    <p>ZEROH MOVA n'est pas né dans un bureau. C'est né d'une conviction simple : rien n'est impossible à celui qui y croit. Le nom de la marque le dit tout seul — zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>

    <p>"U gotta be dumb to not believe that" — il faut être bête pour ne pas y croire. Si tu ne crois pas en toi-même, personne d'autre ne le fera à ta place. Ce n'est pas un slogan, c'est une règle de vie : ne jamais douter de soi, toujours avancer.</p>

    <p>Chaque pièce ZEROH MOVA porte cette mentalité avant de porter un style. La beauté du vêtement vient en second plan — ce qui compte d'abord, c'est ce qu'il représente. Une mentalité universelle, pensée pour Paris comme pour Londres, New York, Cotonou ou Pékin. Une seule règle, pour tout le monde : jamais douter de soi-même.</p>

    <p class="signature">— ZEROH MOVA</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">La collection</h2>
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
