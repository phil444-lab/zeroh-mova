<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Le Manifeste — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';
?>

<section class="zm-page-header">
  <div class="container">
    <p class="zm-breadcrumb">
      <a href="<?= BASE_URL ?>/index.php">Accueil</a>
      <span class="sep">/</span>
      <span class="current">Le Manifeste</span>
    </p>
    <p class="zm-eyebrow" data-aos="fade-up">◆ Notre conviction</p>
    <h1 data-aos="fade-up" data-aos-delay="50">Le <span class="gradient-text">Manifeste</span></h1>
  </div>
</section>

<section class="zm-manifesto">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <blockquote data-aos="fade-up">
          "Il n'existe aucun monde, aucune galaxie,<br>
          où tu es destiné à échouer."
        </blockquote>

        <p data-aos="fade-up" data-aos-delay="50">ZEROH MOVA n'est pas né dans un bureau. C'est né d'une conviction simple : rien n'est impossible à celui qui y croit. Le nom de la marque le dit tout seul — zéro excuse, zéro doute, juste du mouvement vers l'avant.</p>

        <p data-aos="fade-up" data-aos-delay="100">"U gotta be dumb to not believe that" — il faut être bête pour ne pas y croire. Si tu ne crois pas en toi-même, personne d'autre ne le fera à ta place. Ce n'est pas un slogan, c'est une règle de vie : ne jamais douter de soi, toujours avancer.</p>

        <p data-aos="fade-up" data-aos-delay="150">Chaque pièce ZEROH MOVA porte cette mentalité avant de porter un style. La beauté du vêtement vient en second plan — ce qui compte d'abord, c'est ce qu'il représente. Une mentalité universelle, pensée pour Paris comme pour Londres, New York, Cotonou ou Pékin. Une seule règle, pour tout le monde : jamais douter de soi-même.</p>

        <p class="zm-signature" data-aos="fade-up" data-aos-delay="200">— ZEROH MOVA</p>
      </div>
    </div>
  </div>
</section>

<section class="zm-pillars">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4" data-aos="fade-up">
        <div class="zm-pillar">
          <i class="bi bi-lightning-charge-fill"></i>
          <h3 class="h5">Zéro excuse</h3>
          <p>Une mentalité avant un style. Chaque pièce rappelle qu'aucune excuse ne tient face à la conviction.</p>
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
          <i class="bi bi-globe-americas"></i>
          <h3 class="h5">Mouvement universel</h3>
          <p>Paris, Londres, New York, Cotonou, Pékin — une seule mentalité, pensée pour tout le monde.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="zm-cta-banner">
  <div class="container text-center" data-aos="zoom-in">
    <p class="zm-eyebrow">◆ Rejoins le mouvement</p>
    <h2>Prêt à ne <span class="gradient-text">plus douter</span> ?</h2>
    <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand btn-lg mt-3">Découvrir la collection <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
