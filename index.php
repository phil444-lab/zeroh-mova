<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'ZEROH MOVA — Zéro excuse, zéro doute';
$featured = array_slice(get_products(), 0, 3);
require __DIR__ . '/includes/site-header.php';

$registerWarning = $_SESSION['register_warning'] ?? null;
unset($_SESSION['register_warning']);
?>

<?php if ($registerWarning): ?>
  <?php // Message flash serveur rendu en toast (data-zm-flash, voir main.js). ?>
  <div data-zm-flash="<?= e($registerWarning) ?>" data-zm-flash-type="warning" hidden></div>
<?php endif; ?>

<section class="zm-hero zm-hero-video">
  <video class="zm-hero-video-bg" autoplay muted loop playsinline poster="<?= BASE_URL ?>/assets/images/logo.jpeg">
    <source src="<?= BASE_URL ?>/assets/videos/hero-fashion.mp4" type="video/mp4">
  </video>
  <div class="zm-hero-overlay"></div>
  <div class="container position-relative" data-aos="fade-up">
    <h1>ZEROH <span class="gradient-text">MOVA</span></h1>
    <p class="lead">Zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-lg">Voir Timeless Store <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</section>

<section class="zm-manifesto" id="manifeste">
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

<section class="zm-pillars">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4" data-aos="fade-up">
        <div class="zm-pillar">
          <i class="bi bi-globe-americas"></i>
          <h3 class="h5">Mouvement<br>universel</h3>
          <p>Paris, Londres, New York, Cotonou, Pékin — une seule mentalité, pensée pour tout le monde.</p>
        </div>
      </div>
      
      <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
        <div class="zm-pillar">
          <i class="bi bi-shield-check"></i>
          <h3 class="h5">Zéro doute</h3>
          <p>Ne jamais douter de soi-même. Ce n'est pas une option, c'est la seule règle qui compte.</p>
        </div>
      </div>
      
      <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
        <div class="zm-pillar">
          <i class="bi bi-lightning-charge-fill"></i>
          <h3 class="h5">Zéro excuse</h3>
          <p>Une mentalité avant un style. Chaque pièce rappelle qu'aucune excuse ne tient face à la conviction.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($featured)): ?>
<section class="zm-section zm-featured">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-5 flex-wrap gap-3">
      <div data-aos="fade-up">
        <p class="zm-eyebrow mb-2">◆ La sélection</p>
        <h2 class="zm-section-title text-start mb-0">Pièces phares</h2>
      </div>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand-outline d-none d-md-inline-block" data-aos="fade-up">Voir tout Timeless Store <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-4">
      <?php foreach ($featured as $i => $product): ?>
        <?php
          $images = get_product_images($product['id']);
          $img = $images[0]['path'] ?? null;
          $imgAlt = $images[1]['path'] ?? null;
        ?>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
          <a href="<?= BASE_URL ?>/produit.php?slug=<?= urlencode($product['slug']) ?>" class="zm-featured-card">
            <div class="zm-thumb zm-featured-thumb">
              <?php if ($img): ?>
                <!-- `loading="lazy"` + `decoding="async"` : le navigateur ne
                     bloque plus le rendu sur chaque photo, il ne les charge
                     et ne les décode qu'à l'approche de l'écran. La page
                     s'affiche nettement plus vite. -->
                <img class="thumb-main" src="<?= BASE_URL . '/' . e($img) ?>" alt="<?= e($product['name']) ?>"
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
              <?php endif; ?>
              <?php if ($imgAlt): ?>
                <img class="thumb-alt" src="<?= BASE_URL . '/' . e($imgAlt) ?>" alt="<?= e($product['name']) ?>"
                     loading="lazy" decoding="async">
              <?php endif; ?>
            </div>
            <div class="zm-featured-meta">
              <span class="zm-featured-name"><?= e($product['name']) ?></span>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5 d-md-none">
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand-outline">Voir tout Timeless Store <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
