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

$itemsStmt = db()->prepare('SELECT product_name, size, quantity, subtotal FROM order_items WHERE order_id = :id ORDER BY id');
$itemsStmt->execute(['id' => $order['id']]);
$items = $itemsStmt->fetchAll();

// Message déjà persisté à la validation ; on le régénère si la colonne n'existe
// pas encore (base non migrée) ou si le contenu est vide.
$message = (string) ($order['instagram_message'] ?? '');
if ($message === '') {
    $message = zm_build_instagram_message($order, $items);
}

$titre_page = 'Commande envoyée — ' . SITE_NOM;
$estRetrait = zm_order_is_pickup($order);
$shop = get_setting('shop_name', SITE_NOM);
$username = zm_instagram_username();
// Lien de DM Instagram : ig.me/m/<compte> ouvre directement la conversation
// avec le compte. Attention : ce lien NE pré-remplit PAS le message (Meta
// n'accepte qu'un paramètre « ?ref= » de tracking) — d'où le bouton de
// partage natif et la copie automatique ci-dessous.
$dmLien = $username !== '' ? 'https://ig.me/m/' . rawurlencode($username) : 'https://www.instagram.com/';

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; padding-bottom:80px;">
  <div class="row justify-content-center">
    <div class="col-lg-7">

      <div class="zm-panel-card text-center" data-aos="zoom-in">
        <div class="display-3 text-success mb-3"><i class="bi bi-check-circle"></i></div>
        <h1 class="h3 mb-2">Merci <?= e($order['full_name']) ?> !</h1>
        <p class="text-secondary">Ta commande a bien été <strong>envoyée</strong> à la boutique.</p>
        <p class="zm-price fs-3"><?= e($order['order_number']) ?></p>

        <div class="zm-recap-block text-start mt-4">
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-person"></i> Nom complet</span>
            <span class="zm-recap-value"><?= e($order['full_name']) ?></span>
          </div>
          <?php if ($estRetrait): ?>
            <div class="zm-recap-row">
              <span class="zm-recap-label"><i class="bi bi-bag-check"></i> Mode de retrait</span>
              <span class="zm-recap-value">
                <strong>Retrait en main propre</strong><br>
                <small class="text-secondary">Le lieu et l'horaire te seront communiqués sur la messagerie Instagram.</small>
              </span>
            </div>
          <?php else: ?>
            <div class="zm-recap-row">
              <span class="zm-recap-label"><i class="bi bi-truck"></i> Adresse de livraison</span>
              <span class="zm-recap-value">
                <?= e($order['address']) ?><br>
                <?= e(trim($order['postal_code'] . ' ' . $order['city'])) ?><br>
                <?= e($order['country']) ?>
              </span>
            </div>
          <?php endif; ?>
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-wallet2"></i> Mode de paiement</span>
            <span class="zm-recap-value fw-bold"><?= e(zm_payment_method_label($order['payment_method'] ?? null)) ?></span>
          </div>
          <div class="zm-recap-row">
            <span class="zm-recap-label"><i class="bi bi-cash-stack"></i> Montant de la commande</span>
            <span class="zm-recap-value fw-bold zm-recap-total"><?= e(format_prix((float) $order['total'])) ?></span>
          </div>
        </div>

        <div class="alert alert-warning mt-4 text-start" style="border-radius:10px;">
          <div class="fw-bold mb-2"><i class="bi bi-instagram me-1"></i> Étape suivante : la messagerie Instagram</div>
          <p class="mb-2">
            Ta commande est enregistrée chez nous. Pour la <strong>finaliser et la payer</strong>, envoie-nous
            ce récapitulatif sur la messagerie Instagram du site :
          </p>
          <?php if ($username !== ''): ?>
            <p class="mb-2">Compte à contacter : <strong>@<?= e($username) ?></strong></p>
          <?php endif; ?>
          <ol class="mb-2 ps-3 small">
            <li>Sur mobile, tape <strong>Partager sur Instagram</strong> : le message s'ouvre <em>déjà écrit</em> dans la conversation, il ne reste qu'à appuyer sur <strong>Envoyer</strong>.</li>
            <li>Sur ordinateur, clique sur <strong>Copier le message</strong> puis colle-le (Ctrl+V) dans la conversation ouverte par le bouton ci-dessous.</li>
            <li>Nous confirmons la disponibilité, le délai et le règlement avec toi sur place.</li>
          </ol>
        </div>

        <!-- Message prêt à envoyer : affiché en clair pour que le client
             puisse le copier même si le lien Instagram ne s'ouvre pas. -->
        <div class="zm-msg-box text-start">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small"><i class="bi bi-chat-left-text me-1"></i> Ton message</strong>
            <button type="button" class="btn btn-sm btn-outline-brand" id="copy-message">
              <i class="bi bi-clipboard me-1"></i>Copier le message
            </button>
          </div>
          <pre class="zm-msg-content" id="order-message"><?= e($message) ?></pre>
        </div>

        <div class="d-grid gap-2 mt-3">
          <!-- Bouton prioritaire sur mobile : le partage natif ouvre Instagram
               avec le message DÉJÀ REMPLI (Web Share API). C'est la seule
               façon d'obtenir un pré-remplissage, et uniquement sur mobile. -->
          <button type="button" class="btn btn-brand btn-lg d-none" id="share-btn">
            <i class="bi bi-send me-2"></i>Partager sur Instagram
          </button>
          <a href="<?= e($dmLien) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-brand btn-lg" id="dm-btn">
            <i class="bi bi-instagram me-2"></i>Ouvrir la messagerie Instagram<?= $username !== '' ? ' (@' . e($username) . ')' : '' ?>
          </a>
          <a href="<?= e(zm_instagram_profile_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i>Ouvrir le compte Instagram du site
          </a>
        </div>

        <div class="d-flex flex-column flex-sm-row gap-2 mt-4 zm-action-row">
          <a href="<?= BASE_URL ?>/suivi.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-brand flex-fill">
            <i class="bi bi-box-seam me-2"></i>Suivre ma commande
          </a>
          <a href="<?= BASE_URL ?>/boutique.php" class="btn zm-btn-ghost flex-fill">
            <i class="bi bi-bag me-2"></i>Retour à la boutique
          </a>
        </div>

        <p class="small text-secondary text-center mt-3 mb-0">
          Un récapitulatif a également été envoyé à <?= e($order['email']) ?>.
        </p>
      </div>

    </div>
  </div>
</div>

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
        copyBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Copié !';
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

  // Partage natif (Web Share API) : c'est le SEUL moyen d'obtenir un
  // message pré-rempli dans Instagram. Disponible sur mobile uniquement, et
  // seulement en contexte sécurisé (HTTPS) — d'où l'affichage conditionnel.
  var shareBtn = document.getElementById('share-btn');
  if (shareBtn && navigator.share) {
    shareBtn.classList.remove('d-none');
    shareBtn.addEventListener('click', function () {
      navigator.share({
        title: <?= json_encode('Commande ' . $order['order_number'], JSON_UNESCAPED_UNICODE) ?>,
        // On partage le message COMPLET (numéro, adresse, montant, paiement),
        // pas seulement la phrase d'accroche : c'est ce que la boutique doit
        // recevoir pour traiter la commande.
        text: text
      }).catch(function () { /* partage annulé par le client */ });
    });
  }
});
</script>

<?php require __DIR__ . '/includes/site-footer.php'; ?>

