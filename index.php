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
    <p class="lead"><?= t('index.hero_sous_titre') ?></p>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-l">Timeless Store</a>
  </div>
</section>

<section class="zm-manifesto" id="manifeste">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <p class="zm-eyebrow" data-aos="fade-up"><?= t('index.manifeste_titre') ?></p>
        <blockquote data-aos="fade-up" data-aos-delay="50"><?= t('index.manifeste_citation') ?></blockquote>

        <p data-aos="fade-up" data-aos-delay="100"><?= t('index.manifeste_paragraphe1') ?></p>

        <p data-aos="fade-up" data-aos-delay="150"><?= t('index.manifeste_paragraphe2') ?></p>

        <p data-aos="fade-up" data-aos-delay="200"><?= t('index.manifeste_paragraphe3') ?></p>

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
          <h3 class="h5"><?= t('index.pillars_titre1') ?></h3>
          <p><?= t('index.pillars_texte1') ?></p>
        </div>
      </div>
      
      <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
        <div class="zm-pillar">
          <i class="bi bi-shield-check"></i>
          <h3 class="h5"><?= t('index.pillars_titre2') ?></h3>
          <p><?= t('index.pillars_texte2') ?></p>
        </div>
      </div>
      
      <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
        <div class="zm-pillar">
          <i class="bi bi-lightning-charge-fill"></i>
          <h3 class="h5"><?= t('index.pillars_titre3') ?></h3>
          <p><?= t('index.pillars_texte3') ?></p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
// 9 images éditoriales depuis le dossier galerie (ordre : 1.jpeg → 9.jpeg)
$galerie_dir = __DIR__ . '/assets/images/galerie/';
$galerie_order = ['1.jpeg', '2.jpeg', '3.jpeg', '4.jpeg', '5.jpeg', '6.jpeg', '7.jpeg', '8.jpeg', '9.jpeg'];
$galerie_images = [];
foreach ($galerie_order as $f) {
    if (file_exists($galerie_dir . $f)) {
        $galerie_images[] = $f;
    }
}
?>
<section class="zm-section zm-bento" id="editorial-grid">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-5 flex-wrap gap-3">
      <h2 class="zm-section-title text-start mb-0" data-aos="fade-up"><?= t('index.editorial_titre') ?></h2>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand-outline d-none d-md-inline-block" data-aos="fade-up">
        <?= t('btn.voir_plus') ?><i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="zm-bento-grid">
      <?php foreach ($galerie_images as $i => $file): ?>
        <?php
          $file_path = BASE_URL . '/assets/images/galerie/' . urlencode($file);
        ?>
        <div class="zm-bento-item"
           data-aos="fade-up" data-aos-delay="<?= $i * 60 ?>">
          <img src="<?= $file_path ?>" class="zm-bento-img zm-bento-img-main"
               alt="" loading="lazy" decoding="async">
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<style>
/* --- Éditorial : grille Instagram, 3 colonnes, vraie hauteur des images --- */
.zm-bento-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 6px; /* photos resserrées comme Instagram */
}

.zm-bento-item {
  display: block;
  overflow: hidden;
  border-radius: 4px;
  background: #1a1a1a;
  text-decoration: none;
}

.zm-bento-img {
  width: 100%;
  height: auto;
  display: block;
  transition: transform .3s ease;
}
.zm-bento-item:hover .zm-bento-img {
  transform: scale(1.02);
}

/* 2e image : apparaît au survol */
.zm-bento-img-hover { opacity: 0; }
.zm-bento-item:hover .zm-bento-img-hover { opacity: 1; }

/* 3 colonnes sur mobile aussi */
@media (max-width: 767.98px) {
  .zm-bento-grid {
    gap: 4px;
  }
  .zm-bento-item { border-radius: 2px; }
}
</style>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
