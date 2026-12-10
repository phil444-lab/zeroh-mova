<?php
/**
 * ZEROH MOVA — Confirmation de commande (nouveau parcours).
 *
 * Affichee après la validation du récapitulatif (api/confirm_order.php).
 * Elle dit explicitement au client que sa commande a été envoyée et
 * l'invite à poursuivre sur la messagerie Instagram du compte du site.
 *
 * IMPORTANT — pourquoi le client envoie-t-il le message lui-même ?
 * Instagram n'expose AUCUNE API publique permettant à un site web d'écrire
 * dans la boîte de réception d'un compte. La seule voie officielle est
 * l'Instagram Messaging API (compte professionnel + Page Facebook liée +
 * app Meta + permissions reviewers) : c'est une intégration Instagram, pas
 * un « bot », mais elle demande une validation Meta. Sans elle, la solution
 * sans bot est : message pré-composé côté serveur + ouverture du DM Instagram
 * (lien ig.me/m/<compte> qui pré-remplit le message) ou copie du message.
 * C'est ce que fait cette page, avec en plus un email de notification à
 * l'admin en filet de sécurité.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/paiement.php';

$orderNumber = trim($_GET['order'] ?? '');
if ($orderNumber === '') {
    redirect(BASE_URL . '/boutique.php');
}

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
$stmt->execute(['n' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    redirect(BASE_URL . '/boutique.php');
}

// Accès autorisé : le client connecté propriétaire, ou le visiteur dont la
// commande vient d'être validée dans cette session.
$customer = current_customer();
$autorise = ($customer && (int) $order['customer_id'] === (int) $customer['id'])
    || ($_SESSION['last_confirmed_order'] ?? null) === $orderNumber;
if (!$autorise) {
    redirect(BASE_URL . '/panier.php');
}

// Commande pas encore validée (retour arrière avant le POST) : on renvoie
// vers le récapitulatif tant qu'il est encore lisible.
if ($order['status'] === 'pending_payment') {
    redirect(BASE_URL . '/commande-recap.php?order=' . urlencode($orderNumber));
}

// Autorise le rafraîchissement de la page et le retour depuis l'admin.
$_SESSION['last_confirmed_order'] = $orderNumber;

$itemsStmt = db()->prepare('SELECT product_name, size, quantity, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
$itemsStmt->execute(['id' => $order['id']]);
$items = $itemsStmt->fetchAll();

// Message déjà persisté à la validation ; on le régénère si la colonne n'existe
// pas encore (base non migrée) ou si le contenu est vide.
$message = (string) ($order['instagram_message'] ?? '');
if ($message === '') {
    $message = zm_build_instagram_message($order, $items);
}

$titre_page = t('commande.validee.titre') . ' — ' . SITE_NOM;
$shop = get_setting('shop_name', SITE_NOM);
$username = zm_instagram_username();
// Lien de DM Instagram : ig.me/m/<compte> ouvre directement la conversation
// avec le compte. Attention : ce lien NE pré-remplit PAS le message (Meta
// n'accepte qu'un paramètre « ?ref= » de tracking) — d'où la copie
// automatique du message au clic ci-dessous.
$dmLien = $username !== '' ? 'https://ig.me/m/' . rawurlencode($username) : 'https://www.instagram.com/';

// Où envoyer le client pour le suivi de SA commande ?
//  - client connecté → son tableau de bord, où ses commandes sont déjà
//    listées ;
//  - client invité  → la page de suivi publique.
// Le numéro voyage dans l'URL (`?order=`) et les deux pages chargent la
// commande au premier affichage : la carte de suivi est donc déjà là quand
// le client arrive, sans qu'il ait à cliquer sur « Rechercher ». L'email,
// lui, ne transite JAMAIS dans l'URL (il resterait dans l'historique du
// navigateur et fuiterait en en-tête Referer) : c'est la session, posée à
// la validation, qui prouve au client invité qu'il a bien accès à CETTE
// commande qu'il vient d'effectuer.
$lienSuivi = $customer
    ? BASE_URL . '/account/dashboard.php?order=' . urlencode($order['order_number'])
    : BASE_URL . '/suivi.php?order=' . urlencode($order['order_number']);

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; padding-bottom:80px;">
  <div class="row justify-content-center">
    <div class="col-lg-7">

      <div class="zm-panel-card text-center" data-aos="zoom-in">
        <div class="display-3 text-success mb-3"><i class="bi bi-check-circle"></i></div>
        <h1 class="h3 mb-2"><?= sprintf(t('commande.validee.merci'), e($order['full_name'])) ?></h1>
        <p class="text-secondary"><?= t('commande.validee.envoyee') ?></p>
        <p class="zm-price fs-3"><?= e($order['order_number']) ?></p>

        <!-- Le client n'est plus envoyé sur Instagram : les coordonnées de
             paiement arrivent dans l'email de validation de commande. -->
        <p class="text-secondary">
          <i class="bi bi-envelope-check me-1"></i>
          <?= t('commande.validee.paiement_email') ?>
        </p>

        <!-- Pas de récapitulatif ici (nom, adresse, paiement, montant) : toutes
             ces informations sont déjà reprises mot pour mot dans le message
             ci-dessous, que le client doit copier. Les afficher deux fois
             obligeait à faire défiler avant d'atteindre le message — sur
             mobile, la zone à copier arrivait hors de l'écran. -->

        <!-- Désactivé : le message Instagram n'est plus demandé au client.
        <div class="zm-msg-box text-start">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small"><i class="bi bi-chat-left-text me-1"></i> <?= t('commande.validee.label_message') ?></strong>
            <button type="button" class="btn btn-sm btn-outline-brand" id="copy-message">
              <i class="bi bi-clipboard me-1"></i> <?= t('commande.validee.btn_copier') ?>
            </button>
          </div>
          <pre class="zm-msg-content" id="order-message"><?= e($message) ?></pre>
        </div>
        -->

        <div class="d-grid gap-2 mt-3">
          <!-- Désactivé : plus d'ouverture de la messagerie Instagram.
          <a href="<?= e($dmLien) ?>" target="_blank" rel="noopener noreferrer" class="zm-btn-instagram" id="dm-btn">
            <i class="bi bi-instagram"></i> <?= t('commande.validee.btn_instagram') ?>
          </a>
          -->

          <!-- Suivi de la commande. La destination est calculée côté serveur
               ($lienSuivi) : un client connecté va dans son espace, un client
               invité sur la page de suivi publique. Les deux lisent `?order=`
               et affichent la carte de suivi immédiatement. -->
          <a href="<?= e($lienSuivi) ?>" class="btn btn-outline-brand btn-lg">
            <i class="bi bi-box-seam me-2"></i> <?= t('commande.validee.btn_suivre') ?>
          </a>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Désactivé : plus de copie de message ni d'ouverture Instagram sur cette page.
<script>
document.addEventListener('DOMContentLoaded', function () {
  var message = document.getElementById('order-message');
  if (!message) return;
  var text = message.textContent;

  // Copie dans le presse-papiers, avec repli pour les navigateurs anciens
  // ou les contextes non sécurisés, où l'API Clipboard est refusée.
  function copyToClipboard() {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'absolute';
      ta.style.left = '-9999px';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); } catch (e) { /* rien de plus à faire */ }
      document.body.removeChild(ta);
      resolve();
    });
  }

  var copyBtn = document.getElementById('copy-message');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      copyToClipboard().then(function () {
        var initial = copyBtn.innerHTML;
        copyBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i> ' . t('commande.validee.copie_ok') . '';
        setTimeout(function () { copyBtn.innerHTML = initial; }, 2500);
      });
    });
  }

  // Le lien ig.me ouvre la conversation mais NE PEUT PAS la remplir (Meta
  // n'accepte qu'un paramètre ?ref= de tracking). On fait donc le maximum
  // de notre côté : le clic sur ce bouton COPIE aussi le message, pour que
  // le client n'ait plus qu'à coller dans Instagram.
  var dmBtn = document.getElementById('dm-btn');
  if (dmBtn) {
    dmBtn.addEventListener('click', function () {
      copyToClipboard();
    });
  }
});
</script>
-->

<?php require __DIR__ . '/includes/site-footer.php'; ?>

