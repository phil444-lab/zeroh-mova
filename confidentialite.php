<?php
/**
 * ZERAH MOVA — Politique de confidentialité (RGPD) (bilingue FR/EN).
 *
 * Les chaînes affichées sont traduites via includes/lang/{fr,en}.php (clés 'confidentialite.*').
 * Fidèle au code : aucun traceur publicitaire ni outil de mesure d'audience sur le
 * site public ; cookie de session PHP uniquement ; CDN jsdelivr/unpkg (CSS/JS) ;
 * Google Maps Places seulement si GOOGLE_MAPS_API_KEY est renseigné ; aucun
 * paiement en ligne (règlement convenu avec la boutique) ; emails
 * Champs [À COMPLÉTER] : identité du responsable et coordonnées.
 */
require_once __DIR__ . '/includes/functions.php';
$titre_page = t('confidentialite.titre') . ' — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';
?>
<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:860px;">
    <h1 class="zm-section-title" data-aos="fade-up"><?= t('confidentialite.titre') ?></h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      <?= sprintf(t('confidentialite.sous_titre'), e(SITE_NOM), date('d/m/Y')) ?>
    </p>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article1_titre') ?></h2>
      <p class="mb-2"><?= t('confidentialite.article1_responsable') ?></p>
      <p class="mb-2"><?= t('confidentialite.article1_identite') ?></p>
      <p class="mb-0"><?= t('confidentialite.article1_contact') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article2_titre') ?></h2>

      <p class="mb-1"><strong><?= t('confidentialite.article2_a') ?></strong></p>
      <ul class="mb-3">
        <li><?= t('confidentialite.article2_a_ligne1') ?></li>
        <li><?= t('confidentialite.article2_a_ligne2') ?></li>
        <li><?= t('confidentialite.article2_a_ligne3') ?></li>
        <li><?= t('confidentialite.article2_a_ligne4') ?></li>
        <li><?= t('confidentialite.article2_a_ligne5') ?></li>
      </ul>
      <p class="mb-1"><?= t('confidentialite.article2_paiement') ?></p>

      <p class="mb-1"><strong><?= t('confidentialite.article2_b') ?></strong></p>
      <ul class="mb-3">
        <li><?= t('confidentialite.article2_b_ligne1') ?></li>
        <li><?= t('confidentialite.article2_b_ligne2') ?></li>
      </ul>

      <p class="mb-1"><strong><?= t('confidentialite.article2_c') ?></strong></p>
      <ul class="mb-3">
        <li><?= t('confidentialite.article2_c_ligne1') ?></li>
      </ul>

      <p class="mb-1"><strong><?= t('confidentialite.article2_d') ?></strong></p>
      <ul class="mb-0">
        <li><?= t('confidentialite.article2_d_ligne1') ?></li>
        <li><?= t('confidentialite.article2_d_ligne2') ?></li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article3_titre') ?></h2>
      <ul class="mb-0">
        <li><?= t('confidentialite.article3_ligne1') ?></li>
        <li><?= t('confidentialite.article3_ligne2') ?></li>
        <li><?= t('confidentialite.article3_ligne3') ?></li>
        <li><?= t('confidentialite.article3_ligne4') ?></li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article4_titre') ?></h2>
      <p><?= t('confidentialite.article4_texte1') ?></p>
      <p><?= t('confidentialite.article4_texte2') ?></p>
      <ul class="mb-3">
        <li><?= t('confidentialite.article4_ligne1') ?></li>
        <li><?= t('confidentialite.article4_ligne2') ?></li>
      </ul>
      <p class="mb-0"><?= t('confidentialite.article4_polices') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article5_titre') ?></h2>
      <p><?= t('confidentialite.article5_texte') ?></p>
      <ul class="mb-3">
        <li><?= t('confidentialite.article5_ligne1') ?></li>
        <li><?= t('confidentialite.article5_ligne2') ?></li>
        <li><?= t('confidentialite.article5_ligne3') ?></li>
        <li><?= t('confidentialite.article5_ligne4') ?></li>
      </ul>
      <p class="mb-0"><?= t('confidentialite.article5_vente') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article6_titre') ?></h2>
      <ul class="mb-0">
        <li><?= t('confidentialite.article6_ligne1') ?></li>
        <li><?= t('confidentialite.article6_ligne2') ?></li>
        <li><?= t('confidentialite.article6_ligne3') ?></li>
        <li><?= t('confidentialite.article6_ligne4') ?></li>
        <li><?= t('confidentialite.article6_ligne5') ?></li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article7_titre') ?></h2>
      <p class="mb-0"><?= t('confidentialite.article7_texte') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article8_titre') ?></h2>
      <ul class="mb-0">
        <li><?= t('confidentialite.article8_ligne1') ?></li>
        <li><?= t('confidentialite.article8_ligne2') ?></li>
        <li><?= t('confidentialite.article8_ligne3') ?></li>
        <li><?= t('confidentialite.article8_ligne4') ?></li>
        <li><?= t('confidentialite.article8_ligne5') ?></li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('confidentialite.article9_titre') ?></h2>
      <p><?= t('confidentialite.article9_texte1') ?></p>
      <p class="mb-0"><?= t('confidentialite.article9_texte2') ?></p>
    </div>

    <div class="zm-panel-card" data-aos="fade-up">
      <h2 class="h5 mb-2"><?= t('confidentialite.article10_titre') ?></h2>
      <p class="mb-0 small text-secondary"><?= t('confidentialite.article10_texte') ?></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>