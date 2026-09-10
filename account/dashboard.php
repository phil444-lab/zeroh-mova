<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Mon compte — ' . SITE_NOM;

if (!is_customer_logged_in()) {
    redirect(BASE_URL . '/account/login.php');
}

$customer = current_customer();

// Pagination : 10 commandes par page.
$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

$countStmt = db()->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = :id');
$countStmt->execute(['id' => $customer['id']]);
$totalOrders = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare('SELECT * FROM orders WHERE customer_id = :id ORDER BY created_at DESC LIMIT :lim OFFSET :off');
$stmt->bindValue(':id', (int) $customer['id'], PDO::PARAM_INT);
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <h1 class="zm-section-title" data-aos="fade-up">Bonjour <?= e($customer['name']) ?></h1>

  <div class="zm-panel-card mx-auto" style="max-width:800px;" data-aos="fade-up">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <h3 class="h5 mb-0">Mes commandes <span class="text-secondary small">(<?= (int) $totalOrders ?>)</span></h3>
      <a href="<?= BASE_URL ?>/account/logout.php" class="btn btn-brand-outline">Se déconnecter</a>
    </div>
    <?php if (empty($orders)): ?>
      <p class="text-secondary">Tu n'as pas encore de commande. <a href="<?= BASE_URL ?>/boutique.php" style="color:var(--zm-orange);">Voir la boutique</a></p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table zm-table">
          <thead><tr><th>Commande</th><th>Date et Heure</th><th>Statut</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><?= e($o['order_number']) ?></td>
                <td><?= date('d/m/Y à H:i', strtotime($o['created_at'])) ?></td>
                <td><span class="badge-status <?= badge_couleur_statut($o['status']) ?>"><?= libelle_statut($o['status']) ?></span></td>
                <td><?= format_prix((float) $o['total']) ?></td>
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
</div>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
