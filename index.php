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
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-l">Timeless Store</a>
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

<?php
// 7 images éditoriales depuis le dossier galerie
$galerie_dir = __DIR__ . '/assets/images/galerie/';
$galerie_files = array_filter(scandir($galerie_dir), function($f) {
    return in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp']);
});
sort($galerie_files);
$galerie_images = array_slice(array_values($galerie_files), 0, 7);
?>
<section class="zm-section zm-bento" id="editorial-grid">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-5 flex-wrap gap-3">
      <h2 class="zm-section-title text-start mb-0" data-aos="fade-up">Éditorial</h2>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand-outline d-none d-md-inline-block" data-aos="fade-up">
        Voir plus<i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="zm-bento-grid">
      <?php foreach ($galerie_images as $i => $file): ?>
        <?php
          $file_path = BASE_URL . '/assets/images/galerie/' . urlencode($file);
        ?>
        <a href="<?= BASE_URL ?>/boutique.php"
           class="zm-bento-item zm-bento-<?= $i + 1 ?>"
           data-aos="fade-up" data-aos-delay="<?= $i * 60 ?>">
          <img src="<?= $file_path ?>" class="zm-bento-img zm-bento-img-main"
               alt="" loading="lazy" decoding="async">
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<style>
/* --- Bento / Masonry Grid --- */
.zm-bento-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  grid-auto-rows: 240px;
  grid-auto-flow: dense;
  gap: 1rem;
}

/* Placement asymétrique : 4 + 2 + 2 + 4×1 = 12 cases */
.zm-bento-1 { grid-column: span 2; grid-row: span 2; } /* grande */
.zm-bento-3 { grid-row: span 2; }                       /* haute */
.zm-bento-5 { grid-column: span 2; }                    /* large */

.zm-bento-item {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 8px;
  background: #1a1a1a;
  color: #fff;
  text-decoration: none;
  transition: transform .25s ease, box-shadow .25s ease;
}
.zm-bento-item:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 30px rgba(0,0,0,.25);
  color: #fff;
}

.zm-bento-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .6s ease, opacity .4s ease;
}
/* 2e image : apparaît au survol */
.zm-bento-img-hover { opacity: 0; }
.zm-bento-item:hover .zm-bento-img-hover { opacity: 1; }
.zm-bento-item:hover .zm-bento-img { transform: scale(1.05); }

/* Tablette */
@media (max-width: 991.98px) {
  .zm-bento-grid { grid-auto-rows: 200px; }
}

/* Mobile : 2 colonnes, seule la 1re tuile reste en grand */
@media (max-width: 767.98px) {
  .zm-bento-grid {
    grid-template-columns: repeat(2, 1fr);
    grid-auto-rows: 180px;
    gap: .75rem;
  }
  .zm-bento-3,
  .zm-bento-5 { grid-column: auto; grid-row: auto; }
}
</style>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
