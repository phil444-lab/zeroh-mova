<?php
/**
 * ZERAH MOVA — Conditions générales d'utilisation (CGU) et de vente (CGV) (bilingue FR/EN).
 *
 * Les chaînes affichées sont traduites via includes/lang/{fr,en}.php (clés 'cgu_cgv.*').
 * Rédigées à partir du fonctionnement réel du site : commande en 3 clics, compte client OPTIONNEL,
 * règlement convenu avec la boutique via la messagerie Instagram, expiration des commandes non payées
 * après ORDER_EXPIRY_HOURS (24 h), livraison par poids et zones, suivi sans compte.
 * Seuls les champs [À COMPLÉTER] (identité, médiateur) sont à renseigner avant mise en ligne.
 */
require_once __DIR__ . '/includes/functions.php';
$titre_page = t('cgu_cgv.titre') . ' — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';
?>
<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:860px;">
    <h1 class="zm-section-title" data-aos="fade-up"><?= t('cgu_cgv.titre') ?></h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      <?= sprintf(t('cgu_cgv.sous_titre'), e(SITE_NOM), date('d/m/Y')) ?>
    </p>

    <!-- ============================ CGU ============================ -->
    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h4 mb-4" style="color:var(--zm-orange);"><?= t('cgu_cgv.partie_i') ?></h2>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article1_titre') ?></h3>
      <p><?= sprintf(t('cgu_cgv.article1_texte1'), e(SITE_NOM)) ?></p>
      <p><?= t('cgu_cgv.article1_texte2') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article2_titre') ?></h3>
      <p><?= t('cgu_cgv.article2_texte1') ?></p>
      <p class="mb-0"><?= t('cgu_cgv.article2_texte2') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article3_titre') ?></h3>
      <p><?= t('cgu_cgv.article3_texte1') ?></p>
      <p class="mb-0"><?= t('cgu_cgv.article3_texte2') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article4_titre') ?></h3>
      <p class="mb-2"><?= t('cgu_cgv.article4_interdit') ?></p>
      <ul class="mb-3">
        <li><?= t('cgu_cgv.article4_ligne1') ?></li>
        <li><?= t('cgu_cgv.article4_ligne2') ?></li>
        <li><?= t('cgu_cgv.article4_ligne3') ?></li>
        <li><?= t('cgu_cgv.article4_ligne4') ?></li>
      </ul>
      <p class="mb-0"><?= t('cgu_cgv.article4_sanction') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article5_titre') ?></h3>
      <p class="mb-0"><?= t('cgu_cgv.article5_texte') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article6_titre') ?></h3>
      <p class="mb-0"><?= t('cgu_cgv.article6_texte') ?></p>
    </div>

    <!-- ============================ CGV ============================ -->
    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h4 mb-4" style="color:var(--zm-orange);"><?= t('cgu_cgv.partie_ii') ?></h2>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article7_titre') ?></h3>
      <p class="mb-0"><?= t('cgu_cgv.article7_texte') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article8_titre') ?></h3>
      <p><?= t('cgu_cgv.article8_texte1') ?></p>
      <p class="mb-0"><?= t('cgu_cgv.article8_texte2') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article9_titre') ?></h3>
      <p><?= t('cgu_cgv.article9_texte1') ?></p>
      <p><?= t('cgu_cgv.article9_texte2') ?></p>
      <p class="mb-0"><?= t('cgu_cgv.article9_texte3') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article10_titre') ?></h3>
      <p><?= t('cgu_cgv.article10_texte') ?></p>
      <ol class="mb-3">
        <li><?= t('cgu_cgv.article10_etape1') ?></li>
        <li><?= t('cgu_cgv.article10_etape2') ?></li>
        <li><?= t('cgu_cgv.article10_etape3') ?></li>
        <li><?= t('cgu_cgv.article10_etape4') ?></li>
        <li><?= t('cgu_cgv.article10_etape5') ?></li>
      </ol>
      <p class="mb-0"><?= t('cgu_cgv.article10_annulation') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article11_titre') ?></h3>
      <p><strong><?= t('cgu_cgv.article11_a') ?></strong></p>
      <p><?= t('cgu_cgv.article11_a_texte') ?></p>
      <ul>
        <li><?= t('cgu_cgv.article11_moyen1') ?></li>
        <li><?= t('cgu_cgv.article11_moyen2') ?></li>
        <li><?= t('cgu_cgv.article11_moyen3') ?></li>
        <li><?= t('cgu_cgv.article11_moyen4') ?></li>
      </ul>
      <p class="mb-0"><strong><?= t('cgu_cgv.article11_b') ?></strong> <?= t('cgu_cgv.article11_b_texte') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article12_titre') ?></h3>
      <p><?= t('cgu_cgv.article12_texte1') ?></p>
      <p><?= t('cgu_cgv.article12_destinations') ?></p>
      <ul>
        <li><?= t('cgu_cgv.article12_ligne1') ?></li>
        <li><?= t('cgu_cgv.article12_ligne2') ?></li>
        <li><?= t('cgu_cgv.article12_ligne3') ?></li>
        <li><?= t('cgu_cgv.article12_ligne4') ?></li>
      </ul>
      <p class="mb-0"><?= t('cgu_cgv.article12_colis') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article13_titre') ?></h3>
      <p><?= t('cgu_cgv.article13_texte1') ?></p>
      <p><?= t('cgu_cgv.article13_texte2') ?></p>
      <p class="mb-0"><?= t('cgu_cgv.article13_texte3') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article14_titre') ?></h3>
      <p class="mb-0"><?= t('cgu_cgv.article14_texte') ?></p>

      <h3 class="h6 mt-3 mb-2"><?= t('cgu_cgv.article15_titre') ?></h3>
      <p><?= t('cgu_cgv.article15_texte1') ?></p>
      <p><?= t('cgu_cgv.article15_texte2') ?></p>
      <p class="mb-0"><?= t('cgu_cgv.article15_texte3') ?></p>
    </div>

    <div class="zm-panel-card" data-aos="fade-up">
      <h2 class="h6 mb-2"><?= t('cgu_cgv.acceptation_titre') ?></h2>
      <p class="mb-0 small text-secondary">
        <?= sprintf(t('cgu_cgv.acceptation_texte'), e(SITE_NOM)) ?>
      </p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>