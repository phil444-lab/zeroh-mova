<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'ZEROH MOVA — Zéro excuse, zéro doute';
$featured = array_slice(get_products(), 0, 3);
require __DIR__ . '/includes/site-header.php';
?>

<section class="zm-hero zm-hero-video">
  <video class="zm-hero-video-bg" autoplay muted loop playsinline poster="<?= BASE_URL ?>/assets/images/logo.jpeg">
    <source src="<?= BASE_URL ?>/assets/videos/hero-fashion.mp4" type="video/mp4">
  </video>
  <div class="zm-hero-overlay"></div>
  <div class="container position-relative" data-aos="fade-up">
    <h1>ZEROH <span class="gradient-text">MOVA</span></h1>
    <p class="lead">Zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-lg">Voir la boutique <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</section>

<section class="zm-manifesto zm-manifesto-teaser">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <p class="zm-eyebrow" data-aos="fade-up">◆ Le manifeste</p>
        <blockquote data-aos="fade-up" data-aos-delay="50">
          "Il n'existe aucun monde, aucune galaxie,<br>
          où tu es destiné à échouer."
        </blockquote>
        <p data-aos="fade-up" data-aos-delay="100">Zéro excuse. Zéro doute. Juste du mouvement vers l'avant. Une mentalité avant un style, pensée pour tout le monde, partout.</p>
        <a href="<?= BASE_URL ?>/manifeste.php" class="btn btn-brand-outline mt-3" data-aos="fade-up" data-aos-delay="150">Lire le manifeste complet <i class="bi bi-arrow-right ms-1"></i></a>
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
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand-outline d-none d-md-inline-block" data-aos="fade-up">Voir toute la boutique <i class="bi bi-arrow-right ms-1"></i></a>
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
                <img class="thumb-main" src="<?= BASE_URL . '/' . e($img) ?>" alt="<?= e($product['name']) ?>">
              <?php endif; ?>
              <?php if ($imgAlt): ?>
                <img class="thumb-alt" src="<?= BASE_URL . '/' . e($imgAlt) ?>" alt="<?= e($product['name']) ?>">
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
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand-outline">Voir toute la boutique <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="zm-cta-banner">
  <div class="container text-center" data-aos="zoom-in">
    <p class="zm-eyebrow">◆ Rejoins le mouvement</p>
    <h2>Prêt à ne <span class="gradient-text">plus douter</span> ?</h2>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-lg mt-3">Découvrir la collection <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
