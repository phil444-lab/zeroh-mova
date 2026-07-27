<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Suivi de commande — ' . SITE_NOM;

$order = null;
$items = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $orderNumber = trim($_POST['order_number'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n AND email = :e');
    $stmt->execute(['n' => $orderNumber, 'e' => $email]);
    $order = $stmt->fetch();

    if ($order) {
        $itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
        $itemsStmt->execute(['id' => $order['id']]);
        $items = $itemsStmt->fetchAll();
    } else {
        $error = "Aucune commande trouvée avec ce numéro et cet email.";
    }
}

require __DIR__ . '/includes/site-header.php';

$steps = [
    'paid' => 'Payée',
    'processing' => 'Préparation',
    'shipped' => 'Expédiée',
    'delivered' => 'Livrée',
];
$currentOrder = $order ? statut_ordre($order['status']) : -1;
?>

<div class="container zm-section" style="padding-top:60px; max-width:720px;">
  <h1 class="zm-section-title" data-aos="fade-up">Suivre ma commande</h1>

  <form method="post" class="zm-panel-card" data-aos="fade-up">
    <?= csrf_field() ?>
    <label class="form-label">Numéro de commande</label>
    <input type="text" name="order_number" class="form-control mb-3" placeholder="ZM-260727-0001" required value="<?= e($_POST['order_number'] ?? '') ?>">
    <label class="form-label">Email utilisé lors de la commande</label>
    <input type="email" name="email" class="form-control mb-4" required value="<?= e($_POST['email'] ?? '') ?>">
    <button type="submit" class="btn btn-brand w-100">Rechercher</button>
  </form>

  <?php if ($error): ?>
    <div class="alert alert-danger mt-4"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if ($order): ?>
    <div class="zm-panel-card mt-4" data-aos="fade-up">
      <h3>Commande <?= e($order['order_number']) ?></h3>
      <p><span class="badge-status <?= badge_couleur_statut($order['status']) ?>"><?= libelle_statut($order['status']) ?></span></p>

      <?php if ($order['status'] !== 'cancelled'): ?>
      <div class="zm-timeline">
        <?php $i = 0; foreach ($steps as $key => $label): $i++; ?>
          <div class="zm-timeline-step <?= $i <= $currentOrder ? 'done' : '' ?>">
            <div class="zm-timeline-dot"><?= $i <= $currentOrder ? '✓' : $i ?></div>
            <?= $label ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table zm-table">
          <thead><tr><th>Article</th><th>Taille</th><th>Qté</th><th>Sous-total</th></tr></thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td><?= e($item['product_name']) ?></td>
                <td><?= e($item['size']) ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td><?= format_prix((float) $item['subtotal']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="row-line total"><span>Total</span><span><?= format_prix((float) $order['total']) ?></span></div>

      <p class="small text-secondary mt-3 mb-0">
        Livraison à : <?= e($order['address']) ?>, <?= e($order['postal_code']) ?> <?= e($order['city']) ?>, <?= e($order['country']) ?>
      </p>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
