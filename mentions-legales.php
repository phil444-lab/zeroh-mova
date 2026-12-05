<?php
/**
 * ZERAH MOVA — Mentions légales (bilingue FR/EN).
 *
 * Les chaînes affichées sont traduites via includes/lang/{fr,en}.php (clés 'mentions.*').
 * AVANT MISE EN LIGNE : compléter les champs [À COMPLÉTER] (nom de l'éditeur, adresse,
 * SIRET, email, hébergeur, directeur de la publication).
 */
require_once __DIR__ . '/includes/functions.php';
$titre_page = t('mentions.titre') . ' — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';

// Champ identité à compléter, mis en évidence (une seule définition pour toutes les pages).
function zm_legal_todo(string $label): string
{
    return '<span style="color:var(--zm-orange); font-weight:600;">[À COMPLÉTER : ' . e($label) . ']</span>';
}
?>
<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:860px;">
    <h1 class="zm-section-title" data-aos="fade-up"><?= t('mentions.titre') ?></h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      <?= sprintf(t('mentions.sous_titre'), e(SITE_NOM)) ?>
    </p>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('mentions.editeur') ?></h2>
      <p class="mb-2"><strong><?= t('mentions.marque') ?></strong></p>
      <p class="mb-2"><strong><?= t('mentions.forme_juridique') ?></strong></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('mentions.hebergement') ?></h2>
      <p class="mb-2"><?= t('mentions.hebergement_texte') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('mentions.propriete_intellectuelle') ?></h2>
      <p><?= t('mentions.propriete_intellectuelle_texte') ?></p>
      <p class="mb-0"><?= t('mentions.propriete_intellectuelle_interdiction') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('mentions.responsabilite') ?></h2>
      <p><?= t('mentions.responsabilite_texte') ?></p>
      <p class="mb-0"><?= t('mentions.responsabilite_liens') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('mentions.donnees_personnelles') ?></h2>
      <p class="mb-0">
        <?= t('mentions.donnees_personnelles_texte') ?>
        <a href="<?= BASE_URL ?>/confidentialite.php?lang=<?= e(zm_langue()) ?>" style="color:var(--zm-orange);"><?= t('confidentialite.titre') ?></a>.
      </p>
    </div>

    <div class="zm-panel-card" data-aos="fade-up">
      <h2 class="h5 mb-3"><?= t('mentions.conditions_generales') ?></h2>
      <p class="mb-0">
        <?= sprintf(t('mentions.conditions_generales_texte'), date('d/m/Y')) ?>
        <a href="<?= BASE_URL ?>/conditions-generales.php?lang=<?= e(zm_langue()) ?>" style="color:var(--zm-orange);"><?= t('cgu_cgv.titre') ?></a>.
      </p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>