<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Suivi de commande — ' . SITE_NOM;

$order = null;
$items = [];
$error = null;
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $searched = true;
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

<div class="container narrow" style="max-width:640px;">
  <h1 class="section-title">Suivre ma commande</h1>

  <form method="post" class="card">
    <?= csrf_field() ?>
    <label>Numéro de commande</label>
    <input type="text" name="order_number" placeholder="ZM-260727-0001" required value="<?= e($_POST['order_number'] ?? '') ?>">
    <label>Email utilisé lors de la commande</label>
    <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <button type="submit" class="btn btn-block">Rechercher</button>
  </form>

  <?php if ($error): ?>
    <div class="alert alert-error" style="margin-top:24px;"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if ($order): ?>
    <div class="card" style="margin-top:24px;">
      <h3>Commande <?= e($order['order_number']) ?></h3>
      <p><span class="badge <?= badge_couleur_statut($order['status']) ?>"><?= libelle_statut($order['status']) ?></span></p>

      <?php if ($order['status'] !== 'cancelled'): ?>
      <div class="timeline">
        <?php $i = 0; foreach ($steps as $key => $label): $i++; ?>
          <div class="timeline-step <?= $i <= $currentOrder ? 'done' : '' ?>">
            <div class="timeline-dot"><?= $i <= $currentOrder ? '✓' : $i ?></div>
            <?= $label ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="table-wrap">
        <table>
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

      <div class="summary-row total" style="margin-top:16px;">
        <span>Total</span><span><?= format_prix((float) $order['total']) ?></span>
      </div>

      <p style="margin-top:20px; font-size:0.85rem;">
        Livraison à : <?= e($order['address']) ?>, <?= e($order['postal_code']) ?> <?= e($order['city']) ?>, <?= e($order['country']) ?>
      </p>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
