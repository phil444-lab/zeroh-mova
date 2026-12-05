<?php
require_once __DIR__ . '/includes/functions.php';
// Catalogue des modes de paiement + génération du message Instagram.
require_once __DIR__ . '/includes/paiement.php';

// Initialiser le token CSRF en session
csrf_token();

// Retour de paiement (Stripe ou FedaPay) : on récupère la commande mémorisée
// à la création de la session pour déterminer quoi faire du panier.
//  - payée → on vide panier + coupon (une seule fois).
//  - annulée / refusée / abandonnée → on SUPPRIME la commande fantôme en base
//    (jamais payée ; ses order_items partent en CASCADE). Elle ne doit pas
//    rester en « En attente de paiement » dans l'admin.
//  - webhook en retard → l'API du PSP (Stripe/FedaPay) est interrogée ici
//    pour trancher : une commande réellement payée n'est JAMAIS supprimée.
$pendingOrder = $_SESSION['pending_order'] ?? null;
if ($pendingOrder !== null) {
    $poStmt = db()->prepare('SELECT id, payment_status, status, stripe_session_id, fedapay_transaction_id FROM orders WHERE order_number = :n');
    $poStmt->execute(['n' => $pendingOrder]);
    $po = $poStmt->fetch() ?: null;

    if ($po !== null) {
        $poPaid = ($po['payment_status'] ?? '') === 'paid';

        // Le webhook Stripe peut arriver après la redirection : on interroge
        // l'API pour trancher et éviter de supprimer une commande payée.
        if (!$poPaid && !empty($po['stripe_session_id'])) {
            require_once __DIR__ . '/includes/stripe.php';
            try {
                $session = stripe_retrieve_session($po['stripe_session_id']);
                if (($session['payment_status'] ?? '') === 'paid') {
                    mark_order_paid((int) $po['id']);
                    $poPaid = true;
                }
            } catch (Throwable $e) {
                // Réseau/API Stripe injoignable : PRUDENCE — on ne supprime
                // rien (expire_stale_orders() annulera de toute façon après
                // ORDER_EXPIRY_HOURS). On vide simplement la mémoire.
                $po = null;
            }
        }

        // FedaPay : même logique que Stripe — on interroge l'API pour trancher
        // avant toute suppression (le webhook peut arriver après le retour au
        // panier, et le statut passé dans l'URL n'est pas fiable).
        if (!$poPaid && !empty($po['fedapay_transaction_id'])) {
            require_once __DIR__ . '/includes/fedapay.php';
            $tx = fedapay_retrieve_transaction($po['fedapay_transaction_id']);
            if ($tx === null) {
                // API FedaPay injoignable : PRUDENCE — on ne supprime rien
                // (expire_stale_orders() annulera de toute façon après
                // ORDER_EXPIRY_HOURS). On vide simplement la mémoire.
                $po = null;
            } elseif (($tx['status'] ?? '') === 'approved') {
                // Payée mais webhook en retard : l'argent encaissé prime, on
                // confirme la commande au lieu de la supprimer.
                mark_order_paid((int) $po['id']);
                $poPaid = true;
            } elseif (in_array($tx['status'] ?? '', ['declined', 'canceled'], true)) {
                // Refusée ou annulée côté FedaPay : le retour au panier signe
                // l'abandon du flux → la garde ci-dessous supprime la commande
                // fantôme (même comportement que pour Stripe).
            } else {
                // Transaction encore « pending » : on ne supprime PAS. En Mobile
                // Money, la demande de confirmation peut encore être validée sur
                // le téléphone APRÈS fermeture de la page FedaPay — supprimer la
                // commande perdrait un paiement réel. Le webhook (transaction
                // declined après expiration côté FedaPay) ou expire_stale_orders()
                // à 24 h trancheront.
                $po = null;
            }
        }

        if ($poPaid) {
            cart_clear();
            unset($_SESSION['coupon']);
        } elseif ($po !== null && in_array($po['payment_status'] ?? '', ['pending', 'failed'], true)) {
            // Paiement annulé, refusé ou abandonné : la commande n'a aucun sens
            // en base. La garde WHERE évite de toucher une commande qui aurait
            // été payée/avancée entre-temps.
            db()->prepare('DELETE FROM orders WHERE id = :id AND status = "pending_payment" AND payment_status IN ("pending", "failed")')
                ->execute(['id' => $po['id']]);
        }
    }
    unset($_SESSION['pending_order']);
}

$titre_page = t('panier.titre') . ' — ' . SITE_NOM;
$lines = cart_lines();
$subtotal = cart_subtotal();

// Détecte si le panier contient au moins un sleeve avec une taille
// concernée par la disponibilité fin décembre (20 décembre).
$hasLateDecemberSleeve = false;
foreach ($lines as $line) {
    if (is_late_december_sleeve((int) $line['product_id'], (string) $line['size'])) {
        $hasLateDecemberSleeve = true;
        break;
    }
}
$discount = cart_discount();
$customer = current_customer();
$coupon = $_SESSION['coupon'] ?? null;
$supportedCountries = get_supported_shipping_countries();

// Charger les adresses sauvegardées du client
$addresses = [];
if ($customer) {
    $stmt = db()->prepare(
        'SELECT id, label, full_name, phone, address, district, city, postal_code, country, is_default
        FROM customer_addresses
        WHERE customer_id = :cid
        ORDER BY is_default DESC, created_at DESC'
    );
    $stmt->execute(['cid' => $customer['id']]);
    $addresses = $stmt->fetchAll();
}

// Estimation initiale pour l'affichage : le montant définitif est
// recalculé au POST à partir de l'adresse réellement choisie dans le panier.
// Quand le visiteur n'a pas d'adresse enregistrée, on prend la France comme
// pays par défaut afin que les frais de livraison s'affichent immédiatement
// (même chose que la pré-sélection HTML du select pays ci-dessous).
$defaultCountry = trim((string) ($addresses[0]['country'] ?? ''));
if ($defaultCountry === '' && !empty($lines)) {
    $defaultCountry = 'France';
}
$defaultPostalCode = trim((string) ($addresses[0]['postal_code'] ?? ''));
$initialQuote = $defaultCountry !== '' ? cart_shipping_quote($defaultCountry) : null;
$initialShippingPrice = $initialQuote ? (float) $initialQuote['price'] : 0;
$total = max(0, $subtotal - $discount) + $initialShippingPrice;

$error = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);

$couponError = $_SESSION['coupon_error'] ?? null;
unset($_SESSION['coupon_error']);

require __DIR__ . '/includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px;">
  <p class="zm-breadcrumb">
    <a href="<?= BASE_URL ?>/index.php"><?= t('breadcrumb.accueil') ?></a>
    <span class="sep">/</span>
    <span class="current"><?= t('panier.mon_panier') ?></span>
  </p>
  <h1 class="zm-section-title" data-aos="fade-up"><?= t('panier.mon_panier') ?></h1>

  <?php if ($hasLateDecemberSleeve): ?>
    <div class="d-flex justify-content-between align-items-center mb-3 p-3" style="background:rgba(255,193,7,0.12); border:1px solid rgba(255,193,7,0.45); border-radius:8px; color:#7a5a00;">
      <i class="bi bi-info-circle me-2"></i>
      <span class="small fw-semibold"><?= e(t('panier.sleeve_disponible_titre')) ?></span>
      <span class="small"><?= e(t('panier.sleeve_disponible_texte')) ?></span>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div data-zm-flash="<?= e($error) ?>" data-zm-flash-type="error" hidden></div>
  <?php endif; ?>

  <?php if (empty($lines)): ?>
    <div class="zm-empty">
      <p><?= t('panier.panier_vide') ?></p>
      <a href="<?= BASE_URL ?>/boutique.php" class="btn btn-brand"><?= t('panier.decouvrir_boutique') ?></a>
    </div>
  <?php else: ?>
  <div class="row g-5">
    <div class="col-lg-6">
      <?php foreach ($lines as $line): ?>
        <div class="zm-cart-item">
          <?php if ($line['image']): ?>
            <img src="<?= e(image_cdn_url($line['image'], 400)) ?>" alt="<?= e($line['name']) ?>"
                 width="400" height="400" loading="lazy" decoding="async">
          <?php endif; ?>
          <div class="flex-grow-1">
            <strong><?= e($line['name']) ?></strong>
            <div class="small text-secondary">
              <?= t('panier.taille') ?> <?= e($line['size']) ?>
              <?= $line['color_mode'] ? ' · ' . e(zm_format_couleur_motif($line, true)) : '' ?>
              · <?= format_prix($line['price']) ?>
            </div>
          </div>
          <form method="post" action="<?= BASE_URL ?>/api/cart_update.php" class="zm-qty-form d-flex align-items-center gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($line['key']) ?>">
            <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-step="-1" aria-label="<?= t('panier.diminuer_quantite') ?>"><i class="bi bi-dash"></i></button>
            <span class="zm-qty-value fw-bold"><?= (int) $line['qty'] ?></span>
            <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-step="1" aria-label="<?= t('panier.augmenter_quantite') ?>"><i class="bi bi-plus"></i></button>
          </form>
          <div class="zm-cart-foot">
            <div class="ms-3 fw-bold" style="width:90px; text-align:right;" id="line-subtotal-<?= e($line['key']) ?>"><?= format_prix($line['subtotal']) ?></div>
            <form method="post" action="<?= BASE_URL ?>/api/cart_remove.php" class="zm-cart-remove">
              <?= csrf_field() ?>
              <input type="hidden" name="key" value="<?= e($line['key']) ?>">
              <!-- Bouton icône seul : pas d'anneau de chargement, il déformerait
                   le rond. La suppression est de toute façon immédiate. -->
              <button type="submit" class="btn btn-outline-danger btn-sm" data-zm-no-loading
                      aria-label="<?= t('panier.retirer_article') ?>"><i class="bi bi-trash"></i></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="col-lg-6">
              <?php if ($couponError): ?>
          <div data-zm-flash="<?= e($couponError) ?>" data-zm-flash-type="error" hidden></div>
        <?php endif; ?>

        <?php if ($coupon): ?>
          <div class="d-flex justify-content-between align-items-center mb-3 p-2" style="background:rgba(46,160,67,0.1); border-radius:6px;">
            <span class="small"><i class="bi bi-tag-fill text-success me-1"></i> <?= t('panier.coupon_applique', ['<strong>' . e($coupon['code']) . '</strong>']) ?><?= !empty($coupon['category_id']) ? ' · <strong>' . t('panier.coupon_categorie', [e(nom_categorie_par_id((int) $coupon['category_id']))]) . '</strong>' : '' ?></span>
            <form method="post" action="<?= BASE_URL ?>/api/remove_coupon.php">
              <?= csrf_field() ?>
              <!-- Bouton lien « Retirer » (code promo) : pas d'anneau, un anneau
                   sur un lien-souligné romprait le style. -->
              <button type="submit" class="btn btn-sm btn-link text-danger p-0" data-zm-no-loading><?= t('panier.coupon_retirer') ?></button>
            </form>
          </div>
        <?php else: ?>
          <form method="post" action="<?= BASE_URL ?>/api/apply_coupon.php" class="d-flex gap-2 mb-3">
            <?= csrf_field() ?>
            <input type="text" name="code" class="form-control form-control-sm" placeholder="<?= e(t('panier.coupon_placeholder')) ?>">
            <button type="submit" class="btn btn-brand-outline btn-sm text-nowrap"><?= t('panier.coupon_appliquer') ?></button>
          </form>
        <?php endif; ?>

        <div class="zm-summary">
        <div class="row-line"><span><?= t('panier.sous_total') ?></span><span id="sum-subtotal"><?= format_prix($subtotal) ?></span></div>
        <div class="row-line text-success" id="sum-discount" style="<?= $discount > 0 ? '' : 'display:none;' ?>"><span><?= t('panier.reduction') ?></span><span id="sum-discount-val">&minus;<?= format_prix($discount) ?></span></div>
        <div class="row-line" id="sum-shipping-row"><span><?= t('panier.livraison') ?> <small class="text-secondary" id="sum-shipping-detail"></small></span><span id="sum-shipping"><?= format_prix($initialShippingPrice) ?></span></div>
        <div class="row-line total"><span><?= t('panier.total') ?></span><span id="sum-total"><?= format_prix($total) ?></span></div>
        <p class="small text-secondary mb-3" id="shipping-estimate-message"><?= $initialQuote ? e($initialQuote['carrier'] . ' — ' . number_format((float) $initialQuote['gross_weight_kg'], 3, ',', ' ') . ' kg avec emballage') : 'Sélectionnez une destination pour calculer la livraison.' ?></p>

        <div class="mb-3 p-3" style="background:rgba(255,193,7,0.12); border:1px solid rgba(255,193,7,0.45); border-radius:8px; color:#7a5a00;">
          <div class="d-flex align-items-center mb-1">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <span class="small fw-semibold"><?= t('panier.aucun_remboursement_titre') ?></span>
          </div>
          <div class="small"><?= t('panier.aucun_remboursement_texte') ?></div>
        </div>

        <form method="post" action="<?= BASE_URL ?>/api/create_checkout.php" class="mt-4">
          <?= csrf_field() ?>

          <div class="form-check mb-3">
            <input class="form-check-input pickup-checkbox" type="checkbox" name="pickup" id="pickup" value="1">
            <label class="form-check-label" for="pickup"><?= t('panier.retrait_main_propre') ?></label>
            <p class="form-text mt-1 mb-0"><?= t('panier.retrait_detail') ?></p>
          </div>

          <!-- Sélection du type de livraison -->
          <?php if (!empty($addresses)): ?>
            <div class="mb-4" id="address-delivery-section">
              <label class="form-label fw-bold mb-3"><?= t('panier.adresse_livraison_label') ?></label>
              <!-- `.zm-choice-pair` : deux boutons radio côte à côte, ESPACÉS
                   (et non collés comme le ferait `.btn-group`) et SANS
                   bordure colorée — la sélection se lit au texte et au fond,
                   pas à un contour orange qui tire l'œil. -->
              <div class="zm-choice-pair" role="group" aria-label="Choix de l'adresse de livraison">
                <input type="radio" class="btn-check" name="address_choice" id="use-saved" value="saved" checked>
                <label class="zm-choice-btn" for="use-saved">
                  <i class="bi bi-check-circle"></i><?= t('panier.adresse_sauvegardee') ?>
                </label>

                <input type="radio" class="btn-check" name="address_choice" id="use-other" value="other">
                <label class="zm-choice-btn" for="use-other">
                  <i class="bi bi-pencil"></i><?= t('panier.autre_adresse') ?>
                </label>
              </div>

              <!-- Sélecteur d'adresse enregistrée ; le serveur recharge la
                   ligne correspondante et vérifie qu'elle appartient au client. -->
              <div id="saved-address-fields">
                <label class="form-label" for="address_id"><?= t('panier.adresse_enregistree_label') ?></label>
                <select class="form-select mb-3" name="address_id" id="address_id">
                <?php foreach ($addresses as $index => $addr): ?>
                  <option value="<?= (int) $addr['id'] ?>" <?= $index === 0 ? 'selected' : '' ?>><?= e($addr['label']) ?> — <?= e($addr['city']) ?>, <?= e($addr['country']) ?></option>
                <?php endforeach; ?>
                </select>
                <?php foreach ($addresses as $addr): ?>
                  <input type="hidden" class="address-data" data-id="<?= (int) $addr['id'] ?>"
                       data-label="<?= e($addr['label']) ?>"
                       data-full-name="<?= e($addr['full_name']) ?>"
                       data-phone="<?= e($addr['phone']) ?>"
                       data-address="<?= e($addr['address']) ?>"
                       data-city="<?= e($addr['city']) ?>"
                       data-postal="<?= e($addr['postal_code']) ?>"
                       data-country="<?= e($addr['country']) ?>">
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Formulaire adresse : visible par défaut dès qu'il n'y a pas
               d'adresse sauvegardée à proposer (visiteur non connecté, ou
               compte sans adresse) — c'est le même formulaire que révèle le
               bouton d'adresse alternative chez les clients équipés. -->
          <div id="address-form" <?= empty($addresses) ? '' : 'style="display: none;"' ?>>
            <label class="form-label"><?= t('panier.nom_complet_label') ?> <span class="text-danger">*</span></label>
            <input type="text" name="full_name" id="full-name-input" class="form-control mb-3" <?= empty($addresses) ? 'required' : '' ?> value="<?= e($customer['name'] ?? '') ?>">

            <label class="form-label"><?= t('panier.email_label') ?> <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control mb-3" <?= empty($addresses) ? 'required' : '' ?> value="<?= e($customer['email'] ?? '') ?>">

            <label class="form-label"><?= t('panier.telephone_label') ?> <span class="text-danger">*</span></label>
            <input type="tel" name="phone" id="phone-input" class="form-control mb-3" <?= empty($addresses) ? 'required' : '' ?> value="<?= e($customer['phone'] ?? '') ?>">

            <!-- Champs de LIVRAISON uniquement. Enveloppés dans #delivery-fields
                 pour pouvoir être masqués d'un clic quand « Retrait en main
                 propre » est coché (voir .is-hidden dans style.css et
                 updatePickupFieldRequirements() plus bas) : il n'y a pas
                 d'adresse à donner quand on retire sa commande en boutique.
                 Nom, email et téléphone restent visibles : la boutique a
                 toujours besoin de ces coordonnées pour joindre le client. -->

              <!-- Explication affichée à la place des champs masqués. Elle est
                   en DEHORS de #delivery-fields, sinon elle disparaîtrait avec
                   eux et le client ne comprendrait pas où sont passés ses
                   champs.
                   Pas d'attribut `hidden` ici : Bootstrap le déclare
                   `display: none !important`, qui l'emporterait sur
                   `.is-hidden` et rendrait le message impossible à afficher.
                   C'est donc la classe qui pilote l'affichage dans les deux
                   sens (voir updatePickupFieldRequirements plus bas). -->
              <p class="small text-secondary mb-3 is-hidden" id="pickup-notice">
                <i class="bi bi-bag-check me-1"></i>
                <?= t('panier.pickup_notice') ?>
              </p>

              <div id="delivery-fields">
                <label class="form-label"><?= t('panier.adresse_livraison_label') ?> <span class="text-danger">*</span></label>
                <input type="text" name="address" id="address-input" class="form-control mb-3" <?= empty($addresses) ? 'required' : '' ?>>

                <div class="row g-2 mb-3">
                  <div class="col-6">
                    <label class="form-label">Pays <span class="text-danger">*</span></label>
                    <select name="country" id="ship-country" class="form-select" required data-shipping-country>
                      <option value=""><?= t('panier.pays_choisir') ?></option>
                      <?php foreach ($supportedCountries as $supportedCountry): ?>
                        <option value="<?= e($supportedCountry) ?>"<?= ($defaultCountry === $supportedCountry ? ' selected' : '') ?>><?= e($supportedCountry) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-6">
                    <label class="form-label"><?= t('panier.ville_label') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="city" id="ship-city" class="form-control" <?= empty($addresses) ? 'required' : '' ?>>
                  </div>
                </div>

                <!-- Code postal : utilisé pour l'adresse de livraison. -->
                <div class="row g-2 mb-3">
                  <div class="col-6">
                    <label class="form-label" for="ship-postal"><?= t('panier.code_postal_label') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="postal_code" id="ship-postal" class="form-control" required>
                  </div>
                </div>
              </div>
          </div>

          <!-- Mode de paiement choisi DANS le panier : il remplace l'ancien
               bouton « Payer maintenant » qui redirigeait vers une page de
               choix de modality (payment-method.php). -->
          <div class="mb-4">
            <label class="form-label fw-bold" for="payment_method"><?= t('panier.mode_paiement_label') ?></label>
            <select name="payment_method" id="payment_method" class="form-select zm-payment-select" required>
              <option value=""><?= t('panier.mode_paiement_choisir') ?></option>
              <?php foreach (zm_payment_methods() as $slug => $method): ?>
                <option value="<?= e($slug) ?>"<?= ($_SESSION['payment_method'] ?? '') === $slug ? ' selected' : '' ?>>
                  <?= e($method['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <p class="small text-secondary mt-2 mb-0">
              <i class="bi bi-info-circle"></i>
              <?= t('panier.paiement_info') ?>
            </p>
          </div>

          <div id="checkout-actions" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
            <button type="submit" id="checkout-btn" class="btn btn-brand w-100 btn-lg" style="display: block !important; visibility: visible !important; opacity: 1 !important;"><?= t('panier.passer_commande') ?></button>
            <p class="small text-secondary mt-2 mb-0 text-center"><i class="bi bi-shield-lock"></i> <?= t('panier.paiement_securise') ?></p>
          </div>
        </form>

        <script>
        function refreshShippingEstimate() {
          const country = document.getElementById('ship-country')?.value || '';
          const postalCode = document.getElementById('ship-postal')?.value || '';
          const pickup = document.getElementById('pickup')?.checked || false;
          const row = document.getElementById('sum-shipping-row');
          const message = document.getElementById('shipping-estimate-message');
          if (!row || !message) return;

          row.style.display = 'none';
          document.getElementById('sum-total').textContent = <?= json_encode(format_prix(max(0, $subtotal - $discount))) ?>;
          if (!country && !pickup) {
            message.textContent = <?= json_encode(t('panier.livraison_selectionner')) ?>;
            return;
          }

          // Retrait en main propre : la livraison est annulée (0,00 €) et AUCUN
          // devis n'est nécessaire — on n'appelle pas l'API (le pays peut être
          // vide, les champs d'adresse étant facultatifs en retrait).
          if (pickup) {
            row.style.display = '';
            document.getElementById('sum-shipping').textContent = <?= json_encode(t('panier.prix_zero')) ?>;
            document.getElementById('sum-total').textContent = <?= json_encode(format_prix(max(0, $subtotal - $discount))) ?>;
            message.textContent = <?= json_encode(t('panier.livraison_retrait')) ?>;
            return;
          }

          message.textContent = <?= json_encode(t('panier.livraison_calcul')) ?>;
          const body = new URLSearchParams({
            csrf_token: <?= json_encode(csrf_token()) ?>,
            country,
            postal_code: postalCode,
            pickup: pickup ? '1' : '0'
          });
          fetch(<?= json_encode(BASE_URL . '/api/shipping_quote.php') ?>, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
          })
            .then(response => response.json())
            .then(data => {
              if (!data.ok) throw new Error(data.error || <?= json_encode(t('panier.livraison_indisponible')) ?>);
              document.getElementById('sum-shipping').textContent = data.formatted_price;
              document.getElementById('sum-total').textContent = data.formatted_total;
              row.style.display = '';
              message.textContent = data.service + (data.gross_weight_kg ? ' — ' + data.gross_weight_kg.toFixed(3).replace('.', ',') + <?= json_encode(t('panier.kg_emballage')) ?> : '');
            })
            .catch(error => {
              message.textContent = error.message;
            });
        }

        // Google Places Autocomplete
        function initAddressAutocomplete(inputId) {
          const input = document.getElementById(inputId);
          if (!input || typeof google === 'undefined') return;

          const autocomplete = new google.maps.places.Autocomplete(input, {
            types: ['geocode'],
            language: '<?= e(zm_langue()) ?>'
          });

          autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace();
            if (!place.geometry) return;

            let address = '', city = '', postalCode = '', country = '';

            place.address_components?.forEach(component => {
              const types = component.types;
              if (types.includes('street_number')) {
                address = component.long_name + ' ' + address;
              } else if (types.includes('route')) {
                address += component.long_name;
              } else if (types.includes('postal_town') || types.includes('locality')) {
                city = component.long_name;
              } else if (types.includes('postal_code')) {
                postalCode = component.long_name;
              } else if (types.includes('country')) {
                country = component.long_name;
              }
            });

            document.getElementById('address-input').value = address.trim();
            document.getElementById('ship-city').value = city;
            document.getElementById('ship-postal').value = postalCode;
            const countrySelect = document.getElementById('ship-country');
            if ([...countrySelect.options].some(option => option.value === country)) {
              countrySelect.value = country;
              refreshShippingEstimate();
            }
          });
        }

        function fillAddressFromData(data) {
          if (data) {
            document.getElementById('full-name-input').value = data.dataset.fullName;
            document.getElementById('phone-input').value = data.dataset.phone;
            document.getElementById('address-input').value = data.dataset.address;
            document.getElementById('ship-city').value = data.dataset.city;
            document.getElementById('ship-postal').value = data.dataset.postal;
            const select = document.getElementById('ship-country');
            if ([...select.options].some(option => option.value === data.dataset.country)) {
              select.value = data.dataset.country;
            } else if (data.dataset.country) {
              // Une adresse enregistrée peut contenir un alias pays reconnu par
              // le serveur (USA, Etats-Unis, Germany...) sans option HTML dédiée.
              const alias = new Option(data.dataset.country, data.dataset.country, true, true);
              select.add(alias);
            }
          }
        }

        function clearAddressFields() {
          document.getElementById('full-name-input').value = '';
          document.getElementById('phone-input').value = '';
          document.getElementById('address-input').value = '';
          document.getElementById('ship-city').value = '';
          document.getElementById('ship-postal').value = '';
          document.getElementById('ship-country').value = '';
          refreshShippingEstimate();
        }

        function disableAddressFields(disabled) {
          document.querySelectorAll('#address-form input, #address-form select').forEach(field => {
            field.disabled = disabled;
            if (disabled) {
              field.style.opacity = '0.6';
              field.style.cursor = 'not-allowed';
            } else {
              field.style.opacity = '1';
              field.style.cursor = 'auto';
            }
          });
        }

        // Gestion des deux options (attendre que le DOM soit chargé)
        document.addEventListener('DOMContentLoaded', () => {
        const useSavedBtn = document.getElementById('use-saved');
        const useOtherBtn = document.getElementById('use-other');
        const addressSelect = document.getElementById('address_id');
        const savedAddressFields = document.getElementById('saved-address-fields');
        const addressForm = document.getElementById('address-form');

        function selectSavedAddress() {
          const savedData = addressSelect
            ? document.querySelector('.address-data[data-id="' + addressSelect.value + '"]')
            : document.querySelector('.address-data');
          if (savedData) {
            fillAddressFromData(savedData);
            refreshShippingEstimate();
          }
        }
        addressSelect?.addEventListener('change', selectSavedAddress);

        if (useSavedBtn && useOtherBtn) {
          useSavedBtn.addEventListener('change', () => {
            if (useSavedBtn.checked) {
              if (savedAddressFields) savedAddressFields.style.display = 'block';
              addressForm.style.display = 'none';
              disableAddressFields(false);
              selectSavedAddress();
            }
          });

          useOtherBtn.addEventListener('change', () => {
            if (useOtherBtn.checked) {
              if (savedAddressFields) savedAddressFields.style.display = 'none';
              addressForm.style.display = 'block';
              disableAddressFields(false);
              clearAddressFields();
            }
          });
        }

        // Initialiser l'autocomplete
        if (document.getElementById('address-input')) {
          initAddressAutocomplete('address-input');
        }

        /* Retrait en main propre : les champs de livraison disparaissent.

           1. `required` retiré sur ces champs — sinon le navigateur
              bloquerait l'envoi sur un champ invisible, avec un message
              « Veuillez remplir ce champ » qui pointe dans le vide ;
           2. le bloc #delivery-fields (adresse, pays, ville, code postal)
              est masqué : inutile de demander une adresse pour un retrait
              en boutique ;
           3. un message d'explication prend sa place, pour que la disparition
              des champs soit comprise et non subie.

           On ne touche PAS à #address-form ni à #address-delivery-section :
           ils contiennent le nom, l'email et le téléphone, que la boutique
           doit toujours avoir pour joindre le client, et le sélecteur
           d'adresse enregistrée qui reste un raccourci utile si le client
           décoche « Retrait ».

           Les valeurs saisies ne sont jamais effacées : au décochage, tout
           est encore là, et le serveur reçoit un formulaire cohérent dans
           les deux cas. */
        function updatePickupFieldRequirements() {
          const pickup = document.getElementById('pickup')?.checked || false;
          ['address-input', 'ship-city', 'ship-postal', 'ship-country'].forEach(id => {
            const field = document.getElementById(id);
            if (field) field.required = !pickup;
          });

          const deliveryFields = document.getElementById('delivery-fields');
          if (deliveryFields) deliveryFields.classList.toggle('is-hidden', pickup);

          const pickupNotice = document.getElementById('pickup-notice');
          if (pickupNotice) pickupNotice.classList.toggle('is-hidden', !pickup);
        }

        document.getElementById('ship-country')?.addEventListener('change', refreshShippingEstimate);
        document.getElementById('ship-postal')?.addEventListener('input', refreshShippingEstimate);

        document.getElementById('pickup')?.addEventListener('change', () => {
          // L'adresse de l'entrepôt n'est plus affichée au client : on se
          // contente de rendre les champs d'adresse facultatifs et de
          // recalculer la livraison (0,00 € en retrait).
          updatePickupFieldRequirements();
          refreshShippingEstimate();
        });
        updatePickupFieldRequirements();

        // Pré-remplir l'adresse du client connecté au chargement,
        // ou calculer l'estimation de livraison avec le pays par défaut (France)
        // pour les visiteurs sans adresse sauvegardée.
        const savedData = document.querySelector('.address-data');
        if (savedData) {
          fillAddressFromData(savedData);
          refreshShippingEstimate();
        } else {
          refreshShippingEstimate();
        }
        });
        </script>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
