<?php
/**
 * Admin — Production « I FEEL THE ZEROH »
 *
 * Regroupe toutes les lignes de commande PAYÉES ou EN ATTENTE DE PAIEMENT de
 * l'article « I FEEL THE ZEROH » : numéro de commande, taille, couleur(s) du
 * motif, noms de personnalisation et fichier de production (ZIP des SVG
 * recolorés). Les commandes annulées sont exclues.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/paiement.php';

$active_nav = 'iftz_orders';
$titre_page = 'I FEEL THE ZEROH — Admin';

// Toutes les commandes non annulées : payées, en attente de paiement
// (statut `pending_confirmation`) et en attente de validation.
$stmt = db()->prepare(
    "SELECT oi.*, o.order_number, o.created_at, o.status, o.payment_status,
            o.full_name, o.email
       FROM order_items oi
       JOIN orders o ON o.id = oi.order_id
      WHERE o.status <> 'cancelled'
      ORDER BY o.created_at DESC, oi.id ASC"
);
$stmt->execute();
$rows = $stmt->fetchAll();

// Une commande peut mélanger plusieurs produits : on garde toutes ses lignes
// pour compter les autres articles, puis on ne produit que le « I FEEL THE ZEROH ».
$lignesParCommande = [];
foreach ($rows as $row) {
    $lignesParCommande[(int) $row['order_id']][] = $row;
}

$commandes = [];
foreach ($lignesParCommande as $oid => $lignes) {
    $items = array_values(array_filter($lignes, 'zm_is_ifeelthezeroh_item'));
    if (!$items) {
        continue;
    }
    $premiere = $lignes[0];
    $commandes[$oid] = [
        'order_number' => $premiere['order_number'],
        'created_at'   => $premiere['created_at'],
        'full_name'    => $premiere['full_name'],
        'email'        => $premiere['email'],
        'status'       => $premiere['status'],
        'autres'       => count($lignes) - count($items),
        'items'        => $items,
    ];
}

$totalPieces = 0;
$totalAttente = 0;
foreach ($commandes as $c) {
    if (!zm_order_is_paid_and_validated(['status' => $c['status']])) {
        $totalAttente++;
    }
    foreach ($c['items'] as $it) {
        $totalPieces += (int) $it['quantity'];
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <h1 class="h3 mb-0">I FEEL THE ZEROH</h1>
    <p class="text-secondary small mb-0">Commandes payées, en attente de paiement ou de validation — production des pièces personnalisées.</p>
  </div>
  <div class="text-secondary small text-end">
    <?= count($commandes) ?> commande(s) — <?= $totalPieces ?> pièce(s)
    <?php if ($totalAttente > 0): ?>
      <br><span class="badge-status badge-amber"><?= $totalAttente ?> pas encore payée(s)</span>
    <?php endif; ?>
  </div>
</div>

<?php foreach ($commandes as $oid => $c): ?>
  <div class="panel mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
      <div>
        <p class="mb-1">
          <a href="<?= BASE_URL ?>/admin/order_view.php?id=<?= (int) $oid ?>" style="color:var(--zm-orange);text-decoration:none;">
            <strong><?= e($c['order_number']) ?></strong>
          </a>
          <span class="text-secondary small">— <?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></span>
        </p>
        <p class="text-secondary small mb-0"><?= e($c['full_name']) ?> — <?= e($c['email']) ?></p>
        <?php if ($c['autres'] > 0): ?>
          <p class="text-secondary small mb-0"><i class="bi bi-bag"></i> <?= (int) $c['autres'] ?> autre(s) article(s) dans cette commande</p>
        <?php endif; ?>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge-status <?= badge_couleur_statut($c['status']) ?>"><?= libelle_statut($c['status']) ?></span>
        <a
          href="<?= BASE_URL ?>/admin/api/order-svg-download.php?order_id=<?= (int) $oid ?>"
          class="btn btn-brand btn-sm"
          title="Télécharger les fichiers de production de tous les articles de cette commande">
          <i class="bi bi-download"></i> Fichier production
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-admin mb-0">
        <thead>
          <tr>
            <th>Taille</th>
            <th>Couleur(s)</th>
            <th>Noms de personnalisation</th>
            <th>Qté</th>
            <th style="width:140px;">Fichier</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($c['items'] as $item): ?>
            <?php
            // Aucune couleur enregistrée (anciennes commandes) = couleur par
            // défaut du motif sur la fiche produit.
            $couleurs = zm_item_couleurs($item);
            $couleurDefaut = !$couleurs;
            if ($couleurDefaut) {
                $couleurs = ['#F97316'];
            }
            ?>
            <tr>
              <td><strong><?= e((string) $item['size']) ?></strong></td>
              <td>
                <span class="d-inline-flex align-items-center gap-2 flex-wrap">
                  <?php foreach ($couleurs as $hex): ?>
                    <span style="display:inline-block;width:16px;height:16px;border-radius:4px;border:1px solid var(--zm-border);background:<?= e($hex) ?>;"></span>
                  <?php endforeach; ?>
                  <span class="small text-secondary"><?= $couleurDefaut ? '#F97316' : zm_format_couleur_motif($item) ?></span>
                </span>
                <?php if (($item['color_mode'] ?? '') === 'gradient'): ?>
                  <span class="badge-status badge-teal ms-1">Dégradé</span>
                <?php elseif ($couleurDefaut): ?>
                  <span class="badge-status badge-gray ms-1">Couleur par défaut</span>
                <?php endif; ?>
              </td>
              <td>
                <?php $noms = zm_get_personnalisation_noms($item); ?>
                <?php if ($noms): ?>
                  <?= e(implode(', ', $noms)) ?>
                <?php else: ?>
                  <span class="text-secondary small">—</span>
                <?php endif; ?>
              </td>
              <td><?= (int) $item['quantity'] ?></td>
              <td class="text-center">
                <a
                  href="<?= BASE_URL ?>/admin/api/order-svg-download.php?order_id=<?= (int) $oid ?>&amp;item_id=<?= (int) $item['id'] ?>"
                  class="btn btn-outline-brand btn-sm"
                  title="Télécharger les SVG de cet article (taille <?= e((string) $item['size']) ?>)">
                  <i class="bi bi-download"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<?php if (empty($commandes)): ?>
  <div class="panel">
    <p class="text-secondary mb-0">Aucune commande payée ou en attente de paiement « I FEEL THE ZEROH » pour le moment.</p>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
