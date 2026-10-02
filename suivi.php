<?php
// Page de suivi PUBLIQUE (accessible sans compte) : alternative offerte aux
// clients invités, qui ne peuvent pas consulter account/dashboard.php.
// Le champ email est OBLIGATOIRE pour un visiteur sans compte : c'est la seule
// preuve d'accès à une commande invité (elle n'a pas de customer_id à comparer).
// Un client connecté en est dispensé pour ses propres commandes.
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Suivi de commande — ' . SITE_NOM;

$order = null;
$items = [];
$error = null;

// Numéro transmis dans l'URL (`?order=…`) : c'est le cas quand le client
// arrive de la page de confirmation de commande, où le bouton « Suivre ma
// commande » le renvoie ici. On tente alors un chargement direct, pour lui
// éviter de recliquer sur « Rechercher ».
//
// AUCUN email n'est mis dans l'URL : il resterait dans l'historique du
// navigateur et partirait en en-tête Referer sur les autres sites. La
// commande est reconnue par la session (le client vient de la valider dans
// ce navigateur) ou, à défaut, parce qu'il est connecté.
$orderDepuisUrl = trim($_GET['order'] ?? '');

// 1. Recherche classique (formulaire POST, avec ou sans JavaScript).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $loaded = zm_load_order_for_tracking(
        $_POST['order_number'] ?? '',
        $_POST['email'] ?? '',
        $error
    );
    if ($loaded) {
        $order = $loaded['order'];
        $items = $loaded['items'];
    }
}
// 2. Arrivée depuis la page de confirmation : chargement direct, sans POST
//    et sans email. Fonctionne pour un client connecté et pour un client
//    invité qui vient de valider (preuve par la session).
elseif ($orderDepuisUrl !== '') {
    $loaded = zm_load_order_for_tracking($orderDepuisUrl, '', $error);
    if ($loaded) {
        $order = $loaded['order'];
        $items = $loaded['items'];
    }
}

$customer = is_customer_logged_in() ? current_customer() : null;

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <h1 class="zm-section-title" data-aos="fade-up">Suivre ma commande</h1>

  <div class="row g-4">
    <!-- Colonne gauche : champ de recherche -->
    <div class="col-lg-7" data-aos="fade-up">
      <div class="zm-panel-card">
        <h3 class="h5 mb-3">Rechercher une commande</h3>
        <?php if (!$customer && !$order): ?>
          <p class="text-secondary small mb-3">Saisis le numéro de commande reçu par email, ainsi que l'adresse email utilisée lors de la commande.</p>
        <?php endif; ?>
        <form method="post" id="suivi-manual-form">
          <?= csrf_field() ?>
          <label class="form-label">Numéro de commande</label>
          <input type="text" name="order_number" class="form-control mb-3" placeholder="ZM-260727-0001" required value="<?= e($order['order_number'] ?? $_POST['order_number'] ?? $_GET['order'] ?? '') ?>">
          <label class="form-label">Email utilisé lors de la commande<?= $customer ? ' <span class="text-secondary">(optionnel)</span>' : '' ?></label>
          <!-- `required` seulement si la carte n'est PAS déjà affichée : quand
               le client arrive de sa confirmation, on n'a rien à lui demander,
               et un champ obligatoire vide lui barrerait la route. -->
          <input type="email" name="email" class="form-control mb-4" placeholder="<?= $customer ? 'Nécessaire pour une commande passée sans compte' : 'ton@email.com' ?>"<?= ($customer || $order) ? '' : ' required' ?> value="<?= e($_POST['email'] ?? '') ?>">
          <button type="submit" class="btn btn-brand">Rechercher</button>
        </form>
        <?php if ($error): ?><div data-zm-flash="<?= e($error) ?>" data-zm-flash-type="error" hidden></div><?php endif; ?>
      </div>
    </div>

    <!-- Colonne droite : carte des infos de suivi (remplie en AJAX, fallback POST sans JS) -->
    <div class="col-lg-5" data-aos="fade-up">
      <div id="suivi-card-zone">
        <?php if ($order): ?>
          <?= zm_render_tracking_card($order, $items) ?>
        <?php else: ?>
          <div class="zm-panel-card text-center">
            <p class="text-secondary mb-0">La carte de suivi de ta commande s'affichera ici.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (!$customer): ?>
    <p class="text-center small text-secondary mt-4 mb-0">
      Avec un compte, tu retrouves toutes tes commandes en un clin d'œil.
      <a href="<?= BASE_URL ?>/account/register.php" style="color:var(--zm-orange);">Créer un compte</a>
    </p>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>