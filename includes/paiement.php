<?php
/**
 * ZEROH MOVA — Modes de paiement & message de commande Instagram.
 *
 * Nouveau parcours de commande (remplace le bouton « Payer maintenant ») :
 *   panier.php  →  sélecteur du mode de paiement
 *   api/create_checkout.php  →  crée la commande (statut 'pending_payment')
 *   commande-recap.php  →  boîte de récapitulatif
 *   api/confirm_order.php  →  le client valide : statut 'pending_confirmation'
 *   commande-validee.php  →  confirmation + envoi du message à la boutique
 *                            via la messagerie Instagram du compte du site.
 *
 * Les pages de paiement en ligne (payment-method.php, payment/stripe.php,
 * payment/fedapay.php) sont CONSERVÉES : elles restent accessibles, mais ne
 * sont plus le chemin par défaut depuis le panier.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/mailer.php';

// ---------------------------------------------------------------------
// Modes de paiement
// ---------------------------------------------------------------------

/**
 * Catalogue des modes de paiement proposés dans le panier.
 * La clé est stockée en base (orders.payment_method), le libellé est celui
 * affiché au client (récapitulatif, confirmation, admin, message Instagram).
 * Aucun descriptif : uniquement des noms courts, sans texte d'aide.
 *
 * @return array<string, array{label: string, icon: string}>
 */
function zm_payment_methods(): array
{
    return [
        'wero' => [
            'label' => 'Wero',
            'icon'  => 'bi-phone',
        ],
        'mobile_money' => [
            'label' => 'Mobile Money',
            'icon'  => 'bi-phone-vibrate',
        ],
        // 'apple_pay' => [
        //     'label' => 'Apple Pay',
        //     'icon'  => 'bi-apple',
        // ],
        // 'google_pay' => [
        //     'label' => 'Google Pay',
        //     'icon'  => 'bi-wallet2',
        // ],
        'paypal' => [
            'label' => 'PayPal',
            'icon'  => 'bi-paypal',
        ],
        'virement' => [
            'label' => 'Virement bancaire',
            'icon'  => 'bi-bank',
        ],
        // 'especes' => [
        //     'label' => 'Espèces',
        //     'icon'  => 'bi-cash-coin',
        // ],
    ];
}

/** Liste simple slug => libellé (utile pour les menus/admin). */
function zm_payment_method_labels(): array
{
    $labels = [];
    foreach (zm_payment_methods() as $slug => $method) {
        $labels[$slug] = $method['label'];
    }
    return $labels;
}

/** Le slug fourni fait-il partie du catalogue ? (garde serveur du POST) */
function zm_payment_method_is_valid(string $slug): bool
{
    return $slug !== '' && array_key_exists($slug, zm_payment_methods());
}

/**
 * Libellé lisible d'un mode de paiement. Un slug inconnu (commande créée
 * avant l'introduction du catalogue) est renvoyé tel quel plutôt qu'un
 * vide : l'information reste lisible partout.
 */
function zm_payment_method_label(?string $slug): string
{
    $slug = trim((string) $slug);
    if ($slug === '') {
        return 'Non précisé';
    }
    return zm_payment_methods()[$slug]['label'] ?? $slug;
}

/**
 * Coordonnées de paiement à communiquer au client, selon le mode qu'il a
 * choisi. Les valeurs sont saisies par l'admin (Paramètres → Coordonnées de
 * paiement) : rien n'est écrit en dur dans le code.
 *
 * Retourne :
 *   ['type' => 'details', 'lines' => [['label' => ..., 'value' => ...]], 'value' => '']
 *   ['type' => 'paypal',  'lines' => [],                                    'value' => email]
 *   ['type' => '',        'lines' => [],                                    'value' => ''] (rien à afficher)
 */
function zm_payment_details(?string $slug): array
{
    $slug = trim((string) $slug);
    $lignes = [];
    $ajouter = static function (string $cleLibelle, string $cleReglage) use (&$lignes): void {
        $valeur = trim(get_setting($cleReglage, ''));
        if ($valeur !== '') {
            $lignes[] = ['label' => t($cleLibelle), 'value' => $valeur];
        }
    };

    if ($slug === 'mobile_money') {
        $ajouter('pay.field_numero', 'pay_mobile_money_number');
        $ajouter('pay.field_nom', 'pay_mobile_money_name');
    } elseif ($slug === 'wero') {
        $ajouter('pay.field_numero', 'pay_wero_number');
        $ajouter('pay.field_nom', 'pay_wero_name');
    } elseif ($slug === 'virement') {
        $ajouter('pay.field_iban', 'pay_virement_iban');
        $ajouter('pay.field_bic', 'pay_virement_bic');
        $ajouter('pay.field_nom', 'pay_virement_name');
    } elseif ($slug === 'paypal') {
        $email = trim(get_setting('pay_paypal_email', ''));
        return ['type' => $email !== '' ? 'paypal' : '', 'lines' => [], 'value' => $email];
    }

    return ['type' => $lignes !== [] ? 'details' : '', 'lines' => $lignes, 'value' => ''];
}

/**
 * Bloc HTML « coordonnées de paiement » inséré dans l'email de validation
 * de commande. Retourne une chaîne vide quand rien n'est configuré.
 * PayPal : pas de coordonnées à payer, le client est invité à écrire à
 * l'adresse configurée pour recevoir la demande de paiement.
 */
function zm_payment_details_email_html(?string $slug): string
{
    $details = zm_payment_details($slug);
    if ($details['type'] === '') {
        return '';
    }
    $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

    $open = '<div style="border:1px solid #ffcb9a;border-left:4px solid #ff9142;border-radius:8px;padding:12px 14px;margin:18px 0;background:#fff9f3;">'
        . '<p style="margin:0 0 8px 0;font-weight:bold;font-size:15px;">' . $h(t('email.new_order.pay_title')) . '</p>';

    if ($details['type'] === 'paypal') {
        return $open
            . '<p style="margin:0;line-height:1.6;">'
            . sprintf(t('email.new_order.pay_paypal'), '<strong>' . $h($details['value']) . '</strong>')
            . '</p></div>';
    }

    $rows = '';
    foreach ($details['lines'] as $ligne) {
        $rows .= '<tr>'
            . '<td style="padding:3px 12px 3px 0;color:#666;font-size:13px;white-space:nowrap;">' . $h($ligne['label']) . '</td>'
            . '<td style="padding:3px 0;font-weight:bold;font-size:14px;">' . $h($ligne['value']) . '</td>'
            . '</tr>';
    }

    return $open
        . '<p style="margin:0 0 8px 0;line-height:1.6;">' . $h(t('email.new_order.pay_intro')) . '</p>'
        . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;">' . $rows . '</table>'
        . '</div>';
}

/**
 * La commande est-elle un retrait en main propre (et non une livraison) ?
 *
 * Source de vérité : la colonne orders.pickup. Les deux libellés de
 * shipping_carrier / shipping_service sont également acceptés pour rester
 * compatible avec les commandes passes avant l'ajout de la colonne.
 */
function zm_order_is_pickup(array $order): bool
{
    if (!empty($order['pickup'])) {
        return true;
    }
    $libelles = [
        $order['shipping_carrier'] ?? '',
        $order['shipping_service'] ?? '',
    ];
    foreach ($libelles as $libelle) {
        if (str_contains((string) $libelle, 'Retrait en main propre')) {
            return true;
        }
    }
    return false;
}

// ---------------------------------------------------------------------
// Message de commande pour la messagerie Instagram
// ---------------------------------------------------------------------

/**
 * Construit le message de commande envoyé au compte Instagram de la boutique.
 *
 * Le texte est produit côté serveur (source unique de vérité) puis :
 *  - stocké en base (orders.instagram_message) pour la traçabilité ;
 *  - affiché à l'écran pour que le client puisse l'envoyer lui-même ;
 *  - envoyé par email à l'admin comme filet de sécurité (le DM Instagram
 *    n'étant pas automatisable sans l'API Meta officielle).
 *
 * @param array $order Ligne complète de la table `orders`.
 * @param array $items Lignes de `order_items`.
 */
function zm_build_instagram_message(array $order, array $items): string
{
    $shop = get_setting('shop_name', SITE_NOM);

    $lines = [];
    $lines[] = '🛍️ NOUVELLE COMMANDE ' . $shop;
    $lines[] = '';
    $lines[] = '📦 N° de commande : ' . $order['order_number'];
    $lines[] = '👤 Nom complet : ' . $order['full_name'];
    $lines[] = '📞 Téléphone : ' . $order['phone'];
    $lines[] = '';
    if (zm_order_is_pickup($order)) {
        // Retrait en main propre : pas d'adresse de livraison. L'adresse de
        // l'entrepôt reste côté boutique (elle ne circule pas dans le message).
        $lines[] = '🛍️ RETRAIT EN MAIN PROPRE';
        $lines[] = 'Le client retire sa commande en main propre.';
        $lines[] = 'Le lieu et l’horaire de retrait sont à définir avec lui.';
    } else {
        $lines[] = '🚚 ADRESSE DE LIVRAISON';
        $lines[] = $order['address'];
        if (!empty($order['district'])) {
            $lines[] = $order['district'];
        }
        $ligneVille = trim($order['postal_code'] . ' ' . $order['city']);
        if ($ligneVille !== '') {
            $lines[] = $ligneVille;
        }
        $lines[] = $order['country'];
    }

    $lines[] = '';
    $lines[] = '🛒 ARTICLES';
    foreach ($items as $item) {
        $couleur = zm_format_couleur_motif($item);
        $noms = zm_format_personnalisation_noms($item);
        $ligne = '• ' . $item['product_name']
            . ' — Taille ' . $item['size']
            . ($couleur !== '' ? ' — Couleur ' . $couleur : '')
            . ($noms !== '' ? ' — Noms ' . $noms : '')
            . ' × ' . (int) $item['quantity']
            . ' — ' . format_prix((float) $item['subtotal']);
        $lines[] = $ligne;
        // Détail des noms pour traçabilité (un par ligne quand plusieurs).
        if ($noms !== '') {
            $lines[] = '    → ' . $noms;
        }
    }

    $lines[] = '';
    $lines[] = '💰 SOUS-TOTAL : ' . format_prix((float) $order['subtotal']);
    if ((float) $order['discount_amount'] > 0) {
        $lines[] = '🎁 REMISE : -' . format_prix((float) $order['discount_amount']);
    }
    $livraison = (float) $order['shipping_fee'];
    $lines[] = zm_order_is_pickup($order)
        ? '🛍️ RETRAIT : 0,00 € (retrait en main propre)'
        : '🚚 LIVRAISON : ' . ($livraison > 0 ? format_prix($livraison) : 'Offerte');
    $lines[] = '💶 MONTANT TOTAL : ' . format_prix((float) $order['total']);
    $lines[] = '';
    $lines[] = '💳 MODE DE PAIEMENT : ' . zm_payment_method_label($order['payment_method'] ?? null);
    $lines[] = '';
    $lines[] = '✅ Commande envoyée depuis le site. Merci de me confirmer la bonne réception.';

    return implode("\n", $lines);
}

/**
 * Compose le message de commande ET l'enregistre en base.
 * Utilisé par api/confirm_order.php au moment où le client valide.
 *
 * @return string Le message (également persisté dans orders.instagram_message).
 */
function zm_store_instagram_message(int $orderId, array $order, array $items): string
{
    $message = zm_build_instagram_message($order, $items);
    db()->prepare('UPDATE orders SET instagram_message = :msg WHERE id = :id')
        ->execute(['msg' => $message, 'id' => $orderId]);
    return $message;
}

/** URL du profil Instagram du compte de la boutique (« @zerohmova » → lien). */
function zm_instagram_profile_url(): string
{
    $username = ltrim(trim(get_setting('instagram_username', '')), '@');
    if ($username === '') {
        return 'https://www.instagram.com/';
    }
    return 'https://www.instagram.com/' . rawurlencode($username) . '/';
}

/** @return string L'identifiant du compte Instagram (sans « @ »), ou ''. */
function zm_instagram_username(): string
{
    return ltrim(trim(get_setting('instagram_username', '')), '@');
}

// ---------------------------------------------------------------------
// Paiement en ligne (Stripe / FedaPay)
// ---------------------------------------------------------------------

/**
 * Les paiements en ligne (carte via Stripe, Mobile Money via FedaPay) sont
 * désactivés par défaut : le règlement se fait avec la boutique sur la
 * messagerie Instagram.
 *
 * Le réglage `online_payments_enabled` permet de les réactiver sans toucher
 * au code : Admin → Paramètres → « Activer les paiements en ligne ».
 * Les pages payment-method.php / payment/stripe.php / payment/fedapay.php
 * restent en place et redeviennent accessibles dès que le réglage est actif.
 */
function zm_online_payments_enabled(): bool
{
    return get_setting('online_payments_enabled', '0') === '1';
}

// ---------------------------------------------------------------------
// Notifications de commande (admin + client)
// ---------------------------------------------------------------------

/**
 * Notifie le CLIENT que sa commande vient d'être validée (parcours Instagram).
 *
 * C'est l'email qui manquait : jusqu'ici, seule la notification admin partait
 * (vers MAIL_FROM), donc le client ne recevait rien et l'impression était que
 * « les mails partent à l'expéditeur et non au destinataire ».
 *
 * Destinataire : $order['email'] — l'adresse saisie par le client dans le
 * panier (api/create_checkout.php). Contenu : confirmation de validation
 * (paiement à finaliser sur Instagram), récapitulatif, lien de suivi.
 *
 * Jamais bloquant, ne lève jamais d'exception.
 *
 * @return bool true si l'email a été accepté par le transport.
 */
function zm_notify_customer_new_order(int $orderId): bool
{
    try {
        $stmt = db()->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return false;
        }

        $to = trim((string) ($order['email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log('[ZEROH MOVA][COMMANDE] Confirmation client impossible : email invalide pour commande ' . ($order['order_number'] ?? $orderId));
            return false;
        }

        $itemsStmt = db()->prepare('SELECT product_name, size, quantity, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
        $itemsStmt->execute(['id' => $orderId]);
        $items = $itemsStmt->fetchAll();

        // --- Langue du client : forcer la traduction pour cet email ---
        $orderLang = $order['lang'] ?? 'fr';
        $langSaved = $_SESSION['lang'] ?? 'fr';
        $_SESSION['lang'] = $orderLang;

        $shop = get_setting('shop_name', SITE_NOM);
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $subject = sprintf(t('email.new_order.subject'), $order['order_number']);

        $rows = '';
        foreach ($items as $item) {
            $noms = zm_format_personnalisation_noms($item);
            $nomsHtml = $noms !== ''
                ? '<br><span style="color:#666;font-size:12px;"><strong>Noms :</strong> ' . $noms . '</span>'
                : '';
            $rows .= '<tr>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h($item['product_name']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h($item['size']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h(zm_format_couleur_motif($item)) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:center;">' . (int) $item['quantity'] . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:right;">' . $h(format_prix((float) $item['subtotal'])) . '</td>'
                . '</tr>';
        }

        $suiviUrl = function_exists('zm_site_url')
            ? zm_site_url('suivi.php?order=' . urlencode((string) $order['order_number']))
            : ('suivi.php?order=' . urlencode((string) $order['order_number']));

        // Coordonnées de paiement du mode choisi (saisies dans les paramètres
        // admin). Vide si le mode n'a pas encore de coordonnées.
        $payHtml = zm_payment_details_email_html($order['payment_method'] ?? null);

        $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222;">'
            . '<p>' . sprintf(t('email.new_order.hello'), $h($order['full_name'])) . '</p>'
            . '<p>' . sprintf(t('email.new_order.thank_you'), $h($order['order_number']), $h(format_prix((float) $order['total']))) . '</p>'
            . '<p>' . t('email.new_order.next_step') . '</p>'
            . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:12px 0;">'
            . '<thead><tr style="background:#f5f5f5;">'
            . '<th align="left" style="padding:8px 10px;">' . t('commande.recap.table_article') . '</th>'
            . '<th align="left" style="padding:8px 10px;">' . t('commande.recap.table_taille') . '</th>'
            . '<th align="left" style="padding:8px 10px;">' . t('commande.recap.table_couleur') . '</th>'
            . '<th align="center" style="padding:8px 10px;">' . t('commande.recap.table_qte') . '</th>'
            . '<th align="right" style="padding:8px 10px;">' . t('commande.recap.table_sous_total') . '</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<p style="font-size:16px;"><strong>' . sprintf(t('email.new_order.total'), $h(format_prix((float) $order['total'])), $h(zm_payment_method_label($order['payment_method'] ?? null))) . '</strong></p>'
            . $payHtml
            . '<p><a href="' . $h($suiviUrl) . '">' . t('commande.validee.btn_suivre') . '</a></p>'
            . '<p style="color:#666;font-size:12px;">' . t('email.new_order.footer') . '</p>'
            . '</div>';

        // Restaurer la langue de la session.
        $_SESSION['lang'] = $langSaved;

        return zm_send_mail_html($to, $subject, $html);
    } catch (Throwable $e) {
        error_log('[ZEROH MOVA][COMMANDE] Confirmation client impossible : ' . $e->getMessage());
        return false;
    }
}

/**
 * Notifie le CLIENT que son paiement a été confirmé (commande passée en
 * statut « payé » par l'admin).
 *
 * Contrairement au reçu automatique envoyé par mark_order_paid() (paiement
 * en ligne via Stripe/FedaPay), cette notification est déclenchée quand
 * l'admin confirme manuellement le règlement depuis Admin → Commandes.
 *
 * Destinataire : $order['email']. Contenu : confirmation de paiement,
 * récapitulatif, lien de suivi. Jamais bloquant, ne lève jamais d'exception.
 *
 * @return bool true si l'email a été accepté par le transport.
 */
function zm_notify_customer_order_paid(int $orderId): bool
{
    try {
        $stmt = db()->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return false;
        }

        $to = trim((string) ($order['email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log('[ZEROH MOVA][COMMANDE] Notification paiement client impossible : email invalide pour commande ' . ($order['order_number'] ?? $orderId));
            return false;
        }

        $itemsStmt = db()->prepare('SELECT product_name, size, quantity, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
        $itemsStmt->execute(['id' => $orderId]);
        $items = $itemsStmt->fetchAll();

        // --- Langue du client : forcer la traduction pour cet email ---
        $orderLang = $order['lang'] ?? 'fr';
        $langSaved = $_SESSION['lang'] ?? 'fr';
        $_SESSION['lang'] = $orderLang;

        $shop = get_setting('shop_name', SITE_NOM);
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $subject = sprintf(t('email.paid.subject'), $order['order_number']);

        $rows = '';
        foreach ($items as $item) {
            $noms = zm_format_personnalisation_noms($item);
            $nomsHtml = $noms !== ''
                ? '<br><span style="color:#666;font-size:12px;"><strong>' . t('timeline.noms_personnalisation') . '</strong> : ' . $noms . '</span>'
                : '';
            $rows .= '<tr>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h($item['product_name']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h($item['size']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h(zm_format_couleur_motif($item)) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:center;">' . (int) $item['quantity'] . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:right;">' . $h(format_prix((float) $item['subtotal'])) . '</td>'
                . '</tr>';
        }

        $suiviUrl = function_exists('zm_site_url')
            ? zm_site_url('suivi.php?order=' . urlencode((string) $order['order_number']))
            : ('suivi.php?order=' . urlencode((string) $order['order_number']));

        $pickup = zm_order_is_pickup($order);
        $livraisonHtml = $pickup
            ? t('email.paid.pickup')
            : sprintf(t('email.paid.delivery'), $h(trim($order['address'] . (!empty($order['district']) ? ', ' . $order['district'] : '') . ', ' . $order['postal_code'] . ' ' . $order['city'] . ', ' . $order['country'])));

        $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222;">'
            . '<p>' . sprintf(t('email.paid.hello'), $h($order['full_name'])) . '</p>'
            . '<p>' . sprintf(t('email.paid.confirmed'), $h($order['order_number'])) . '</p>'
            . $livraisonHtml
            . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:12px 0;">'
            . '<thead><tr style="background:#f5f5f5;">'
            . '<th align="left" style="padding:8px 10px;">' . t('commande.recap.table_article') . '</th>'
            . '<th align="left" style="padding:8px 10px;">' . t('commande.recap.table_taille') . '</th>'
            . '<th align="left" style="padding:8px 10px;">' . t('commande.recap.table_couleur') . '</th>'
            . '<th align="center" style="padding:8px 10px;">' . t('commande.recap.table_qte') . '</th>'
            . '<th align="right" style="padding:8px 10px;">' . t('commande.recap.table_sous_total') . '</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<p style="font-size:16px;"><strong>' . sprintf(t('email.paid.total'), $h(format_prix((float) $order['total'])), $h(zm_payment_method_label($order['payment_method'] ?? null))) . '</strong></p>'
            . '<p><a href="' . $h($suiviUrl) . '">' . t('commande.validee.btn_suivre') . '</a></p>'
            . '<p style="color:#666;font-size:12px;">' . t('email.new_order.footer') . '</p>'
            . '</div>';

        // Restaurer la langue de la session.
        $_SESSION['lang'] = $langSaved;

        return zm_send_mail_html($to, $subject, $html);
    } catch (Throwable $e) {
        error_log('[ZEROH MOVA][COMMANDE] Notification paiement client impossible : ' . $e->getMessage());
        return false;
    }
}

/**
 * Notifie l'admin qu'une commande vient d'être validée sur le site.
 *
 * Le DM Instagram n'étant pas automatisable sans l'API Meta officielle
 * (compte professionnel + app Meta + validation), cet email est le FILLET
 * DE SÉCURITÉ qui garantit qu'aucune commande n'est perdue, même si le
 * client n'envoie pas son message Instagram.
 *
 * Destinataire : MAIL_FROM (includes/config.php) — l'adresse d'entreprise,
 * celle qui envoie déjà les messages aux clients. Aucun réglage à faire
 * côté admin : un seul compte à maintenir.
 *
 * Jamais bloquant, ne lève jamais d'exception.
 *
 * @return bool true si l'email a été accepté par le transport.
 */
function zm_notify_admin_new_order(int $orderId): bool
{
    try {
        // Destinataire de la notification admin : MAIL_ADMIN.
        // L'expéditeur (From) reste MAIL_FROM (contact@zerohmova.com via Brevo).
        $to = defined('MAIL_ADMIN') ? trim((string) MAIL_ADMIN) : '';
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $stmt = db()->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return false;
        }

        $itemsStmt = db()->prepare('SELECT product_name, size, quantity, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
        $itemsStmt->execute(['id' => $orderId]);
        $items = $itemsStmt->fetchAll();

        $shop = get_setting('shop_name', SITE_NOM);
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $subject = '[' . $shop . '] Nouvelle commande ' . $order['order_number']
            . ' — ' . format_prix((float) $order['total']);

        $rows = '';
        foreach ($items as $item) {
            $noms = zm_format_personnalisation_noms($item);
            $nomsHtml = $noms !== ''
                ? '<br><span style="color:#666;font-size:12px;"><strong>Noms :</strong> ' . $noms . '</span>'
                : '';
            $rows .= '<tr>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h($item['product_name']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h($item['size']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . $h(zm_format_couleur_motif($item)) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:center;">' . (int) $item['quantity'] . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:right;">' . $h(format_prix((float) $item['subtotal'])) . '</td>'
                . '</tr>';
        }

        $adresse = $h(trim($order['address']
            . (!empty($order['district']) ? ', ' . $order['district'] : '')
            . ', ' . $order['postal_code'] . ' ' . $order['city'] . ', ' . $order['country']));

        $clientEmail = trim((string) ($order['email'] ?? ''));
        if ($clientEmail !== '' && !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $clientEmail = '';
        }

        $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222;">'
            . '<h2 style="margin:0 0 12px;">Nouvelle commande ' . $h($order['order_number']) . '</h2>'
            . '<p><strong>Client :</strong> ' . $h($order['full_name']) . '<br>'
            . '<strong>Téléphone :</strong> ' . $h($order['phone']) . '<br>'
            . '<strong>Email :</strong> ' . $h($order['email']) . '</p>'
            . '<p><strong>Adresse de livraison :</strong><br>' . $adresse . '</p>'
            . '<p><strong>Mode de paiement choisi :</strong> '
            . $h(zm_payment_method_label($order['payment_method'] ?? null)) . '</p>'
            . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:12px 0;">'
            . '<thead><tr style="background:#f5f5f5;">'
            . '<th align="left" style="padding:8px 10px;">Article</th>'
            . '<th align="left" style="padding:8px 10px;">Taille</th>'
            . '<th align="left" style="padding:8px 10px;">Couleur motif</th>'
            . '<th align="center" style="padding:8px 10px;">Qté</th>'
            . '<th align="right" style="padding:8px 10px;">Sous-total</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<p style="font-size:16px;"><strong>Montant total : '
            . $h(format_prix((float) $order['total'])) . '</strong></p>'
            . '</div>';

        // Reply-To = email du client : l'admin peut répondre directement au
        // client depuis sa messagerie (From reste MAIL_FROM pour SPF/DKIM).
        // Jamais l'inverse : l'email du client n'est PAS utilisé comme
        // destinataire ici (voir zm_notify_customer_new_order()).
        return zm_send_mail_html($to, $subject, $html, [], ($clientEmail !== '' ? $clientEmail : null));
    } catch (Throwable $e) {
        // Une notification ratée ne doit jamais invalider la commande.
        error_log('[ZEROH MOVA][COMMANDE] Notification admin impossible : ' . $e->getMessage());
        return false;
    }
}
