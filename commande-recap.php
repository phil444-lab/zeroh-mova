<?php
/**
 * ZEROH MOVA — Récapitulatif de commande (avant validation).
 *
 * Étape 2 du nouveau parcours : le client vient de cliquer « Passer commande »
 * dans le panier. On lui affiche une BOÎTE de résumé (nom complet, adresse de
 * livraison, montant, numéro de commande, mode de paiement) et deux actions :
 *   - « Valider ma commande »  → api/confirm_order.php → commande-validee.php
 *   - « Modifier ma commande » → panier.php (la commande fantôme est supprimée)
 *
 * Sécurité : la commande n'est affichée que si elle appartient à la session
 * courante (clé $_SESSION['recap_order']) ou au client connecté. Un numéro de
 * commande est court et devinable : ce garde est indispensable.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/paiement.php';

$orderNumber = trim($_GET['order'] ?? ($_POST['order'] ?? ''));
if ($orderNumber === '') {
    redirect(BASE_URL . '/panier.php');
}

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    redirect(BASE_URL . '/panier.php');
}

// Le client ne peut valider que SA commande en cours de création.
$customer = current_customer();
$ownsOrder = ($_SESSION['recap_order'] ?? null) === $orderNumber
    || ($customer && (int) $order['customer_id'] === (int) $customer['id']);

if (!$ownsOrder) {
    redirect(BASE_URL . '/panier.php');
}

// Commande déjà validée → on renvoie directement vers la confirmation.
if ($order['status'] !== 'pending_payment') {
    redirect(BASE_URL . '/commande-validee.php?order=' . urlencode($orderNumber));
}

$itemsStmt = db()->prepare('SELECT product_name, size, quantity, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
$itemsStmt->execute(['id' => $order['id']]);
$items = $itemsStmt->fetchAll();

$titre_page = t('commande.recap.titre') . ' — ' . SITE_NOM;
$erreur = $_SESSION['recap_error'] ?? null;
unset($_SESSION['recap_error']);

$estRetrait = zm_order_is_pickup($order);
$adresseLigne = trim($order['address'] . (!empty($order['district']) ? ', ' . $order['district'] : ''));
$villeLigne   = trim($order['postal_code'] . ' ' . $order['city']);

// Libellé du mode de paiement, traduit ici : le catalogue partagé
// (zm_payment_methods) reste en français pour l'administration.
$methodePaiement = trim((string) ($order['payment_method'] ?? ''));
if ($methodePaiement === '') {
    $labelPaiement = t('paiement.non_precise');
} elseif (array_key_exists($methodePaiement, zm_payment_method_labels())) {
    $labelPaiement = t('paiement.methode.' . $methodePaiement);
} else {
    // Slug inconnu (commande ancienne) : on garde le libellé tel quel.
    $labelPaiement = zm_payment_method_label($methodePaiement);
}

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <p class="zm-breadcrumb">
    <a href="<?= BASE_URL ?>/index.php"><?= t('breadcrumb.accueil') ?></a>
    <span class="sep">/</span>
    <a href="<?= BASE_URL ?>/panier.php"><?= t('panier.mon_panier') ?></a>
    <span class="sep">/</span>
    <span class="current"><?= t('breadcrumb.recapitulatif') ?></span>
  </p>
  <h1 class="zm-section-title" data-aos="fade-up"><?= t('commande.recap.titre') ?></h1>

  <?php if ($erreur): ?>
    <div data-zm-flash="<?= e($erreur) ?>" data-zm-flash-type="error" hidden></div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-lg-8">

      <!-- Boîte de récapitulatif : élément central du parcours. -->
      <div class="zm-panel-card zm-recap-card" data-aos="zoom-in">
        <div class="text-center mb-4">
          <div class="display-4 text-warning mb-2"><i class="bi bi-clipboard-check"></i></div>
          <h2 class="h4 mb-1"><?= t('commande.recap.verifier') ?></h2>
          <p class="text-secondary small mb-0"><?= t('commande.recap.label_commande') ?> <strong><?= e($order['order_number']) ?></strong></p>
        </div>

        <div class="zm-recap-block">
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-person"></i> <?= t('commande.recap.label_nom') ?></span>
            <span class="zm-recap-value"><?= e($order['full_name']) ?></span>
          </div>
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-telephone"></i> <?= t('commande.recap.label_telephone') ?></span>
            <span class="zm-recap-value"><?= e($order['phone']) ?></span>
          </div>
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-envelope"></i> <?= t('commande.recap.label_email') ?></span>
            <span class="zm-recap-value"><?= e($order['email']) ?></span>
          </div>
        </div>

        <div class="zm-recap-block">
          <?php if ($estRetrait): ?>
            <!-- Retrait : aucune adresse de livraison. L'adresse de l'entrepôt
                 n'est pas communiquée au client (choix de la boutique) : on
                 affiche seulement le mode de retrait. -->
            <div class="zm-recap-row">
              <span class="zm-recap-label"><i class="bi bi-bag-check"></i> <?= t('commande.recap.label_retrait') ?></span>
              <span class="zm-recap-value">
                <strong><?= t('commande.recap.retrait_main_propre') ?></strong><br>
                <small class="text-secondary"><?= t('commande.recap.retrait_info') ?></small>
              </span>
            </div>
            <div class="zm-recap-row">
              <span class="zm-recap-label"><i class="bi bi-truck"></i> <?= t('commande.recap.label_livraison') ?></span>
              <span class="zm-recap-value"><?= t('commande.recap.livraison_aucune') ?></span>
            </div>
          <?php else: ?>
            <div class="zm-recap-row">
              <span class="zm-recap-label"><i class="bi bi-truck"></i> <?= t('commande.recap.label_adresse') ?></span>
              <span class="zm-recap-value">
                <?= e($adresseLigne) ?><br>
                <?= e($villeLigne) ?><br>
                <?= e($order['country']) ?>
              </span>
            </div>
          <?php endif; ?>
        </div>

        <div class="zm-recap-block">
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-hash"></i> <?= t('commande.recap.label_numero') ?></span>
            <span class="zm-recap-value fw-bold"><?= e($order['order_number']) ?></span>
          </div>
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-wallet2"></i> <?= t('commande.recap.label_paiement') ?></span>
            <span class="zm-recap-value fw-bold"><?= e($labelPaiement) ?></span>
          </div>
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-cash-stack"></i> <?= t('commande.recap.label_montant') ?></span>
            <span class="zm-recap-value fw-bold zm-recap-total"><?= e(format_prix((float) $order['total'])) ?></span>
          </div>
        </div>

        <div class="zm-recap-block">
          <div class="zm-recap-label mb-2"><i class="bi bi-bag"></i> <?= t('commande.recap.label_articles') ?></div>
          <div class="table-responsive">
            <table class="table zm-table mb-0">
              <thead><tr><th><?= t('commande.recap.table_article') ?></th><th><?= t('commande.recap.table_taille') ?></th><th><?= t('commande.recap.table_noms') ?></th><th><?= t('commande.recap.table_couleur') ?></th><th><?= t('commande.recap.table_qte') ?></th><th class="text-end"><?= t('commande.recap.table_sous_total') ?></th></tr></thead>
              <tbody>
                <?php foreach ($items as $item): ?>
                  <tr>
                    <td><?= e($item['product_name']) ?></td>
                    <td><?= e($item['size']) ?></td>
                    <td><?= zm_format_personnalisation_noms($item) ?></td>
                    <td><?= zm_format_couleur_motif_recap($item) ?></td>
                    <td><?= (int) $item['quantity'] ?></td>
                    <td class="text-end"><?= e(format_prix((float) $item['subtotal'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="zm-summary mt-3">
          <div class="row-line"><span><?= t('commande.recap.resume_sous_total') ?></span><span><?= e(format_prix((float) $order['subtotal'])) ?></span></div>
          <?php if ((float) $order['discount_amount'] > 0): ?>
            <div class="row-line text-success"><span><?= t('commande.recap.resume_reduction') ?></span><span>&minus;<?= e(format_prix((float) $order['discount_amount'])) ?></span></div>
          <?php endif; ?>
          <div class="row-line">
            <span><?= t('commande.recap.resume_livraison') ?><?= !empty($order['shipping_carrier']) ? ' <small class="text-secondary">(' . e($order['shipping_carrier']) . ')</small>' : '' ?></span>
            <span><?= (float) $order['shipping_fee'] > 0 ? e(format_prix((float) $order['shipping_fee'])) : t('commande.recap.resume_offerte') ?></span>
          </div>
          <div class="row-line total"><span><?= t('commande.recap.resume_total') ?></span><span><?= e(format_prix((float) $order['total'])) ?></span></div>
        </div>

        <div class="d-flex align-items-center mt-3 mb-3 p-3" style="background:rgba(255,193,7,0.12); border:1px solid rgba(255,193,7,0.45); border-radius:8px; color:#7a5a00;">
          <i class="bi bi-exclamation-triangle me-2"></i>
          <span class="small fw-semibold"><?= t('commande.recap.remboursement_titre') ?></span>
          <span class="small"><?= t('commande.recap.remboursement_texte') ?></span>
        </div>

        <form method="post" action="<?= BASE_URL ?>/api/confirm_order.php" class="mt-4" id="recap-form">
          <?= csrf_field() ?>
          <input type="hidden" name="order" value="<?= e($order['order_number']) ?>">
          <button type="submit" class="btn btn-brand w-100 btn-lg" id="recap-validate">
            <i class="bi bi-check2-circle me-2"></i><?= t('commande.recap.btn_valider') ?>
          </button>
        </form>

        <div class="d-flex flex-column flex-sm-row gap-2 mt-3">
          <a href="<?= BASE_URL ?>/panier.php" class="btn btn-outline-secondary flex-fill">
            <i class="bi bi-arrow-left me-1"></i> <?= t('commande.recap.btn_modifier') ?>
          </a>
          <?php /* Les pages de paiement en ligne (carte via Stripe, Mobile
                   Money via FedaPay) sont CONSERVÉES, mais masquées tant que
                   le réglage « online_payments_enabled » est désactivé : le
                   règlement se fait pour l'instant sur la messagerie
                   Instagram. Basculez le réglage dans Admin → Paramètres pour
                   les ré-afficher. */ ?>
          <?php if (zm_online_payments_enabled()): ?>
            <a href="<?= BASE_URL ?>/payment-method.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-outline-brand flex-fill">
              <i class="bi bi-credit-card me-1"></i> <?= t('commande.recap.btn_payer') ?>
            </a>
          <?php endif; ?>
        </div>

        <p class="small text-secondary text-center mt-3 mb-0">
          <i class="bi bi-shield-lock"></i>
          <?= t('commande.recap.info_validation') ?>
        </p>
      </div>

    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
