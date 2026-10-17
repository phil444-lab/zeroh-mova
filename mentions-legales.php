<?php
/**
 * ZEROH MOVA — Mentions légales.
 *
 * AVANT MISE EN LIGNE : completer les champs surlignes [A COMPLETER] :
 * nom de l'editeur, adresse, SIRET, email de contact, hébergeur,
 * directeur de la publication. Tous les autres faits (produits, contact,
 * propriete intellectuelle) sont repris du code du site.
 */
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Mentions légales — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';

// Champ identité à compléter, mis en évidence (une seule définition pour toutes les pages).
function zm_legal_todo(string $label): string
{
    return '<span style="color:var(--zm-orange); font-weight:600;">[À COMPLÉTER : ' . e($label) . ']</span>';
}
?>
<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:860px;">
    <h1 class="zm-section-title" data-aos="fade-up">Mentions légales</h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      Informations légales relatives à l'édition du site <?= e(SITE_NOM) ?>.
    </p>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">1. Éditeur du site</h2>
      <p class="mb-2"><strong>Marque :</strong> ZEROH MOVA — boutique en ligne de vêtements et accessoires.</p>
      <p class="mb-2"><strong>Forme juridique :</strong> entrepreneur individuel relevant du régime micro-entreprise (micro-entrepreneur), domicilié en France.</p>
      <p class="mb-2"><strong>Éditeur :</strong> <?= zm_legal_todo('Nom et prénom de l\'éditeur') ?></p>
      <p class="mb-2"><strong>Adresse :</strong> <?= zm_legal_todo('Adresse postale complète') ?></p>
      <p class="mb-0"><strong>Contact :</strong> via le <a href="<?= BASE_URL ?>/contact.php" style="color:var(--zm-orange);">formulaire de contact</a> du site (réponse sous 24 h à 48 h) — <?= zm_legal_todo('adresse email de contact') ?>.</p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">2. Directeur de la publication</h2>
      <p class="mb-0"><?= zm_legal_todo('Nom du directeur / directrice de la publication') ?> — en qualité d'éditeur de la marque ZEROH MOVA.</p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">3. Hébergement</h2>
      <p class="mb-2">Le site est hébergé par :</p>
      <p class="mb-2"><strong>Hébergeur :</strong> <?= zm_legal_todo('Nom de l\'hébergeur') ?></p>
      <p class="mb-2"><strong>Adresse :</strong> <?= zm_legal_todo('Adresse de l\'hébergeur') ?></p>
      <p class="mb-0"><strong>Téléphone :</strong> <?= zm_legal_todo('Téléphone de l\'hébergeur (si publié)') ?></p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">4. Propriété intellectuelle</h2>
      <p>
        L'ensemble de ce site (structure, textes, manifeste de la marque, logo, charte graphique,
        photographies et illustrations produits, code source) est protégé par le droit d'auteur
        et reste la propriété exclusive de ZEROH MOVA, sauf mention contraire.
      </p>
      <p class="mb-0">
        Toute reproduction, représentation, modification, publication ou exploitation, totale ou partielle,
        sans autorisation écrite préalable est interdite. Les polices typographiques utilisées sur le site
        relèvent de licences libres (SIL Open Font License) et ne sont pas distribuées avec le site.
      </p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">5. Responsabilité</h2>
      <p>
        ZEROH MOVA s'efforce d'assurer l'exactitude et la mise à jour des informations diffusées sur le site
        (descriptions, photographies et prix des articles, frais de port), sans pouvoir garantir l'absence
        d'erreurs ou d'omissions. Les photographies produits sont non contractuelles : de légères variations
        de couleur peuvent survenir selon l'écran de lecture.
      </p>
      <p class="mb-0">
        Le site peut contenir des liens vers des services tiers (réseaux sociaux notamment Instagram). 
        ZEROH MOVA n'exerce aucun contrôle sur le contenu de ces services extérieurs
        et décline toute responsabilité à leur égard.
      </p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">6. Données personnelles</h2>
      <p class="mb-0">
        Le site ne dépose aucun cookie publicitaire ni outil de mesure d'audience. Pour le détail des données
        collectées, de leurs finalités et de vos droits, consultez notre
        <a href="<?= BASE_URL ?>/confidentialite.php" style="color:var(--zm-orange);">politique de confidentialité</a>.
      </p>
    </div>

    <div class="zm-panel-card" data-aos="fade-up">
      <h2 class="h5 mb-3">7. Conditions générales</h2>
      <p class="mb-0">
        L'utilisation du site est régie par nos
        <a href="<?= BASE_URL ?>/conditions-generales.php" style="color:var(--zm-orange);">conditions générales d'utilisation et de vente</a>.
        Dernière mise à jour : <?= date('d/m/Y') ?>.
      </p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
