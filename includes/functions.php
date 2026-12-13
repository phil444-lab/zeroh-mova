<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/shipping.php';
require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/seo.php';

// ---------------------------------------------------------------------
// Affichage / formatage
// ---------------------------------------------------------------------

function format_prix(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' ' . DEVISE;
}

function e(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Construit l'URL d'une image produit.
 *
 * Si le chemin stocké en base est déjà une URL absolue (Cloudinary, ex.
 * https://res.cloudinary.com/...), on le retourne tel quel. Sinon on préfixe
 * BASE_URL pour obtenir une URL locale (assets/images/products/...).
 */
function image_url(string $path): string
{
    if ($path === '' || preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $base = rtrim((string) BASE_URL, '/');
    return $base !== '' ? $base . '/' . ltrim($path, '/') : '/' . ltrim($path, '/');
}

/**
 * Retourne l'URL d'une image, optimisée via Cloudinary quand c'est une URL
 * Cloudinary (ajoute w_, q_auto, f_auto pour alléger le transfert).
 *
 * Les URL locales (assets/...) sont retournées inchangées via image_url().
 * Cette fonction ne modifie PAS image_url() afin de ne pas casser les appels
 * existants (lightbox en pleine résolution, images injectées en ligne, etc.).
 *
 * @param string $path Chemin relatif ou URL absolue de l'image
 * @param int|null $width Largeur cible en px (ex. 400 pour une vignette)
 * @return string URL optimisée
 */
function image_cdn_url(string $path, ?int $width = null): string
{
    if (!$path || !preg_match('#^https://res\.cloudinary\.com/#i', $path)) {
        return image_url($path);
    }

    $transforms = [];
    if ($width) {
        $transforms[] = 'w_' . (int) $width;
    }
    $transforms[] = 'q_auto';
    $transforms[] = 'f_auto';
    $transform = implode(',', $transforms) . '/';

    // Cloudinary : .../image/upload/v1795880299/...
    // On insère les transformations entre /image/upload/ et la version v1/
    return preg_replace(
        '#(https://res\.cloudinary\.com/[^/]+/image/upload/)v\d+/#',
        '$1' . $transform,
        $path,
        1
    );
}

function slugify(string $texte): string
{
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
    $texte = strtolower($texte);
    $texte = preg_replace('/[^a-z0-9]+/', '-', $texte);
    return trim($texte, '-');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Régénère l'identifiant de session au moment d'un changement de privilège
 * (connexion client, connexion admin, inscription).
 *
 * Sans cela, un attaquant qui fixe à l'avance un identifiant de session
 * (« session fixation ») pourrait réutiliser cet identifiant APRÈS la
 * connexion de la victime et se retrouverait connecté à son compte.
 *
 * `true` = l'ancienne session est supprimée. Le panier et le jeton CSRF ne
 * survivent donc pas : on les reporte explicitement pour que le client ne
 * perde pas son panier en se connectant.
 *
 * À appeler EXCLUSIVEMENT sur un changement de privilège : régénérer l'ID en
 * cours de navigation invaliderait le panier de l'utilisateur.
 */
function zm_login_session_regenerate(): void
{
    // Clés qui doivent survivre au changement d'identifiant de session.
    // 'cart' : le client ne doit pas perdre son panier en se connectant.
    // 'csrf_token' : le formulaire qui vient d'être envoyé (et ses jetons
    //   déjà rendus) restent valides juste après la redirection.
    // 'register_warning' : message affiché après la redirection d'inscription.
    $aConserver = ['cart', 'csrf_token', 'register_warning'];

    $reporte = [];
    foreach ($aConserver as $cle) {
        if (array_key_exists($cle, $_SESSION)) {
            $reporte[$cle] = $_SESSION[$cle];
        }
    }

    session_regenerate_id(true);

    foreach ($reporte as $cle => $valeur) {
        $_SESSION[$cle] = $valeur;
    }
}

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Paramètres (table settings)
 *
 * Toute la table est lue en UNE seule requête puis conservée pour la durée du
 * script : get_setting() est appelé très souvent (nom de la boutique dans le
 * <head>, le pied de page, chaque e-mail, chaque commande…) et, sans ce cache,
 * chaque appel ferait un aller-retour MySQL.
 *
 * Le cache est réellement PARTAGÉ entre get_setting() et set_setting() : un
 * `static` déclaré dans chaque fonction serait propre à chacune, donc
 * l'écriture ne verrait jamais la lecture. On passe donc par une fonction qui
 * renvoie le tableau PAR RÉFÉRENCE — c'est ce qui rend le cache commun.
 */

/** Cache des paramètres, partagé par référence entre lecture et écriture. */
function &zm_settings_cache(): array
{
    static $cache = null;
    if ($cache === null) {
        // Tentative de lecture depuis le cache fichier (TTL 5 min) pour éviter
        // un aller-retour TiDB à chaque chargement de page.
        $cached = cache_get('zm_settings_all', 300);
        if ($cached !== false && is_array($cached)) {
            $cache = $cached;
        } else {
            $cache = [];
            foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
            cache_set('zm_settings_all', $cache, 300);
        }
    }
    return $cache;
}

function get_setting(string $cle, string $defaut = ''): string
{
    $cache = &zm_settings_cache();
    return $cache[$cle] ?? $defaut;
}

function set_setting(string $cle, string $valeur): void
{
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:cle, :valeur)
        ON DUPLICATE KEY UPDATE setting_value = :valeur2');
    $stmt->execute(['cle' => $cle, 'valeur' => $valeur, 'valeur2' => $valeur]);

    // Invalider le cache fichier des settings pour que la prochaine lecture
    // recharge les nouvelles valeurs depuis TiDB.
    cache_clear('zm_settings_all');

    // Sans cette mise à jour du cache, la page qui vient d'enregistrer un
    // paramètre afficherait l'ANCIENNE valeur jusqu'au rechargement : l'admin
    // voit « Paramètres enregistrés. »… mais l'ancien nom de boutique reste à
    // l'écran. On aligne donc le cache sur ce qui vient d'être écrit.
    $cache = &zm_settings_cache();
    $cache[$cle] = $valeur;
}

/**
 * Annule automatiquement les commandes « En attente de paiement » créées il y a
 * plus de ORDER_EXPIRY_HOURS heures (checkouts abandonnés : client parti chez
 * Stripe/FedaPay sans payer, ou paiement Mobile Money refusé jamais relancé).
 * Retourne le nombre de commandes annulées.
 *
 * Sécurité : ne touche qu'aux commandes dont payment_status est 'pending' ou
 * 'failed' (refusé) — une commande déjà payée ne peut jamais être annulée ici.
 * Et si un paiement arrivait malgré tout après annulation (webhook tardif),
 * mark_order_paid() repasserait la commande en 'paid' : l'argent encaissé prime
 * toujours.
 *
 * Le nouveau parcours de commande (règlement hors site via Instagram) utilise
 * le statut 'pending_confirmation' : ces commandes sont volontairement
 * EXCLUES de l'expiration automatique, car leur règlement se fait en direct
 * avec la boutique — les annuler après 24 h ferait perdre de vraies commandes.
 *
 * Throttlée à une exécution par heure (table settings) pour ne rien coûter
 * aux chargements de page. Appelée depuis les pages admin.
 */
function expire_stale_orders(): int
{
    $hours = defined('ORDER_EXPIRY_HOURS') ? max(1, (int) ORDER_EXPIRY_HOURS) : 24;

    $last = (int) get_setting('orders_expiry_last_run', '0');
    if (time() - $last < 3600) {
        return 0;
    }
    set_setting('orders_expiry_last_run', (string) time());

    // Récupère les commandes à annuler pour restaurer leur stock si l'une
    // d'elles était paradoxalement déjà payée (cas incohérent, mais géré
    // par sécurité par restore_order_stock()).
    $stmtIds = db()->prepare(
        "SELECT id FROM orders
          WHERE status = 'pending_payment'
            AND payment_status IN ('pending', 'failed')
            AND created_at < DATE_SUB(NOW(), INTERVAL :hours HOUR)"
    );
    $stmtIds->execute(['hours' => $hours]);
    $ids = $stmtIds->fetchAll(PDO::FETCH_COLUMN);

    foreach ($ids as $orderId) {
        restore_order_stock((int) $orderId);
    }

    $stmt = db()->prepare(
        "UPDATE orders SET status = 'cancelled'
          WHERE status = 'pending_payment'
            AND payment_status IN ('pending', 'failed')
            AND created_at < DATE_SUB(NOW(), INTERVAL :hours HOUR)"
    );
    $stmt->execute(['hours' => $hours]);
    return $stmt->rowCount();
}

// ---------------------------------------------------------------------
// Numéro de commande
// ---------------------------------------------------------------------

function generer_numero_commande(): string
{
    $prefixe = get_setting('order_prefix', 'ZM');
    $pdo = db();

    do {
        $numero = sprintf('%s-%s-%04d', $prefixe, date('ymd'), random_int(0, 9999));
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_number = :n');
        $stmt->execute(['n' => $numero]);
        $existe = (int) $stmt->fetchColumn() > 0;
    } while ($existe);

    return $numero;
}

// ---------------------------------------------------------------------
// Auth admin
// ---------------------------------------------------------------------

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        redirect(BASE_URL . '/admin/login.php');
    }
}

// ---------------------------------------------------------------------
// Forçage HTTPS (admin)
// ---------------------------------------------------------------------

/**
 * Redirige vers HTTPS si la requête arrive en HTTP.
 *
 * Détection : $_SERVER['HTTPS'] (FrankenPHP/Caddy direct) ou l'en-tête
 * X-Forwarded-Proto (derrière reverse-proxy / edge TLS). Appelé en tête de
 * chaque page admin (auth.php) et de la page de login.
 */
function zm_force_https(): void
{
    // Développement local : le serveur PHP intégré ou WAMP sert du HTTP pur.
    // Rediriger vers https://127.0.0.1 casserait l'accès à l'admin.
    $hote = strtolower((string) (explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]));
    if ($hote === '127.0.0.1' || $hote === 'localhost' || $hote === '::1'
        || $hote === '[::1]' || str_ends_with($hote, '.test') || str_ends_with($hote, '.local')) {
        return;
    }

    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO']
        ?? $_SERVER['HTTP_X_FORWARDED_PROTOCOL'] ?? ''));
    if (!$https && $forwardedProto !== 'https') {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains', true, 308);
        header('Location: https://' . $host . $uri, true, 308);
        exit;
    }
}

// ---------------------------------------------------------------------
// Rate limiting connexion admin (par IP ET par identifiant)
// ---------------------------------------------------------------------

define('ZM_LOGIN_MAX_FAILS', 5);   // échecs max avant verrouillage temporaire
define('ZM_LOGIN_LOCKOUT_SECONDS', 15 * 60); // durée du verrouillage : 15 min

/**
 * Adresse IP cliente réelle, même derrière un reverse-proxy.
 */
function zm_login_client_ip(): string
{
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $header) {
        $value = (string) ($_SERVER[$header] ?? '');
        if ($value !== '') {
            $ips = explode(',', $value);
            return trim($ips[0]);
        }
    }
    return '0.0.0.0';
}

function zm_login_key(string $scope, string $value): string
{
    return 'zm_login_fail_' . $scope . ':' . preg_replace('/[^a-z0-9._:-]/i', '_', $value);
}

/**
 * État du rate-limit pour une clé donnée.
 * Retourne ['blocked'=>bool, 'attempts'=>int, 'retry_after'=>int (secondes)].
 */
function zm_login_rate_limit(string $key): array
{
    $data = (array) cache_get($key, ZM_LOGIN_LOCKOUT_SECONDS);
    $attempts = (int) ($data['attempts'] ?? 0);
    $firstFail = (int) ($data['first_fail'] ?? 0);
    $now = time();
    $retryAfter = 0;
    $blocked = false;

    if ($attempts >= ZM_LOGIN_MAX_FAILS) {
        $retryAfter = (int) max(0, ZM_LOGIN_LOCKOUT_SECONDS - ($now - $firstFail));
        $blocked = $retryAfter > 0;
        if (!$blocked) {
            $attempts = 0;
            $firstFail = 0;
        }
    }

    return ['blocked' => $blocked, 'attempts' => $attempts, 'retry_after' => $retryAfter];
}

/**
 * Enregistre un échec de connexion pour la clé donnée (IP ou identifiant).
 */
function zm_login_record_fail(string $key): void
{
    $now = time();
    $data = (array) cache_get($key, ZM_LOGIN_LOCKOUT_SECONDS);
    $attempts = (int) ($data['attempts'] ?? 0) + 1;
    $firstFail = !empty($data['first_fail']) ? (int) $data['first_fail'] : $now;
    if ($attempts === 1) {
        $firstFail = $now;
    }
    cache_set($key, ['attempts' => $attempts, 'first_fail' => $firstFail], ZM_LOGIN_LOCKOUT_SECONDS);
}

/**
 * Efface le compteur d'échecs d'une clé (connexion réussie).
 */
function zm_login_clear(string $key): void
{
    cache_clear($key);
}

// ---------------------------------------------------------------------
// 2FA TOTP (Google Authenticator) — admin
// ---------------------------------------------------------------------

/**
 * Décode un secret base32 vers ses octets bruts.
 */
function zm_totp_base32_decode(string $secret): ?string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = strtoupper(trim($secret));
    if (!preg_match('/^[A-Z2-7]+=?=?$/', $secret) || strlen($secret) % 8 !== 0) {
        return null;
    }
    $secret = rtrim($secret, '=');
    $binary = '';
    $buffer = 0;
    $bitsLeft = 0;
    for ($i = 0; $i < strlen($secret); $i++) {
        $value = strpos($alphabet, $secret[$i]);
        if ($value === false) {
            return null;
        }
        $buffer = ($buffer << 5) | $value;
        $bitsLeft += 5;
        if ($bitsLeft >= 8) {
            $bitsLeft -= 8;
            $binary .= chr(($buffer >> $bitsLeft) & 0xFF);
        }
    }
    return $binary;
}

/**
 * Génère un secret TOTP aléatoire (base32, 160 bits).
 */
function zm_totp_secret(int $length = 32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

/**
 * Calcule le code TOTP à 6 chiffres pour un secret et un pas de temps.
 */
function zm_totp_code(string $secret, int $timeStep = null): string
{
    $binary = zm_totp_base32_decode($secret);
    if ($binary === null) {
        return '000000';
    }
    $timeStep = $timeStep ?? (int) floor(time() / 30);
    $timeBytes = pack('N2', 0, $timeStep);
    $hash = hash_hmac('sha1', $timeBytes, $binary, true);
    $offset = ord(substr($hash, -1)) & 0x0F;
    $truncated = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;
    return str_pad((string) ($truncated % 1000000), 6, '0', STR_PAD_LEFT);
}

/**
 * Vérifie un code TOTP (fenêtre ±1 pas de 30 s pour la tolérance horaire).
 */
function zm_totp_verify(string $secret, string $code): bool
{
    $code = (string) $code;
    if (!preg_match('/^\d{6}$/', $code)) {
        return false;
    }
    $now = (int) floor(time() / 30);
    foreach ([$now - 1, $now, $now + 1] as $step) {
        if (hash_equals(zm_totp_code($secret, $step), $code)) {
            return true;
        }
    }
    return false;
}

/**
 * URL QR Code (Google Chart API) pour l'import dans Google Authenticator.
 */
function zm_totp_qr_url(string $username, string $secret, string $issuer = 'ZEROH MOVA'): string
{
    $label = urlencode($issuer . ':' . $username);
    $secretUrl = urlencode($secret);
    $issuerUrl = urlencode($issuer);
    return 'https://chart.googleapis.com/chart?chs=200x200&chld=L|0&cht=qr'
        . '&chl=otpauth://totp/' . $label . '?secret=' . $secretUrl . '&issuer=' . $issuerUrl;
}

/**
 * Indique si la 2FA est activée pour un utilisateur admin (ligne fetchée).
 */
function zm_totp_is_enabled(array $admin): bool
{
    return !empty($admin['totp_enabled']) && !empty($admin['totp_secret']);
}

// ---------------------------------------------------------------------
// Auth client (optionnel — le paiement invité reste toujours possible)
// ---------------------------------------------------------------------

function is_customer_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

function current_customer(): ?array
{
    if (!is_customer_logged_in()) {
        return null;
    }
    static $customer = null;
    if ($customer === null) {
        // Le pays n'appartient pas à customers : il est stocké dans
        // customer_addresses.country et sera repris séparément par le panier.
        $stmt = db()->prepare('SELECT id, email, name, phone FROM customers WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['customer_id']]);
        $customer = $stmt->fetch() ?: null;
    }
    return $customer;
}

// ---------------------------------------------------------------------
// Statuts commande (libellés lisibles)
// ---------------------------------------------------------------------

/**
 * Libellés lisibles des statuts de commande.
 *
 * Les DEUX premiers statuts se ressemblent à première vue, mais décrivent
 * deux temps différents du même moment :
 *   - `pending_payment`      : commande FANTÔME, créée par le panier, jamais
 *                              validée par le client. Elle est supprimée s'il
 *                              revient au panier et sert de commande de
 *                              travail pour le récapitulatif. Ce n'est pas
 *                              encore une commande — d'où « en attente de
 *                              validation », qui évite de laisser croire au
 *                              client qu'une commande payée est en attente ;
 *   - `pending_confirmation` : VRAIE commande, validée par le client, qui
 *                              attend son règlement auprès de la boutique.
 */
function libelle_statut(string $statut): string
{
    // Libellés traduits (clés `statut.*`) ; repli sur le slug si la clé manque.
    $cle = 'statut.' . $statut;
    $libelle = t($cle);
    return $libelle !== $cle ? $libelle : $statut;
}

function badge_couleur_statut(string $statut): string
{
    return match ($statut) {
        'pending_payment' => 'badge-amber',
        'pending_confirmation' => 'badge-purple',
        'paid' => 'badge-blue',
        'processing' => 'badge-purple',
        'shipped' => 'badge-teal',
        'delivered' => 'badge-green',
        'cancelled' => 'badge-red',
        default => 'badge-gray',
    };
}

/**
 * Couleur d'un statut pour les graphiques (admin/index.php).
 *
 * Volontairement alignée sur les couleurs des badges ci-dessus, pour qu'un
 * statut ne change pas de couleur entre le graphique et le tableau des
 * commandes. Les deux listes doivent rester cohérentes : ajouter un statut
 * dans libelle_statut() impose de l'ajouter ici aussi.
 */
function zm_status_color(string $statut): string
{
    return match ($statut) {
        'pending_payment' => '#e0ac3f',      // ambre  = en attente de validation
        'pending_confirmation' => '#bb86e0',  // violet = en attente de paiement
        'paid' => '#6fa8ea',                 // bleu   = payée
        'processing' => '#bb86e0',           // violet = en préparation
        'shipped' => '#4fd1c1',               // turquoise = expédiée
        'delivered' => '#6fd17a',             // vert   = livrée
        'cancelled' => '#f28b96',             // rouge  = annulée
        default => '#6a6a70',
    };
}

/** Liste ordonnée des statuts de commande, pour les graphiques et filtres. */
function zm_order_status_list(): array
{
    return [
        'pending_payment',
        'pending_confirmation',
        'paid',
        'processing',
        'shipped',
        'delivered',
        'cancelled',
    ];
}

function libelle_statut_achat(string $statut): string
{
    return match ($statut) {
        'ordered' => 'Commandé',
        'received' => 'Reçu',
        'cancelled' => 'Annulé',
        default => $statut,
    };
}

function libelle_type_partenaire(string $type): string
{
    return match ($type) {
        'influenceur' => 'Influenceur',
        'revendeur' => 'Revendeur',
        'collab' => 'Collaboration',
        'autre' => 'Autre',
        default => $type,
    };
}

function statut_ordre(string $statut): int
{
    return match ($statut) {
        'pending_payment' => 0,
        // Commande validée mais pas encore réglée : la première étape de la
        // timeline (« Payée ») n'est donc pas atteinte.
        'pending_confirmation' => 0,
        'paid' => 1,
        'processing' => 2,
        'shipped' => 3,
        'delivered' => 4,
        'cancelled' => -1,
        default => 0,
    };
}
/**
 * Charge une commande pour la carte de suivi, après avoir vérifié que le
 * demandeur a le droit de la voir.
 *
 * Trois modes d'accès, du plus fort au plus faible :
 *
 *  1. client connecté  → la commande doit être la sienne (customer_id) ;
 *  2. email saisi      → doit correspondre exactement à celui de la
 *                        commande (preuve d'accès des commandes invités) ;
 *  3. commande de CETTE session → le client vient de valider cette commande
 *                        dans ce navigateur (session posée par
 *                        api/confirm_order.php). C'est ce qui permet au
 *                        bouton « Suivre ma commande » de la page de
 *                        confirmation d'amener directement à la carte, sans
 *                        avoir à faire circuler son email dans l'URL — il
 *                        finirait dans l'historique du navigateur et dans
 *                        l'en-tête Referer.
 *
 * @param string      $orderNumber Numéro de commande.
 * @param string      $email       Email fourni (vide pour un client connecté).
 * @param string|null $error       Sortie : message à afficher si refus.
 *
 * @return array{order: array, items: array}|null La commande et ses lignes,
 *         ou null si refus (le motif est alors dans $error).
 */
function zm_load_order_for_tracking(string $orderNumber, string $email, ?string &$error = null): ?array
{
    $error = null;
    $orderNumber = trim($orderNumber);
    $email = trim($email);

    if ($orderNumber === '') {
        $error = t('account.erreur_numero_absent');
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n');
    $stmt->execute(['n' => $orderNumber]);
    $order = $stmt->fetch();

    if (!$order) {
        $error = t('account.erreur_introuvable');
        return null;
    }

    $estSaCommandeConnecte = is_customer_logged_in()
        && (int) $order['customer_id'] === (int) $_SESSION['customer_id'];
    $estCommandeDeSession = ($_SESSION['last_confirmed_order'] ?? null) === $orderNumber;
    $emailCorrect = $email !== ''
        && hash_equals(strtolower($order['email']), strtolower($email));

    if (!$estSaCommandeConnecte && !$estCommandeDeSession && !$emailCorrect) {
        // Aucune preuve d'accès. Message adapté au cas : un client invité
        // sans email doit savoir QUOI faire, pas seulement que ça échoue.
        $error = ($email === '')
            ? t('account.erreur_email_requis')
            : t('account.erreur_introuvable');
        return null;
    }

    $itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id');
    $itemsStmt->execute(['id' => $order['id']]);

    return ['order' => $order, 'items' => $itemsStmt->fetchAll()];
}

/**
 * Rend la carte de suivi d'une commande (timeline + articles + totaux + adresse).
 * Source unique du markup : utilisée par account/dashboard.php (rendu serveur,
 * fallback sans JS) ET par api/order_details.php (réponse AJAX).
 */
function zm_render_tracking_card(array $order, array $items): string
{
    $steps = [t('timeline.paye'), t('timeline.preparation'), t('timeline.expediee'), t('timeline.livree')];
    $current = statut_ordre($order['status']);

    $timeline = '';
    if ($order['status'] !== 'cancelled') {
        $timeline = '<div class="zm-timeline">';
        $i = 0;
        foreach ($steps as $label) {
            $i++;
            $timeline .= '<div class="zm-timeline-step ' . ($i <= $current ? 'done' : '') . '">'
                . '<div class="zm-timeline-dot">' . ($i <= $current ? '&#10003;' : $i) . '</div>'
                . e($label) . '</div>';
        }
        $timeline .= '</div>';
    }

    $rows = '';
    foreach ($items as $item) {
        $noms = zm_format_personnalisation_noms($item);
        $nomsHtml = $noms !== ''
            ? '<br><span style="color:#666;font-size:11px;"><strong>' . t('timeline.noms') . '</strong> ' . $noms . '</span>'
            : '';
        $rows .= '<tr>'
            . '<td>' . e($item['product_name']) . $nomsHtml . '</td>'
            . '<td>' . e($item['size']) . '</td>'
            . '<td>' . zm_format_couleur_motif($item) . '</td>'
            . '<td>' . (int) $item['quantity'] . '</td>'
            . '<td>' . format_prix((float) $item['subtotal']) . '</td>'
            . '</tr>';
    }

    return '<div class="zm-panel-card">'
        . '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">'
        . '<h3 class="h5 mb-0">' . e(t('timeline.commande', [$order['order_number']])) . '</h3>'
        . '<span class="badge-status ' . badge_couleur_statut($order['status']) . '">' . libelle_statut($order['status']) . '</span>'
        . '</div>'
        . $timeline
        . '<div class="table-responsive"><table class="table zm-table">'
        . '<thead><tr><th>' . t('timeline.article') . '</th><th>' . t('timeline.taille') . '</th><th>' . t('timeline.noms_personnalisation') . '</th><th>' . t('timeline.couleur_motif') . '</th><th>' . t('timeline.qte') . '</th><th>' . t('timeline.sous_total') . '</th></tr></thead>'
        . '<tbody>' . $rows . '</tbody></table></div>'
        . '<div class="zm-track-total"><span>' . t('timeline.total') . '</span><span>' . format_prix((float) $order['total']) . '</span></div>'
        . '<p class="small text-secondary mt-3 mb-0">'
        . e(t('timeline.livraison_a', [
            trim(($order['address'] ?? '') . (!empty($order['district']) ? ', ' . $order['district'] : ''))
            . ', ' . $order['postal_code'] . ' ' . $order['city'] . ', ' . $order['country'],
        ]))
        . '</p></div>';
}

// ---------------------------------------------------------------------
// Produits
// ---------------------------------------------------------------------

function get_products(bool $price_asc = false, ?int $categoryId = null): array
{
    // Cache fichier 5 min : le catalogue change peu, éviter plusieurs
    // requêtes TiDB à chaque chargement de la boutique / page d'accueil.
    $cacheKey = 'zm_products_' . ($categoryId ?? 'all') . '_' . ($price_asc ? 'asc' : 'desc');
    $cached = cache_get($cacheKey, 300);
    if ($cached !== false && is_array($cached)) {
        return $cached;
    }

    // Par défaut : ordre de création (utilisé par les pièces phares de l'accueil).
    // La boutique trie du prix le plus bas au plus élevé (id en tie-break).
    // $categoryId : filtre boutique par catégorie (DISTINCT car la liaison
    // produit↔catégorie est plusieurs-à-plusieurs).
    if ($categoryId !== null) {
        // En boutique, on affiche d'abord les produits exclusifs à cette
        // catégorie (une seule catégorie liée, ex. uniquement « Femmes »), puis
        // les produits mixtes (liés à plusieurs catégories), puis on trie par
        // prix croissant au sein de chaque groupe.
        // Remplacement de la sous-requête corrélée (N+1) par un LEFT JOIN +
        // GROUP BY : une seule passe sur product_categories suffit.
        $order = $price_asc ? 'price ASC, id ASC' : 'id ASC';
        $stmt = db()->prepare("
            SELECT p.*, COUNT(pc2.category_id) AS cat_count
            FROM products p
            JOIN product_categories pc ON pc.product_id = p.id
            LEFT JOIN product_categories pc2 ON pc2.product_id = p.id
            WHERE p.active = 1 AND pc.category_id = :category_id
            GROUP BY p.id
            ORDER BY cat_count ASC, $order
        ");
        $stmt->execute(['category_id' => $categoryId]);
        $result = $stmt->fetchAll();
    } else {
        $order = $price_asc ? 'ORDER BY price ASC, id ASC' : 'ORDER BY id ASC';
        $result = db()->query("SELECT * FROM products WHERE active = 1 $order")->fetchAll();
    }

    cache_set($cacheKey, $result, 300);
    return $result;
}

function get_product_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE slug = :slug AND active = 1');
    $stmt->execute(['slug' => $slug]);
    return $stmt->fetch() ?: null;
}

function get_product_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

/**
 * Description d'un produit dans la langue active du site.
 * En anglais, la description anglaise est servie dès qu'elle est renseignée ;
 * sinon (ou en français) on retombe sur la description française.
 */
function zm_product_description(array $product): string
{
    $fr = (string) ($product['description'] ?? '');
    $en = trim((string) ($product['description_en'] ?? ''));

    if (zm_langue() === 'en' && $en !== '') {
        return $en;
    }

    return $fr;
}

function get_product_images(int $productId): array
{
    $stmt = db()->prepare('SELECT * FROM product_images WHERE product_id = :id ORDER BY sort_order ASC');
    $stmt->execute(['id' => $productId]);
    return $stmt->fetchAll();
}

function get_product_sizes(int $productId): array
{
    $stmt = db()->prepare("SELECT * FROM product_sizes WHERE product_id = :id ORDER BY FIELD(size,'XS','S','M','L','XL','2XL')");
    $stmt->execute(['id' => $productId]);
    return $stmt->fetchAll();
}

/**
 * Retourne le stock disponible pour une taille d'un produit, ou null si la
 * combinaison produit/taille n'existe pas.
 */
function get_product_size_stock(int $productId, string $size): ?int
{
    $stmt = db()->prepare('SELECT stock FROM product_sizes WHERE product_id = :id AND size = :size');
    $stmt->execute(['id' => $productId, 'size' => $size]);
    $row = $stmt->fetch();
    return $row ? (int) $row['stock'] : null;
}

// ---------------------------------------------------------------------
// Catégories (boutique — liaison plusieurs-à-plusieurs avec les produits)
// ---------------------------------------------------------------------

/**
 * Toutes les catégories, triées (ordre manuel puis alphabétique).
 * product_count compte les produits ACTIFS (ce que voit la boutique publique).
 */
function get_categories(): array
{
    // Cache fichier 10 min : les catégories changent rarement, éviter une
    // requête TiDB avec sous-requête corrélée à chaque page.
    $cached = cache_get('zm_categories_all', 600);
    if ($cached !== false && is_array($cached)) {
        return $cached;
    }

    $result = db()->query('SELECT c.*, (SELECT COUNT(*) FROM product_categories pc
            JOIN products p ON p.id = pc.product_id
            WHERE pc.category_id = c.id AND p.active = 1) AS product_count
        FROM categories c
        ORDER BY c.sort_order ASC, c.name ASC')->fetchAll();
    cache_set('zm_categories_all', $result, 600);
    return $result;
}

function get_category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = :slug');
    $stmt->execute(['slug' => $slug]);
    return $stmt->fetch() ?: null;
}

function get_product_categories(int $productId): array
{
    $stmt = db()->prepare('SELECT c.id, c.name, c.slug FROM categories c
        JOIN product_categories pc ON pc.category_id = c.id
        WHERE pc.product_id = :id
        ORDER BY c.sort_order ASC, c.name ASC');
    $stmt->execute(['id' => $productId]);
    return $stmt->fetchAll();
}

/** IDs des catégories d'un produit (pour cocher les cases du formulaire admin). */
function get_product_category_ids(int $productId): array
{
    return array_map('intval', array_column(get_product_categories($productId), 'id'));
}

/**
 * Remplace les catégories d'un produit (formulaire admin : cases à cocher).
 * Atomique : suppression puis réinsertion dans une transaction. Les IDs qui
 * n'existent plus en base sont simplement ignorés.
 */
function set_product_categories(int $productId, array $categoryIds): void
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM product_categories WHERE product_id = :id')->execute(['id' => $productId]);
        if ($ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("INSERT IGNORE INTO product_categories (product_id, category_id)
                SELECT ?, c.id FROM categories c WHERE c.id IN ($placeholders)");
            $stmt->execute(array_merge([$productId], $ids));
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Vérifie qu'un produit appartient à une catégorie donnée (liaison
 * plusieurs-à-plusieurs via product_categories).
 */
function produit_dans_categorie(int $productId, int $categoryId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM product_categories WHERE product_id = :pid AND category_id = :cid LIMIT 1');
    $stmt->execute(['pid' => $productId, 'cid' => $categoryId]);
    return $stmt->fetch() !== false;
}

/**
 * Retourne le nom d'une catégorie par son ID, ou null si introuvable.
 */
function nom_categorie_par_id(int $categoryId): ?string
{
    $stmt = db()->prepare('SELECT name FROM categories WHERE id = :id');
    $stmt->execute(['id' => $categoryId]);
    $row = $stmt->fetch();
    return $row ? (string) $row['name'] : null;
}

// ---------------------------------------------------------------------
// Panier (session)
// ---------------------------------------------------------------------

function &cart_items(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function cart_add(int $productId, string $size, int $qty = 1, ?string $colorMode = null, ?string $colorValue = null, ?int $colorAngle = null, ?array $personnalisationNoms = null): bool
{
    // Même borne que le panier : entre 1 et 20 par ligne.
    $qty = max(1, min(20, $qty));

    // Vérification du stock : la taille doit exister et le stock suffisant
    // (en tenant compte de ce qui est déjà au panier pour cette même ligne).
    $stock = get_product_size_stock($productId, $size);
    if ($stock === null) {
        return false; // Taille inexistante pour ce produit
    }
    $cart = &cart_items();
    // La clé intègre les attributs de couleur (mode, valeur, angle) afin que
    // le même produit en même taille mais avec une couleur différente crée
    // UNE LIGNE DISTINCTE au panier, au lieu de fusionner la quantité sur la
    // ligne existante et d'écraser la couleur choisie.
    $key = $productId . '_' . $size . '_' . ($colorMode ?? '') . '_' . ($colorValue ?? '') . '_' . ($colorAngle ?? '');
    $qtyDejaAuPanier = isset($cart[$key]) ? (int) ($cart[$key]['qty'] ?? 0) : 0;
    if ($stock < $qtyDejaAuPanier + $qty) {
        return false; // Stock insuffisant
    }

    $couleur = [];
    if ($colorMode !== null) {
        $couleur['color_mode'] = $colorMode;
    }
    if ($colorValue !== null) {
        $couleur['color_value'] = $colorValue;
    }
    if ($colorAngle !== null) {
        $couleur['color_angle'] = $colorAngle;
    }
    // Noms de personnalisation (article "I FEEL THE ZEROH") : tableau de noms, un par quantité.
    if ($personnalisationNoms !== null) {
        $noms = array_filter(array_map('trim', (array) $personnalisationNoms), fn($n) => $n !== '');
        $couleur['personnalisation_noms'] = array_values($noms);
    }
    if (isset($cart[$key])) {
        $cart[$key]['qty'] = min(20, $cart[$key]['qty'] + $qty);
        // Si une couleur ou des noms sont fournis, on les met à jour sur la ligne existante.
        if ($couleur !== []) {
            $cart[$key] = array_merge($cart[$key], $couleur);
        }
    } else {
        $cart[$key] = array_merge(['product_id' => $productId, 'size' => $size, 'qty' => $qty], $couleur);
    }

    return true;
}

function cart_update(string $key, int $qty): void
{
    $cart = &cart_items();
    if ($qty <= 0) {
        unset($cart[$key]);
    } elseif (isset($cart[$key])) {
        $cart[$key]['qty'] = $qty;
    }
}

function cart_remove(string $key): void
{
    $cart = &cart_items();
    unset($cart[$key]);
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

function cart_count(): int
{
    $count = 0;
    foreach (cart_items() as $item) {
        $count += $item['qty'];
    }
    return $count;
}

/**
 * Retourne les lignes du panier enrichies des infos produit (nom, prix, image, stock dispo).
 */
function cart_lines(): array
{
    $cart = cart_items();
    if (empty($cart)) {
        return [];
    }

    // IDs produits distincts présents au panier (évite les requêtes en double
    // si le même article est présent plusieurs fois avec des quantités).
    $productIds = [];
    foreach ($cart as $item) {
        $pid = (int) ($item['product_id'] ?? 0);
        if ($pid > 0) {
            $productIds[$pid] = true;
        }
    }
    $productIds = array_keys($productIds);

    // --- 1 seule requête : tous les produits du panier d'un coup ---
    $products = [];
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = db()->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        foreach ($stmt->fetchAll() as $p) {
            $products[(int) $p['id']] = $p;
        }
    }

    // --- 1 seule requête : le stock par taille pour chaque produit du panier ---
    $stocks = [];
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = db()->prepare(
            "SELECT product_id, size, stock FROM product_sizes WHERE product_id IN ($placeholders)"
        );
        $stmt->execute($productIds);
        foreach ($stmt->fetchAll() as $s) {
            $stocks[(int) $s['product_id']][$s['size']] = (int) $s['stock'];
        }
    }

    // --- 1 seule requête : la 1re image de chaque produit du panier ---
    $images = [];
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = db()->prepare(
            "SELECT * FROM product_images WHERE product_id IN ($placeholders)
             ORDER BY product_id ASC, sort_order ASC"
        );
        $stmt->execute($productIds);
        foreach ($stmt->fetchAll() as $img) {
            $pid = (int) $img['product_id'];
            if (!isset($images[$pid])) {
                $images[$pid] = $img['path'];
            }
        }
    }

    $lines = [];
    foreach ($cart as $key => $item) {
        $productId = (int) ($item['product_id'] ?? 0);
        $product = $products[$productId] ?? null;
        if (!$product) {
            continue;
        }
        $size = $item['size'];
        $stock = $stocks[$productId][$size] ?? 0;
        $lines[] = [
            'key' => $key,
            'product_id' => $product['id'],
            'name' => $product['name'],
            'size' => $size,
            'qty' => $item['qty'],
            // Surcharge dégradé : +5 € par article quand le motif est en dégradé.
            'price' => (float) $product['price'] + (($item['color_mode'] ?? null) === 'gradient' ? 5.0 : 0.0),
            'subtotal' => ((float) $product['price'] + (($item['color_mode'] ?? null) === 'gradient' ? 5.0 : 0.0)) * (int) $item['qty'],
            'color_mode' => $item['color_mode'] ?? null,
            'color_value' => $item['color_value'] ?? null,
            'color_angle' => $item['color_angle'] ?? null,
            'personnalisation_noms' => $item['personnalisation_noms'] ?? null,
            // Poids unitaire en kg (déf. 0,3 kg si non renseigné)
            'weight_kg' => (float) ($product['weight_kg'] ?? 0) > 0 ? (float) $product['weight_kg'] : 0.3,
            'image' => $images[$product['id']] ?? null,
            'stock' => $stock,
            'stock_suffisant' => $stock >= (int) $item['qty'],
        ];
    }
    return $lines;
}

function cart_subtotal(): float
{
    $total = 0.0;
    foreach (cart_lines() as $line) {
        $total += $line['subtotal'];
    }
    return $total;
}

// ---------------------------------------------------------------------
// Vérifie si un article du panier est un sleeve dont la taille est
// concernée par la disponibilité fin décembre (20 décembre).
// Règles : noir → S, L, M ; rouge → S, M ; rose → S, L, M.
// ---------------------------------------------------------------------
function is_late_december_sleeve(int $productId, string $size): bool
{
    $product = get_product_by_id($productId);
    if (!$product) {
        return false;
    }
    $slugLower = strtolower((string)($product['slug'] ?? ''));
    $nameLower = strtolower((string)($product['name'] ?? ''));
    if (!str_contains($slugLower, 'sleeve')) {
        return false;
    }
    if (str_contains($slugLower, 'black') || str_contains($nameLower, 'noir')) {
        $color = 'black';
    } elseif (str_contains($slugLower, 'red') || str_contains($nameLower, 'rouge')) {
        $color = 'red';
    } elseif (str_contains($slugLower, 'pink') || str_contains($nameLower, 'rose')) {
        $color = 'pink';
    } else {
        return false;
    }
    $allowed = match ($color) {
        'black' => ['S', 'L', 'M'],
        'red'   => ['S', 'M'],
        'pink'  => ['S', 'L', 'M'],
        default => [],
    };
    return in_array($size, $allowed, true);
}

// ---------------------------------------------------------------------
// Codes promo
// ---------------------------------------------------------------------

/**
 * Vérifie un code promo et retourne ['ok'=>bool, 'error'=>?string, 'coupon'=>?array].
 */
function validate_coupon(string $code): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'error' => t('coupon.code_requis')];
    }
    $stmt = db()->prepare('SELECT * FROM coupons WHERE code = :code');
    $stmt->execute(['code' => $code]);
    $coupon = $stmt->fetch();

    if (!$coupon || !$coupon['active']) {
        return ['ok' => false, 'error' => t('coupon.code_invalide')];
    }
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < strtotime('today')) {
        return ['ok' => false, 'error' => t('coupon.code_expire')];
    }
    if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
        return ['ok' => false, 'error' => t('coupon.limite_atteinte')];
    }

    return ['ok' => true, 'coupon' => $coupon];
}

/**
 * Marque une commande comme payée et incrémente l'usage du code promo associé (une seule fois).
 */
function mark_order_paid(int $orderId): void
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT coupon_code, payment_status FROM orders WHERE id = :id');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
    if (!$order || $order['payment_status'] === 'paid') {
        return;
    }

    $pdo->prepare('UPDATE orders SET status = "paid", payment_status = "paid" WHERE id = :id')->execute(['id' => $orderId]);

    if (!empty($order['coupon_code'])) {
        $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE code = :code')->execute(['code' => $order['coupon_code']]);
    }

    $itemsStmt = $pdo->prepare('SELECT product_id, size, quantity FROM order_items WHERE order_id = :id');
    $itemsStmt->execute(['id' => $orderId]);
    $decrementStmt = $pdo->prepare('UPDATE product_sizes SET stock = GREATEST(0, stock - :qty) WHERE product_id = :pid AND size = :size');
    foreach ($itemsStmt->fetchAll() as $item) {
        if ($item['product_id'] === null) {
            continue;
        }
        $decrementStmt->execute(['qty' => $item['quantity'], 'pid' => $item['product_id'], 'size' => $item['size']]);
    }

    // Envoi du reçu personnalisé ZEROH MOVA (une seule fois, jamais bloquant).
    require_once __DIR__ . '/mailer.php';
    zm_send_order_receipt($orderId);
}
/**
 * Annule une commande encore en attente de paiement (abandon confirmé du
 * client : fermeture de la page de paiement, transaction annulée...).
 *
 * IMPORTANT : la ligne est CONSERVÉE, jamais supprimée. Si le paiement finit
 * malgré tout par aboutir (ex. validation du push Mobile Money APRÈS
 * fermeture de la page FedaPay), le webhook FedaPay repassera la commande
 * en « payée » via mark_order_paid(), qui n'exclut que le statut 'paid'.
 * La garde WHERE garantit qu'on ne touche jamais une commande déjà payée
 * ou avancée par l'admin.
 */
/**
 * Rend le stock aux tailles des articles d'une commande qui va être annulée.
 *
 * Le stock est réservé dès la validation de la commande par le client
 * (api/confirm_order.php : passage en 'pending_confirmation') et à nouveau
 * décrémenté par mark_order_paid() quand la commande passe en 'paid'.
 * Cette fonction restaure donc le stock pour toute commande qui a pu le
 * réserver : 'pending_confirmation', 'paid', 'processing', 'shipped',
 * 'delivered'. Elle ne fait rien (et retourne 0) pour les commandes jamais
 * validées ('pending_payment') car aucun stock n'y a été réservé.
 *
 * @return int Nombre de lignes d'articles dont le stock a été réajusté.
 */
function restore_order_stock(int $orderId): int
{
    $pdo = db();

    $stmtOrder = $pdo->prepare('SELECT status FROM orders WHERE id = :id');
    $stmtOrder->execute(['id' => $orderId]);
    $order = $stmtOrder->fetch();

    if (!$order || !in_array($order['status'], ['pending_confirmation', 'paid', 'processing', 'shipped', 'delivered'], true)) {
        return 0;
    }

    $stmtItems = $pdo->prepare('SELECT product_id, size, quantity FROM order_items WHERE order_id = :id');
    $stmtItems->execute(['id' => $orderId]);
    $items = $stmtItems->fetchAll();

    $restored = 0;
    $stmt = $pdo->prepare('UPDATE product_sizes SET stock = stock + :qty WHERE product_id = :pid AND size = :size');
    foreach ($items as $item) {
        if ($item['product_id'] === null) {
            continue;
        }
        $stmt->execute([
            'qty' => (int) $item['quantity'],
            'pid' => (int) $item['product_id'],
            'size' => $item['size'],
        ]);
        $restored++;
    }

    return $restored;
}

function cancel_pending_order(int $orderId): bool
{
    // Même convention que expire_stale_orders() : seul le statut de COMMANDE
    // passe à 'cancelled'. On ne touche pas à payment_status (colonne ENUM
    // ('pending','paid','failed','refunded') sans valeur 'cancelled') ; il
    // reste 'pending' ou 'failed'. La commande reste ressuscitable par
    // mark_order_paid() si un paiement aboutit finalement.
    //
    // restore_order_stock() est appelé par sécurité : dans le flux normal
    // cette fonction ne cible que des commandes non payées (stock jamais
    // décrémenté), donc elle ne fera rien.
    restore_order_stock($orderId);

    $stmt = db()->prepare("UPDATE orders SET status = 'cancelled'
        WHERE id = :id AND status = 'pending_payment'
          AND payment_status IN ('pending', 'failed')");
    $stmt->execute(['id' => $orderId]);
    return $stmt->rowCount() > 0;
}

/**
 * Condition SQL (à chaîner après un WHERE) définissant les commandes visibles
 * par le CLIENT dans son historique (espace client, « Mes commandes »).
 *
 * On y masque les checkouts abandonnés : jamais payés ET annulés. Ces lignes
 * sont volontairement CONSERVÉES en base (voir cancel_pending_order()) pour
 * qu'un paiement Mobile Money validé après coup puisse ressusciter la commande
 * — elle réapparaît alors automatiquement ici (mark_order_paid -> 'paid').
 * L'admin, lui, voit TOUJOURS toutes les commandes (audit + filtres statut).
 */
function sql_client_visible_orders(): string
{
    return "NOT (status = 'cancelled' AND payment_status IN ('pending', 'failed'))";
}

/**
 * Formate l'affichage de la couleur du motif choisie pour une ligne de commande.
 *
 * - Unie : '#EE156C'
 * - Dégradé : '#FF9A1F → #FF3D6E (45°)'
 *
 * @param array $item Ligne de order_items (doit contenir color_mode, color_value, color_angle).
 * @return string Libellé à afficher, ou '' si aucune couleur n'est enregistrée.
 */
function zm_format_couleur_motif(array $item, bool $useDashes = false): string
{
    $mode = $item['color_mode'] ?? null;
    $value = $item['color_value'] ?? null;
    $angle = $item['color_angle'] ?? null;

    if ($mode === null || $value === null) {
        return '';
    }

    if ($mode === 'solid') {
        return e((string) $value);
    }

    if ($mode === 'gradient') {
        $colors = json_decode((string) $value, true);
        if (!is_array($colors) || empty($colors)) {
            return '';
        }
        $separator = $useDashes ? ' - ' : ' → ';
        $couleurs = implode($separator, array_map('e', array_filter($colors, fn($c) => is_string($c) && $c !== '')));
        if ($angle !== null) {
            $couleurs .= ' (' . (int) $angle . '°)';
        }
        return $couleurs;
    }

    return '';
}

/**
 * Formate la couleur du motif pour le récapitulatif de commande.
 *
 * - Unie : le code hexadécimal.
 * - Dégradé : les couleurs séparées par des tirets, l'angle, et la spécification
 *   du dégradé SVG (linearGradient, gradientUnits="userSpaceOnUse") dont le
 *   design a besoin pour reproduire le motif. Ces infos n'apparaissent pas
 *   dans le panier (trop chargées), seulement dans le récapitulatif de la commande.
 *
 * @param array $item Ligne de order_items (doit contenir color_mode, color_value, color_angle).
 * @return string Libellé à afficher, ou '' si aucune couleur n'est enregistrée.
 */
function zm_format_couleur_motif_recap(array $item): string
{
    $mode = $item['color_mode'] ?? null;
    $value = $item['color_value'] ?? null;
    $angle = $item['color_angle'] ?? null;

    if ($mode === null || $value === null) {
        return '';
    }

    if ($mode === 'solid') {
        return e((string) $value);
    }

    if ($mode === 'gradient') {
        $colors = json_decode((string) $value, true);
        if (!is_array($colors) || empty($colors)) {
            return '';
        }
        $couleurs = implode(' - ', array_map('e', array_filter($colors, fn($c) => is_string($c) && $c !== '')));
        if ($angle !== null) {
            $couleurs .= ' (' . (int) $angle . '°)';
        }
        // Spécification design du dégradé (reprise dans le fichier de production du motif).
        $couleurs .= t('commande.recap.degrade_spec');
        return $couleurs;
    }

    return '';
}

// ---------------------------------------------------------------------
// Article « I FEEL THE ZEROH » : détection et fichiers de production
// ---------------------------------------------------------------------

/**
 * ID du produit « I FEEL THE ZEROH » (slug 'i-feel-the-zeroh'), en cache.
 * Retourne null si le produit n'existe pas / est inactif.
 */
function zm_ifeelthezeroh_product_id(): ?int
{
    static $id = null;
    if ($id !== null) {
        return $id > 0 ? $id : null;
    }
    $product = get_product_by_slug('i-feel-the-zeroh');
    $id = $product ? (int) $product['id'] : 0;
    return $id > 0 ? $id : null;
}

/**
 * Détermine si une ligne de commande est un article « I FEEL THE ZEROH ».
 * S'appuie d'abord sur le product_id, puis sur le nom du produit stocké
 * (si le produit a été supprimé, product_id est NULL mais le nom persiste).
 */
function zm_is_ifeelthezeroh_item(array $item): bool
{
    $pid = (int) ($item['product_id'] ?? 0);
    if ($pid > 0) {
        $product = get_product_by_id($pid);
        if ($product && strtolower((string) ($product['slug'] ?? '')) === 'i-feel-the-zeroh') {
            return true;
        }
    }
    $raw  = (string) ($item['product_name'] ?? '');
    $name = strtolower(preg_replace('/\s+/', ' ', trim($raw)));
    return str_contains($name, 'i feel the zeroh');
}

/**
 * Une commande est « validée et payée » (fichiers de production disponibles)
 * quand son statut est payée ou plus avancé. On se base sur `status` car, avec
 * le règlement via Instagram, l'admin change le statut à la main et
 * payment_status peut rester 'pending'.
 */
function zm_order_is_paid_and_validated(array $order): bool
{
    $status = $order['status'] ?? '';
    if (in_array($status, ['paid', 'processing', 'shipped', 'delivered'], true)) {
        return true;
    }
    return ($order['payment_status'] ?? '') === 'paid'
        && !in_array($status, ['pending_payment', 'pending_confirmation', 'cancelled'], true);
}

/** Télécharge une URL distante (file_get_contents, sinon cURL). */
function zm_fetch_remote(string $url): string
{
    $c = @file_get_contents($url);
    if ($c !== false && $c !== '') {
        return $c;
    }
    if (!function_exists('curl_init')) {
        return '';
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    $r = curl_exec($ch);
    curl_close($ch);
    return is_string($r) ? $r : '';
}

/** Liste de couleurs hex valides (#rgb, #rrggbb, #rrggbbaa) d'une ligne de commande. */
function zm_item_couleurs(array $item): array
{
    $mode  = $item['color_mode'] ?? null;
    $value = $item['color_value'] ?? null;
    if ($mode === null || $value === null) {
        return [];
    }
    $liste = $mode === 'gradient'
        ? (json_decode((string) $value, true) ?: [])
        : [(string) $value];
    $ok = [];
    foreach ((array) $liste as $c) {
        if (is_string($c) && preg_match('/^#[0-9a-f]{3,8}$/i', trim($c))) {
            $ok[] = trim($c);
        }
    }
    return $ok;
}

/**
 * Met à jour $bb = [minX, minY, maxX, maxY] avec les points d'un attribut d
 * (commandes ABSOLUES M L H V Q C Z uniquement). Retourne false si le tracé
 * contient autre chose (minuscules, arcs...) : l'appelant utilise alors un repli.
 */
function zm_svg_path_bbox(string $d, array &$bb): bool
{
    if (preg_match('/[^MLHVQCZ\d\s,.\-+eE]/', $d)) {
        return false;
    }
    preg_match_all('/[MLHVQCZ]|[-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?/', $d, $tk);

    $cx = 0.0;
    $cy = 0.0;
    $cmd = null;
    $nums = [];

    $add = function (float $x, float $y) use (&$bb): void {
        $bb[0] = min($bb[0], $x);
        $bb[1] = min($bb[1], $y);
        $bb[2] = max($bb[2], $x);
        $bb[3] = max($bb[3], $y);
    };
    $flush = function () use (&$cmd, &$nums, &$cx, &$cy, $add): void {
        $n = count($nums);
        if ($cmd === 'M' || $cmd === 'L') {
            for ($i = 0; $i + 1 < $n; $i += 2) {
                $cx = $nums[$i];
                $cy = $nums[$i + 1];
                $add($cx, $cy);
            }
        } elseif ($cmd === 'Q') {
            for ($i = 0; $i + 3 < $n; $i += 4) {
                $add($nums[$i], $nums[$i + 1]);
                $cx = $nums[$i + 2];
                $cy = $nums[$i + 3];
                $add($cx, $cy);
            }
        } elseif ($cmd === 'C') {
            for ($i = 0; $i + 5 < $n; $i += 6) {
                $add($nums[$i], $nums[$i + 1]);
                $add($nums[$i + 2], $nums[$i + 3]);
                $cx = $nums[$i + 4];
                $cy = $nums[$i + 5];
                $add($cx, $cy);
            }
        } elseif ($cmd === 'H') {
            foreach ($nums as $v) {
                $cx = $v;
                $add($cx, $cy);
            }
        } elseif ($cmd === 'V') {
            foreach ($nums as $v) {
                $cy = $v;
                $add($cx, $cy);
            }
        }
        $nums = [];
    };

    foreach ($tk[0] as $t) {
        if (ctype_alpha($t) && !is_numeric($t)) {
            $flush();
            $cmd = strtoupper($t);
        } else {
            $nums[] = (float) $t;
        }
    }
    $flush();
    return true;
}

// =====================================================================
// CORRECTIF — dégradé SVG des fichiers de production (I FEEL THE ZEROH)
//
// À FAIRE dans includes/functions.php :
//
//  1. Remplacer la fonction zm_svg_logo_bbox() existante par les 3
//     fonctions ci-dessous (zm_svg_fills_conserves, zm_svg_logo_group_content,
//     zm_svg_logo_bbox).
//
//  2. Dans zm_svg_apply_color(), remplacer la ligne :
//        $conserver = ['none', 'transparent', 'currentcolor', '#fff', '#ffffff', 'white', '#000', '#000000', 'black'];
//     par :
//        $conserver = zm_svg_fills_conserves();
//
// Le reste (zm_svg_path_bbox, calcul de l'angle, etc.) ne change pas.
// =====================================================================

/** Valeurs de fill qui ne sont JAMAIS recolorées (fond, silhouette, vide). */
function zm_svg_fills_conserves(): array
{
    return ['none', 'transparent', 'currentcolor', '#fff', '#ffffff', 'white', '#000', '#000000', 'black'];
}

/**
 * Contenu du groupe <g id="logo">…</g> (gère les <g> imbriqués), ou null s'il
 * n'y en a pas.
 */
function zm_svg_logo_group_content(string $svg): ?string
{
    if (!preg_match('/<g\b[^>]*\bid\s*=\s*["\']logo["\'][^>]*>/i', $svg, $m, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    if (substr($m[0][0], -2) === '/>') {
        return null; // groupe vide auto-fermant
    }
    $start = $m[0][1] + strlen($m[0][0]);
    $reste = substr($svg, $start);

    if (!preg_match_all('#<g\b[^>]*?(/?)>|</g\s*>#i', $reste, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        return $reste;
    }
    $depth = 1;
    foreach ($tags as $t) {
        if (stripos($t[0][0], '</g') === 0) {
            $depth--;
            if ($depth === 0) {
                return substr($reste, 0, $t[0][1]);
            }
        } elseif (($t[1][0] ?? '') !== '/') {
            $depth++; // <g> ouvrant (les <g/> auto-fermants ne comptent pas)
        }
    }
    return $reste;
}

/**
 * Zone occupée par le MOTIF (équivalent de getBBox() sur #logo côté site) :
 * [x, y, largeur, hauteur], ou null si elle ne peut pas être calculée.
 *
 * Seuls les tracés du groupe #logo comptent. Les tracés marqués
 * data-zm-nofill ou dont le fill est conservé (noir, blanc, none : fond,
 * silhouette du t-shirt des mockups…) sont ignorés. Sans cela, sur les
 * mockups, la silhouette du t-shirt (125→955 px) était mesurée à la place du
 * petit motif (≈ 220 px) : le dégradé était donc ~5× trop long et le motif
 * n'en montrait qu'une tranche, d'où une couleur quasi unie.
 */
function zm_svg_logo_bbox(string $svg): ?array
{
    $clean = preg_replace('#<(defs|clipPath|mask|metadata)\b.*?</\1>#is', '', $svg);
    $zone  = zm_svg_logo_group_content((string) $clean) ?? (string) $clean;

    if (!preg_match_all('/<path\b[^>]*>/i', $zone, $tags)) {
        return null;
    }

    $conserver = zm_svg_fills_conserves();
    $bb = [INF, INF, -INF, -INF];
    $trouve = false;

    foreach ($tags[0] as $tag) {
        if (stripos($tag, 'data-zm-nofill') !== false) {
            continue;
        }
        if (preg_match('/\sfill\s*=\s*(["\'])(.*?)\1/i', $tag, $fm)
            && in_array(strtolower(trim($fm[2])), $conserver, true)) {
            continue;
        }
        if (!preg_match('/\sd\s*=\s*"([^"]*)"/i', $tag, $dm)) {
            continue;
        }
        if (!zm_svg_path_bbox($dm[1], $bb)) {
            return null; // commande non gérée (minuscules, arcs…) : repli viewBox
        }
        $trouve = true;
    }

    if (!$trouve || !is_finite($bb[0]) || $bb[2] <= $bb[0] || $bb[3] <= $bb[1]) {
        return null;
    }
    return [$bb[0], $bb[1], $bb[2] - $bb[0], $bb[3] - $bb[1]];
}


/** Même valeur que GRAD_SPAN dans assets/js/main.js (refreshGradient). */
const ZM_GRAD_SPAN = 0.85;

/**
 * Position du groupe <g id="logo"> dans le SVG (gère les <g> imbriqués) :
 * ['start' => début du contenu, 'len' => longueur du contenu], ou null.
 */
function zm_svg_logo_group_span(string $svg): ?array
{
    if (!preg_match('/<g\b[^>]*\bid\s*=\s*["\']logo["\'][^>]*>/i', $svg, $m, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    if (substr($m[0][0], -2) === '/>') {
        return null;
    }
    $start = $m[0][1] + strlen($m[0][0]);
    $reste = substr($svg, $start);
    $end   = strlen($reste);
    $depth = 1;

    if (preg_match_all('#<g\b[^>]*?(/?)>|</g\s*>#i', $reste, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($tags as $t) {
            if (stripos($t[0][0], '</g') === 0) {
                if (--$depth === 0) {
                    $end = $t[0][1];
                    break;
                }
            } elseif (($t[1][0] ?? '') !== '/') {
                $depth++;
            }
        }
    }
    return ['start' => $start, 'len' => $end];
}

/**
 * Applique la couleur (unie ou dégradé) d'une ligne de commande dans un SVG,
 * EXACTEMENT comme le fait l'aperçu du site :
 *   - seul le groupe #logo est recoloré (le reste du fichier est intact) ;
 *   - le fill est posé en style en ligne sur chaque forme (il l'emporte sur
 *     les classes d'un éventuel <style>) ;
 *   - dégradé : userSpaceOnUse, centré sur la zone du motif, longueur =
 *     projection de la zone sur la direction × ZM_GRAD_SPAN (0,85 comme main.js).
 * Les formes marquées data-zm-nofill ne sont jamais recolorées.
 */
function zm_svg_apply_color(string $svg, array $item): string
{
    $couleurs = zm_item_couleurs($item);
    if ($svg === '' || !$couleurs) {
        return $svg;
    }
    $gradient = ($item['color_mode'] ?? '') === 'gradient';
    $remplacement = $gradient ? 'url(#zm-grad)' : $couleurs[0];

    // --- 1. Recolorer uniquement l'intérieur de #logo ---
    $span = zm_svg_logo_group_span($svg);
    if ($span !== null) {
        $contenu = substr($svg, $span['start'], $span['len']);
        $contenu = preg_replace_callback(
            '/<(path|circle|ellipse|polygon|polyline|line|rect|text|tspan)\b[^>]*>/i',
            function (array $m) use ($remplacement): string {
                $tag = $m[0];
                if (stripos($tag, 'data-zm-nofill') !== false) {
                    return $tag;
                }
                // Retire l'attribut fill="..." existant
                $tag = preg_replace('/\sfill\s*=\s*(["\']).*?\1/i', '', $tag);
                // Pose fill dans style="" (priorité sur les règles <style>)
                if (preg_match('/\sstyle\s*=\s*(["\'])(.*?)\1/i', $tag, $sm)) {
                    $css = preg_replace('/(?<![\w-])fill\s*:\s*[^;]+;?/i', '', $sm[2]);
                    $css = rtrim(trim($css), ';');
                    $css = ($css !== '' ? $css . ';' : '') . 'fill:' . $remplacement;
                    return str_replace($sm[0], ' style=' . $sm[1] . $css . $sm[1], $tag);
                }
                return preg_replace('/^<([a-z]+)/i', '<$1 style="fill:' . $remplacement . '"', $tag, 1);
            },
            $contenu
        );
        $svg = substr($svg, 0, $span['start']) . $contenu . substr($svg, $span['start'] + $span['len']);

        // Le groupe lui-même porte aussi le fill (comme logo.setAttribute('fill', …) côté site)
        $svg = preg_replace_callback(
            '/<g\b[^>]*\bid\s*=\s*["\']logo["\'][^>]*>/i',
            function (array $m) use ($remplacement): string {
                if (stripos($m[0], 'data-zm-nofill') !== false) {
                    return $m[0];
                }
                $tag = preg_replace('/\sfill\s*=\s*(["\']).*?\1/i', '', $m[0]);
                return preg_replace('/^<g\b/i', '<g fill="' . $remplacement . '"', $tag, 1);
            },
            $svg,
            1
        );
    } else {
        // Pas de groupe #logo : comportement de repli (tous les fill, sauf fond/blanc/noir).
        $conserver = zm_svg_fills_conserves();
        $filtre = fn(string $v): string => in_array(strtolower(trim($v)), $conserver, true) ? $v : $remplacement;
        $svg = preg_replace_callback('/(\sfill\s*=\s*)(["\'])(.*?)\2/i',
            fn($m) => $m[1] . $m[2] . $filtre($m[3]) . $m[2], $svg);
        $svg = preg_replace_callback('/((?<![\w-])fill\s*:\s*)([^;"\'}]+)/i',
            fn($m) => $m[1] . $filtre($m[2]), $svg);
    }

    // --- 2. Définition du dégradé ---
    if ($gradient) {
        $box = zm_svg_logo_bbox($svg);
        if ($box === null) {
            if (preg_match('/<svg\b[^>]*\sviewBox\s*=\s*["\']\s*([-\d.eE]+)[\s,]+([-\d.eE]+)[\s,]+([-\d.eE]+)[\s,]+([-\d.eE]+)/i', $svg, $m)) {
                $box = [(float) $m[1], (float) $m[2], (float) $m[3], (float) $m[4]];
            } elseif (preg_match('/<svg\b[^>]*\swidth\s*=\s*["\']\s*([\d.]+)/i', $svg, $mw)
                   && preg_match('/<svg\b[^>]*\sheight\s*=\s*["\']\s*([\d.]+)/i', $svg, $mh)) {
                $box = [0.0, 0.0, (float) $mw[1], (float) $mh[1]];
            } else {
                $box = [0.0, 0.0, 1000.0, 1000.0];
            }
        }
        [$bx, $by, $bw, $bh] = $box;

        $angle = $item['color_angle'] ?? null;
        $rad = deg2rad(is_numeric($angle) ? (float) (int) $angle : 0.0);
        $dx  = cos($rad);
        $dy  = sin($rad);
        // Même formule que main.js : projection × GRAD_SPAN
        $len = (abs($bw * $dx) + abs($bh * $dy)) * ZM_GRAD_SPAN;
        $cx  = $bx + $bw / 2;
        $cy  = $by + $bh / 2;
        $x1  = round($cx - $dx * $len / 2, 2);
        $y1  = round($cy - $dy * $len / 2, 2);
        $x2  = round($cx + $dx * $len / 2, 2);
        $y2  = round($cy + $dy * $len / 2, 2);

        if (count($couleurs) === 1) {
            $couleurs[] = $couleurs[0];
        }
        $n = count($couleurs);
        $stops = '';
        foreach ($couleurs as $i => $c) {
            $stops .= '<stop offset="' . round($i / ($n - 1) * 100, 2) . '%" stop-color="' . $c . '"/>';
        }
        $defs = '<defs><linearGradient id="zm-grad" gradientUnits="userSpaceOnUse" '
            . 'x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '">'
            . $stops . '</linearGradient></defs>';
        $svg = preg_replace_callback('/<svg\b[^>]*>/i', fn($m) => $m[0] . $defs, $svg, 1);
    }
    return $svg;
}

/**
 * Libellé détaillé de la couleur du motif pour le fichier de production
 * (texte brut : pas d'échappement HTML).
 *
 * - Unie    : « Couleur unie : #EE156C »
 * - Dégradé : « Dégradé : #FF9A1F → #FF3D6E → #FF6B6B (45°) »
 */
function zm_format_couleur_pour_production(array $item): string
{
    $couleurs = zm_item_couleurs($item);
    if (!$couleurs) {
        return 'Aucune couleur enregistrée';
    }
    if (($item['color_mode'] ?? '') === 'solid') {
        return 'Couleur unie : ' . $couleurs[0];
    }
    $angle = ($item['color_angle'] ?? null) !== null ? ' (' . (int) $item['color_angle'] . '°)' : '';
    return 'Dégradé : ' . implode(' → ', $couleurs) . $angle;
}

/**
 * Détecte si un produit nécessite la personnalisation par noms
 * (article "I FEEL THE ZEROH" : le client doit saisir un nom par exemplaire commandé).
 *
 * @param array $product Ligne de la table `products`.
 * @return true si le produit est personnalisable par noms.
 */
function zm_produit_requiert_noms(array $product): bool
{
    return strtolower(trim((string) ($product['slug'] ?? ''))) === 'i-feel-the-zeroh';
}

/**
 * Formate les noms de personnalisation d'une ligne de commande pour l'affichage.
 *
 * @param array $item Ligne de `order_items` (doit contenir `personnalisation_noms`).
 * @return string Noms séparés par des virgules, ou '' si aucun.
 */
function zm_format_personnalisation_noms(array $item): string
{
    $noms = $item['personnalisation_noms'] ?? null;
    if ($noms === null || $noms === '') {
        return '';
    }
    if (is_string($noms)) {
        $decoded = json_decode($noms, true);
        $noms = is_array($decoded) ? $decoded : preg_split('/[\r\n]+/', trim($noms), -1, PREG_SPLIT_NO_EMPTY);
    }
    $noms = array_filter(array_map('trim', (array) $noms), fn($n) => $n !== '');
    if (empty($noms)) {
        return '';
    }
    return e(implode(', ', $noms));
}

/**
 * Retourne les noms de personnalisation d'une ligne sous forme de tableau indexé.
 *
 * @param array $item Ligne de `order_items` / panier.
 * @return array<string> Tableau de noms (vide si aucun).
 */
function zm_get_personnalisation_noms(array $item): array
{
    $noms = $item['personnalisation_noms'] ?? null;
    if ($noms === null || $noms === '') {
        return [];
    }
    if (is_string($noms)) {
        $decoded = json_decode($noms, true);
        $noms = is_array($decoded) ? $decoded : preg_split('/[\r\n]+/', trim($noms), -1, PREG_SPLIT_NO_EMPTY);
    }
    return array_values(array_filter(array_map('trim', (array) $noms), fn($n) => $n !== ''));
}

function cart_discount(): float
{
    if (empty($_SESSION['coupon'])) {
        return 0.0;
    }
    $coupon = $_SESSION['coupon'];
    $lines = cart_lines();

    // Sous-total éligible : tout le panier si le coupon n'est lié à aucune
    // catégorie, sinon uniquement les articles appartenant à cette catégorie.
    // Un produit rattaché à plusieurs catégories est éligible dès qu'il
    // appartient à la catégorie visée par le coupon.
    $subtotalEligible = 0.0;
    foreach ($lines as $line) {
        if (empty($coupon['category_id'])) {
            $subtotalEligible += $line['subtotal'];
        } elseif (produit_dans_categorie((int) $line['product_id'], (int) $coupon['category_id'])) {
            $subtotalEligible += $line['subtotal'];
        }
    }

    if ($coupon['type'] === 'percent') {
        $discount = $subtotalEligible * ((float) $coupon['value'] / 100);
    } else {
        $discount = (float) $coupon['value'];
    }
    return min($discount, $subtotalEligible);
}

// ---------------------------------------------------------------------
// Stock bas
// ---------------------------------------------------------------------

function get_low_stock_items(): array
{
    $threshold = (int) get_setting('low_stock_threshold', '3');
    $stmt = db()->prepare('SELECT ps.*, p.name AS product_name FROM product_sizes ps
        JOIN products p ON p.id = ps.product_id
        WHERE p.active = 1 AND ps.stock <= :threshold
        ORDER BY ps.stock ASC');
    $stmt->execute(['threshold' => $threshold]);
    return $stmt->fetchAll();
}

function count_low_stock_items(): int
{
    return count(get_low_stock_items());
}

// ---------------------------------------------------------------------
// KPI / Analytics
// ---------------------------------------------------------------------

function kpi_revenue_by_day(int $days = 30): array
{
    $stmt = db()->prepare("SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS revenue
        FROM orders
        WHERE payment_status = 'paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        GROUP BY DATE(created_at)
        ORDER BY d ASC");
    $stmt->execute(['days' => $days]);
    $rows = $stmt->fetchAll();
    $map = [];
    foreach ($rows as $row) {
        $map[$row['d']] = (float) $row['revenue'];
    }

    $labels = [];
    $values = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('d/m', strtotime($date));
        $values[] = $map[$date] ?? 0.0;
    }

    return ['labels' => $labels, 'values' => $values];
}

function kpi_orders_by_status(): array
{
    $stmt = db()->query("SELECT status, COUNT(*) AS c FROM orders GROUP BY status");
    $rows = $stmt->fetchAll();
    $result = [];
    foreach ($rows as $row) {
        $result[$row['status']] = (int) $row['c'];
    }
    return $result;
}

function kpi_top_products(int $limit = 5): array
{
    $stmt = db()->prepare("SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS revenue
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE o.payment_status = 'paid'
        GROUP BY oi.product_name
        ORDER BY qty DESC
        LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function kpi_totals(): array
{
    $pdo = db();
    $revenue = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
    $ordersCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='paid'")->fetchColumn();
    $customersCount = (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $avgBasket = $ordersCount > 0 ? $revenue / $ordersCount : 0.0;

    $cogs = (float) $pdo->query("SELECT COALESCE(SUM(oi.quantity * p.cost_price),0)
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE o.payment_status = 'paid'")->fetchColumn();

    $expensesTotal = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
    $purchaseCosts = (float) $pdo->query("SELECT COALESCE(SUM(cost),0) FROM purchase_orders WHERE status != 'cancelled'")->fetchColumn();

    $netProfit = $revenue - $cogs - $expensesTotal - $purchaseCosts;

    return [
        'revenue' => $revenue,
        'orders_count' => $ordersCount,
        'customers_count' => $customersCount,
        'avg_basket' => $avgBasket,
        'cogs' => $cogs,
        'expenses_total' => $expensesTotal,
        'purchase_costs' => $purchaseCosts,
        'net_profit' => $netProfit,
    ];
}

// ---------------------------------------------------------------------
// Export CSV
// ---------------------------------------------------------------------

function export_csv(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // BOM pour Excel
    fputcsv($out, $headers, ';');
    foreach ($rows as $row) {
        fputcsv($out, $row, ';');
    }
    fclose($out);
    exit;
}

// ---------------------------------------------------------------------
// Messages de contact (page Contact publique + back-office admin)
// ---------------------------------------------------------------------

/**
 * Vrai si toutes les tailles d'un produit sont épuisées (stock 0 partout).
 * Une liste vide n'est pas considérée comme épuisée : on affiche le bouton
 * normal, comme avant.
 */
function zm_produit_epuise(array $sizes): bool
{
    if (empty($sizes)) {
        return false;
    }
    foreach ($sizes as $s) {
        if ((int) ($s['stock'] ?? 0) > 0) {
            return false;
        }
    }
    return true;
}

/**
 * Détecte un message de démarchage (référencement, liens externes, etc.).
 * Complète le honeypot et le délai mini : un robot qui remplit tout passe
 * ces deux barrières, mais laisse presque toujours un lien ou un slogan.
 * Fonction volontairement simple : une liste de mots-clés et les liens.
 */
function zm_message_est_spam(string $name, string $email, string $message): bool
{
    $texte = mb_strtolower($name . ' ' . $email . ' ' . $message);
    $corps = mb_strtolower($message);

    // 1. Lien externe dans le message : un vrai client n'en met presque jamais.
    //    On ne teste pas le nom ni l'email (l'adresse du client contient un domaine).
    //    Les liens de partage utiles (réseaux sociaux, fichiers) restent autorisés.
    $corps = preg_replace('~(?:https?://)?(?:www\.)?(?:instagram\.com|facebook\.com|fb\.com|tiktok\.com|youtube\.com|youtu\.be|pinterest\.[a-z.]+|drive\.google\.com|photos\.google\.com|wetransfer\.com|dropbox\.com|imgur\.com|ibb\.co)\S*~i', ' ', $corps);
    if (preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(?:com|net|org|pro|io|xyz|info|biz|ru|cn|top|site|online|link|click|store|app)\b)~i', $corps)) {
        return true;
    }

    // 1 bis. Adresse d'envoi typique du démarchage.
    if (preg_match('~@(?:[a-z0-9-]*(?:search|seo|index|rank|traffic|marketing)[a-z0-9-]*\.)~i', $email)) {
        return true;
    }

    // 2. Mots-clés de démarchage (référencement, trafic, arnaques classiques).
    $mots = [
        'search index', 'index google', 'google search', 'liveindex', 'backlink',
        'link building', 'guest post', 'seo service', 'seo expert', 'rank higher',
        'increase traffic', 'more traffic', 'digital marketing', 'web design service',
        'crypto', 'bitcoin', 'casino', 'viagra', 'payday loan', 'followers',
        'nous proposons nos services', 'nos services de referencement',
    ];
    foreach ($mots as $mot) {
        if (str_contains($texte, $mot)) {
            return true;
        }
    }

    return false;
}

/** Libellé lisible du sujet d'un message de contact. */
function libelle_sujet_contact(string $s): string
{
    return [
        'commande' => 'Question sur une commande',
        'info'     => "Demande d'information",
        'autre'    => 'Autre',
    ][$s] ?? $s;
}

/**
 * Nombre de messages de contact non traités (badge de la sidebar admin).
 * Tolérant : la table n'existe que si database/migration_contact.sql est appliquée.
 */
function count_new_contact_messages(): int
{
    try {
        return (int) db()->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

// ---------------------------------------------------------------------
// Multilingue (FR / EN)
// ---------------------------------------------------------------------

/**
 * Détermine la langue active.
 * Priorité : paramètre URL ?lang=fr|en > $_SESSION['lang'] > défaut 'fr'.
 * La langue est stockée en session pour persister sur les pages suivantes.
 *
 * @return string 'fr' ou 'en'
 */
function zm_langue(): string
{
    $demandee = $_GET['lang'] ?? null;
    if ($demandee === 'fr' || $demandee === 'en') {
        $_SESSION['lang'] = $demandee;
        return $demandee;
    }
    return $_SESSION['lang'] ?? 'fr';
}

/**
 * Vérifie si une langue est valide.
 */
function zm_langue_valide(string $lang): bool
{
    return in_array($lang, ['fr', 'en'], true);
}

/**
 * Retourne l'URL courante avec le paramètre lang modifié (pour le sélecteur).
 * Conserve les autres paramètres de l'URL.
 */
function zm_url_lang(string $lang): string
{
    $params = $_GET ?? [];
    $params['lang'] = $lang;
    $query = http_build_query($params);
    $path = $_SERVER['PHP_SELF'] ?? '/';
    return $path . ($query ? '?' . $query : '');
}

/**
 * Traduit une clé de langue.
 *
 * @param string $cle     Clé de traduction (ex. 'nav.home', 'btn.ajouter_au_panier')
 * @param array  $params  Paramètres pour sprintf() (ex. ['%s' => 'valeur'])
 * @return string Chaîne traduite, ou la clé elle-même si introuvable.
 */
function t(string $cle, array $params = []): string
{
    $lang = zm_langue();
    $fichier = __DIR__ . '/lang/' . $lang . '.php';

    static $traductions = [];
    if (!isset($traductions[$lang])) {
        if (file_exists($fichier)) {
            $traductions[$lang] = include $fichier;
        } else {
            $traductions[$lang] = [];
        }
    }

    $tableau = $traductions[$lang];
    $valeur = $tableau[$cle] ?? $cle;

    if ($params !== []) {
        $valeur = vsprintf($valeur, array_values($params));
    }

    return $valeur;
}

