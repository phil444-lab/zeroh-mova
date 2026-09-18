<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Mon compte — ' . SITE_NOM;

if (!is_customer_logged_in()) {
    redirect(BASE_URL . '/account/login.php');
}

$customer = current_customer();

// ----- Fonctionnalité de suivi de commande (ex-page suivi.php, désormais dans l'espace client) -----
$order = null;
$items = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $orderNumber = trim($_POST['order_number'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
    $stmt->execute(['n' => $orderNumber]);
    $found = $stmt->fetch();

    // Accès autorisé si la commande appartient au client connecté (pas besoin
    // d'email), ou si l'email saisi correspond à celui de la commande (invité).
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
    } else {
        $error = "Aucune commande trouvée avec ce numéro et cet email.";
    }
}

// Pagination : 6 commandes par page.
$perPage = 6;
$page = max(1, (int) ($_GET['page'] ?? 1));

// Historique client : on masque les checkouts abandonnés (jamais payés et
// annulés) — voir sql_client_visible_orders(). L'admin voit tout.
$visible = sql_client_visible_orders();
$countStmt = db()->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = :id AND $visible");
$countStmt->execute(['id' => $customer['id']]);
$totalOrders = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT * FROM orders WHERE customer_id = :id AND $visible ORDER BY created_at DESC LIMIT :lim OFFSET :off");
$stmt->bindValue(':id', (int) $customer['id'], PDO::PARAM_INT);
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$myOrders = $stmt->fetchAll();

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <h1 class="zm-section-title" data-aos="fade-up">Bonjour <?= e($customer['name']) ?></h1>

  <!-- Bouton Se déconnecter, juste en dessous du bonjour -->
  <div class="text-center mb-5" data-aos="fade-up">
    <a href="<?= BASE_URL ?>/account/logout.php" class="btn btn-brand-outline">Se déconnecter</a>
  </div>

  <!-- Contenu de la page Suivi de commande -->
  <div class="row g-4">
    <!-- Colonne gauche : mes commandes + recherche manuelle -->
    <div class="col-lg-7" data-aos="fade-up">
      <div class="zm-panel-card mb-4">
        <h3 class="h5 mb-3">Mes commandes <span class="text-secondary small">(<?= count($myOrders) ?>)</span></h3>
        <?php if (empty($myOrders)): ?>
          <p class="text-secondary mb-0">Tu n'as pas encore de commande. <a href="<?= BASE_URL ?>/boutique.php" style="color:var(--zm-orange);">Voir la boutique</a></p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table zm-table align-middle">
              <thead><tr><th>Commande</th><th>Date et heure</th><th>Email</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($myOrders as $o): ?>
                  <tr>
                    <td><?= e($o['order_number']) ?></td>
                    <td><?= date('d/m/Y à H:i', strtotime($o['created_at'])) ?></td>
                    <td class="text-break small"><?= e($o['email']) ?></td>
                    <td class="text-end">
                      <button type="button" class="btn btn-brand-outline btn-sm js-track-btn"
                              data-order="<?= e($o['order_number']) ?>" data-email="<?= e($o['email']) ?>">Suivre</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <?php if ($totalPages > 1): ?>
            <nav class="mt-3" aria-label="Pagination des commandes">
              <ul class="zm-pagination">
                <li class="<?= $page <= 1 ? 'disabled' : '' ?>">
                  <a href="<?= e(BASE_URL . '/account/dashboard.php?page=' . max(1, $page - 1)) ?>" aria-label="Page précédente">&laquo;</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                  <li class="<?= $p === $page ? 'active' : '' ?>">
                    <a href="<?= e(BASE_URL . '/account/dashboard.php?page=' . $p) ?>"><?= $p ?></a>
                  </li>
                <?php endfor; ?>
                <li class="<?= $page >= $totalPages ? 'disabled' : '' ?>">
                  <a href="<?= e(BASE_URL . '/account/dashboard.php?page=' . min($totalPages, $page + 1)) ?>" aria-label="Page suivante">&raquo;</a>
                </li>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="zm-panel-card">
        <h3 class="h5 mb-3">Rechercher une autre commande</h3>
        <form method="post" id="suivi-manual-form">
          <?= csrf_field() ?>
          <label class="form-label">Numéro de commande</label>
          <input type="text" name="order_number" class="form-control mb-3" placeholder="ZM-260727-0001" required value="<?= e($_POST['order_number'] ?? '') ?>">
          <label class="form-label">Email utilisé lors de la commande (optionnel)</label>
          <input type="email" name="email" class="form-control mb-4" placeholder="Uniquement pour une commande invité" value="<?= e($_POST['email'] ?? '') ?>">
          <button type="submit" class="btn btn-brand">Rechercher</button>
        </form>
        <?php if ($error): ?><div data-zm-flash="<?= e($error) ?>" data-zm-flash-type="error" hidden></div><?php endif; ?>
      </div>
    </div>

    <!-- Colonne droite : carte de suivi (remplie au clic sur « Suivre ») -->
    <div class="col-lg-5">
      <div class="zm-suivi-sticky" id="suivi-card-zone" data-aos="fade-up">
        <?php if ($order): ?>
          <?= zm_render_tracking_card($order, $items) ?>
        <?php else: ?>
          <div class="zm-panel-card text-center">
            <p class="text-secondary mb-0">Sélectionne une commande à gauche pour afficher son suivi ici.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
