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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $orderNumber = trim($_POST['order_number'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
    $stmt->execute(['n' => $orderNumber]);
    $found = $stmt->fetch();

    // Accès autorisé si : la commande appartient au client connecté (pas besoin
    // d'email), OU l'email saisi correspond exactement à celui de la commande
    // (cas des commandes invités — le numéro seul ne suffit jamais).
    $allowed = false;
    if ($found) {
        if (is_customer_logged_in() && (int) $found['customer_id'] === (int) $_SESSION['customer_id']) {
            $allowed = true;
        } elseif ($email !== '' && hash_equals(strtolower($found['email']), strtolower($email))) {
            $allowed = true;
        }
    }

    if ($allowed) {
        $order = $found;
        $itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
        $itemsStmt->execute(['id' => $order['id']]);
        $items = $itemsStmt->fetchAll();
    } elseif ($email === '') {
        // Visiteur sans compte et email non renseigné : le champ est obligatoire
        // pour lui (seule preuve d'accès à une commande invité). Message dédié
        // plutôt que « commande introuvable », pour ne pas laisser dans l'impasse.
        $error = "Renseigne l'email utilisé lors de la commande pour consulter une commande passée sans compte.";
    } else {
        $error = "Aucune commande trouvée avec ce numéro et cet email.";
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
        <?php if (!$customer): ?>
          <p class="text-secondary small mb-3">Saisis le numéro de commande reçu par email, ainsi que l'adresse email utilisée lors de la commande.</p>
        <?php endif; ?>
        <form method="post" id="suivi-manual-form">
          <?= csrf_field() ?>
          <label class="form-label">Numéro de commande</label>
          <input type="text" name="order_number" class="form-control mb-3" placeholder="ZM-260727-0001" required value="<?= e($_POST['order_number'] ?? $_GET['order'] ?? '') ?>">
          <label class="form-label">Email utilisé lors de la commande<?= $customer ? ' <span class="text-secondary">(optionnel)</span>' : '' ?></label>
          <input type="email" name="email" class="form-control mb-4" placeholder="<?= $customer ? 'Nécessaire pour une commande passée sans compte' : 'ton@email.com' ?>"<?= $customer ? '' : ' required' ?> value="<?= e($_POST['email'] ?? '') ?>">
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