<?php
require_once __DIR__ . '/includes/auth.php';
// zm_online_payments_enabled() : masque le bouton « Payer en ligne ».
require_once __DIR__ . '/../includes/paiement.php';
$titre_page = 'Paramètres — Admin';
$active_nav = 'settings';

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    set_setting('shop_name', trim($_POST['shop_name'] ?? SITE_NOM));
    set_setting('order_prefix', trim($_POST['order_prefix'] ?? 'ZM'));
    set_setting('low_stock_threshold', (string) (int) ($_POST['low_stock_threshold'] ?? 3));
    // Parcours de commande : compte Instagram où le client envoie son
    // récapitulatif, et email de notification des nouvelles commandes.
    set_setting('instagram_username', ltrim(trim($_POST['instagram_username'] ?? ''), '@'));
    // Paiements en ligne (Stripe / FedaPay) : masqués par défaut. Case à
    // cochée = on ré-affiche « Payer en ligne maintenant » au récapitulatif.
    set_setting('online_payments_enabled', !empty($_POST['online_payments_enabled']) ? '1' : '0');

    // Coordonnées de paiement : envoyées au client dans l'email de validation
    // de sa commande, selon le mode de paiement qu'il a choisi.
    foreach ([
        'pay_mobile_money_number', 'pay_mobile_money_name',
        'pay_wero_number', 'pay_wero_name',
        'pay_virement_iban', 'pay_virement_bic', 'pay_virement_name',
        'pay_paypal_email',
    ] as $clePaiement) {
        // Seulement si le champ est présent : le formulaire 2FA poste aussi
        // sur cette page et ne doit pas vider les coordonnées.
        if (array_key_exists($clePaiement, $_POST)) {
            set_setting($clePaiement, trim((string) $_POST[$clePaiement]));
        }
    }

    $saved = true;
}

// ---------------------------------------------------------------------
// 2FA TOTP : activer / confirmer / désactiver pour le compte connecté.
// ---------------------------------------------------------------------
$stmtMe = db()->prepare('SELECT id, username, totp_secret, totp_enabled FROM admin_users WHERE id = :id');
$stmtMe->execute(['id' => $_SESSION['admin_id']]);
$me = $stmtMe->fetch();
$twofaEnabled = zm_totp_is_enabled($me);
$twofaMessage = null;
$twofaSecret = null;
$twofaQr = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    if (!empty($_POST['action_2fa_enable']) && !$twofaEnabled) {
        // Générer un secret et le garder en attente : l'activation n'est effective
        // qu'après saisie d'un code TOTP valide (action_2fa_confirm).
        $secret = zm_totp_secret();
        $_SESSION['twofa_pending_secret'] = $secret;
        $_SESSION['twofa_pending_user_id'] = (int) $_SESSION['admin_id'];
        $twofaSecret = $secret;
        $twofaQr = zm_totp_qr_url($me['username'], $secret);
        $twofaMessage = 'Scannez le QR code avec votre application d\'authentification, puis saisissez le code à 6 chiffres pour activer la 2FA.';
    } elseif (!empty($_POST['action_2fa_confirm']) && !$twofaEnabled) {
        $secret = $_SESSION['twofa_pending_secret'] ?? '';
        if ($secret !== '' && (int) ($_SESSION['twofa_pending_user_id'] ?? 0) === (int) $_SESSION['admin_id']
            && zm_totp_verify($secret, trim($_POST['totp_code'] ?? ''))) {
            db()->prepare('UPDATE admin_users SET totp_secret = :secret, totp_enabled = 1 WHERE id = :id')
                ->execute(['secret' => $secret, 'id' => $_SESSION['admin_id']]);
            unset($_SESSION['twofa_pending_secret'], $_SESSION['twofa_pending_user_id']);
            $twofaEnabled = true;
            $twofaMessage = 'La 2FA est activée. Un code TOTP vous sera demandé à chaque connexion.';
        } else {
            $twofaMessage = 'Code de vérification invalide. La 2FA n\'a pas été activée.';
        }
    } elseif (!empty($_POST['action_2fa_disable']) && $twofaEnabled) {
        db()->prepare('UPDATE admin_users SET totp_secret = NULL, totp_enabled = 0 WHERE id = :id')
            ->execute(['id' => $_SESSION['admin_id']]);
        unset($_SESSION['twofa_pending_secret'], $_SESSION['twofa_pending_user_id']);
        $twofaEnabled = false;
        $twofaMessage = 'La 2FA a été désactivée.';
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4">Paramètres</h1>

<?php if ($saved): $toasts[] = ['message' => 'Paramètres enregistrés.', 'variant' => 'success']; endif; ?>

<?php /* Les deux cartes sont alignées : boutique à gauche, parcours &
       Instagram à droite. Un SEUL formulaire les enveloppe (le backend
       enregistre déjà tous les champs dans le même POST), donc un seul
       bouton « Enregistrer » — deux boutons auraient enregistré les deux
       cartes d'un coup, ce qui serait trompeur. */ ?>
<form method="post">
  <?= csrf_field() ?>

  <div class="row g-4">
    <!-- Colonne gauche : identité de la boutique -->
    <div class="col-lg-6">
      <div class="panel h-100">
        <h3 class="h6">Boutique</h3>

        <label class="form-label">Nom de la boutique</label>
        <input type="text" name="shop_name" class="form-control mb-3" value="<?= e(get_setting('shop_name', SITE_NOM)) ?>">

        <label class="form-label">Préfixe des numéros de commande</label>
        <input type="text" name="order_prefix" class="form-control mb-3" value="<?= e(get_setting('order_prefix', 'ZM')) ?>">

        <label class="form-label">Seuil d'alerte stock bas</label>
        <input type="number" name="low_stock_threshold" class="form-control mb-0" min="0" value="<?= e(get_setting('low_stock_threshold', '3')) ?>">
      </div>
    </div>

    <!-- Colonne droite : parcours de commande & Instagram -->
    <div class="col-lg-6">
      <div class="panel h-100">
        <h3 class="h6">Parcours de commande &amp; Instagram</h3>
        <p class="text-secondary small">
          Le client choisit son mode de paiement dans le panier, valide un récapitulatif, puis nous envoie
          ce récapitulatif sur la messagerie Instagram du site. Comme rien ne nous oblige à ouvrir
          Instagram, chaque nouvelle commande validée est <strong>aussi envoyée par email</strong> à
          l'adresse de l'entreprise <strong><?= e(MAIL_FROM) ?></strong> (définie dans
          <code>includes/config.php</code>, la même que celle qui écrit aux clients) : aucune commande
          n'est perdue, même si le client n'envoie pas son message.
        </p>

        <label class="form-label">Compte Instagram du site</label>
        <div class="input-group mb-2">
          <span class="input-group-text">@</span>
          <input type="text" name="instagram_username" class="form-control" placeholder="zerohmova" value="<?= e(get_setting('instagram_username', '')) ?>">
        </div>
        <p class="form-text mb-3">Utilisé pour le lien « Ouvrir la messagerie Instagram » et le bouton de partage.</p>

        <div class="form-check form-switch mb-2">
          <input class="form-check-input" type="checkbox" name="online_payments_enabled" id="online_payments_enabled" value="1"<?= zm_online_payments_enabled() ? ' checked' : '' ?>>
          <label class="form-check-label" for="online_payments_enabled">Activer les paiements en ligne</label>
        </div>
        <p class="form-text mb-0">
          Désactivé par défaut : le client règle sa commande avec la boutique sur la messagerie Instagram.
          À cocher, le bouton « Payer en ligne maintenant » réapparaît dans le récapitulatif (carte Stripe,
          Mobile Money FedaPay).
        </p>
      </div>
    </div>
  </div>

  <!-- Coordonnées de paiement : le client les reçoit dans l'email de
       validation de sa commande, selon le mode de paiement choisi.
       Un champ vide n'est pas affiché dans l'email. -->
  <div class="row g-4 mt-1">
    <div class="col-12">
      <div class="panel">
        <h3 class="h6">Coordonnées de paiement</h3>
        <p class="text-secondary small mb-3">
          Ces informations sont envoyées au client dans l'email de validation de sa commande,
          selon le mode de paiement qu'il a choisi. Un champ laissé vide n'est pas affiché.
        </p>

        <div class="row g-4">
          <div class="col-lg-6">
            <h4 class="h6">Mobile Money</h4>
            <label class="form-label">Numéro</label>
            <input type="text" name="pay_mobile_money_number" class="form-control mb-3" placeholder="+229 01 96 47 50 14" value="<?= e(get_setting('pay_mobile_money_number')) ?>">
            <label class="form-label">Nom du bénéficiaire</label>
            <input type="text" name="pay_mobile_money_name" class="form-control mb-0" placeholder="Rivaldo LOUPEDA" value="<?= e(get_setting('pay_mobile_money_name')) ?>">
          </div>

          <div class="col-lg-6">
            <h4 class="h6">Wero</h4>
            <label class="form-label">Numéro</label>
            <input type="text" name="pay_wero_number" class="form-control mb-3" placeholder="0669194425" value="<?= e(get_setting('pay_wero_number')) ?>">
            <label class="form-label">Nom du bénéficiaire</label>
            <input type="text" name="pay_wero_name" class="form-control mb-0" placeholder="Marek Peters" value="<?= e(get_setting('pay_wero_name')) ?>">
          </div>

          <div class="col-lg-6">
            <h4 class="h6">Virement bancaire</h4>
            <label class="form-label">IBAN</label>
            <input type="text" name="pay_virement_iban" class="form-control mb-3" placeholder="FR76 1451 8292 6709 6392 0604 107" value="<?= e(get_setting('pay_virement_iban')) ?>">
            <label class="form-label">BIC</label>
            <input type="text" name="pay_virement_bic" class="form-control mb-3" placeholder="FTNOFRP1XXX" value="<?= e(get_setting('pay_virement_bic')) ?>">
            <label class="form-label">Nom du bénéficiaire</label>
            <input type="text" name="pay_virement_name" class="form-control mb-0" placeholder="Cyrus Peters" value="<?= e(get_setting('pay_virement_name')) ?>">
          </div>

          <div class="col-lg-6">
            <h4 class="h6">PayPal</h4>
            <label class="form-label">Email PayPal</label>
            <input type="email" name="pay_paypal_email" class="form-control mb-3" placeholder="gillesmoyengoua21@gmail.com" value="<?= e(get_setting('pay_paypal_email')) ?>">
            <p class="form-text mb-0">
              Le client ne reçoit pas d'adresse de paiement : l'email l'invite à vous contacter
              à cette adresse pour recevoir la demande de paiement PayPal.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-4">
    <button type="submit" class="btn btn-brand">Enregistrer</button>
  </div>
</form>

<!-- ---------------------------------------------------------------------
     2FA (TOTP / Google Authenticator) — sécurisation du compte admin
     --------------------------------------------------------------------- -->
<div class="row g-4 mt-5">
  <div class="col-lg-6">
    <div class="panel h-100">
      <h3 class="h6">Vérification en deux étapes (2FA)</h3>
      <p class="text-secondary small">
        Quand la 2FA est activée, le mot de passe ne suffit plus : un code à 6 chiffres
        (généré par Google Authenticator ou équivalent) est demandé à chaque connexion.
      </p>

      <?php if ($twofaMessage): $toasts[] = ['message' => e($twofaMessage), 'variant' => 'success', 'delay' => 5000]; endif; ?>

      <?php if (!$twofaEnabled): ?>
        <form method="post" class="mb-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action_2fa_enable" value="1">
          <button type="submit" class="btn btn-brand">Activer la 2FA</button>
          <p class="form-text small">Un QR code et une clé secrète s'afficheront pour configurer votre application.</p>
        </form>
      <?php else: ?>
        <form method="post" class="mb-3" onsubmit="return confirm('Désactiver la 2FA ? Votre compte sera alors protégé uniquement par le mot de passe.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action_2fa_disable" value="1">
          <button type="submit" class="btn btn-outline-danger">Désactiver la 2FA</button>
        </form>
        <p class="text-success small"><i class="bi bi-shield-check"></i> La 2FA est activée pour ce compte.</p>
      <?php endif; ?>

      <?php if ($twofaSecret && $twofaQr): ?>
        <div class="mt-4">
          <h4 class="h6">Configurer votre application</h4>
          <img src="<?= e($twofaQr) ?>" alt="QR Code 2FA" style="max-width:200px; border:1px solid var(--zm-border); padding:8px; background:#fff;">
          <p class="mt-2"><strong>Clé secrète :</strong> <code><?= e($twofaSecret) ?></code></p>
          <form method="post" class="mt-3" style="max-width:340px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action_2fa_confirm" value="1">
            <label class="form-label">Saisissez le code à 6 chiffres pour activer</label>
            <input type="text" name="totp_code" class="form-control mb-3" inputmode="numeric" maxlength="6" pattern="\d{6}" required autofocus>
            <button type="submit" class="btn btn-brand">Activer la 2FA</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
