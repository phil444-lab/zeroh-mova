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

    $saved = true;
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

  <div class="mt-4">
    <button type="submit" class="btn btn-brand">Enregistrer</button>
  </div>
</form>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
