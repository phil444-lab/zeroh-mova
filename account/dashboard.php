<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Mon compte — ' . SITE_NOM;

if (!is_customer_logged_in()) {
    redirect(BASE_URL . '/account/login.php');
}

$customer = current_customer();
$stmt = db()->prepare('SELECT * FROM orders WHERE customer_id = :id ORDER BY created_at DESC');
$stmt->execute(['id' => $customer['id']]);
$orders = $stmt->fetchAll();

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <h1 class="zm-section-title" data-aos="fade-up">Bonjour <?= e($customer['name']) ?></h1>

  <div class="zm-panel-card mx-auto" style="max-width:800px;" data-aos="fade-up">
    <h3 class="h5">Mes commandes</h3>
    <?php if (empty($orders)): ?>
      <p class="text-secondary">Tu n'as pas encore de commande. <a href="<?= BASE_URL ?>/boutique.php" style="color:var(--zm-orange);">Voir la boutique</a></p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table zm-table">
          <thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><?= e($o['order_number']) ?></td>
                <td><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
                <td><span class="badge-status <?= badge_couleur_statut($o['status']) ?>"><?= libelle_statut($o['status']) ?></span></td>
                <td><?= format_prix((float) $o['total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <a href="<?= BASE_URL ?>/account/logout.php" class="btn btn-brand-outline mt-3">Se déconnecter</a>
  </div>
</div>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
