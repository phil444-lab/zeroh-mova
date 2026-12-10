<?php
/**
 * ZEROH MOVA — Envoi d'emails transactionnels (reçu de commande).
 *
 * Deux modes d'envoi, selon SMTP_ENABLED (includes/config.php) :
 *  - SMTP_ENABLED = true  : envoi via un vrai serveur SMTP authentifié
 *    (fonctionne en local ET en production) — méthode recommandée.
 *  - SMTP_ENABLED = false : envoi via mail() de PHP, qui utilise le
 *    serveur/relay SMTP de l'hébergement (ne fonctionne qu'en production).
 *
 * L'échec d'un envoi ne doit JAMAIS faire planter le
 * paiement : toutes les fonctions retournent un booléen et n'émettent pas
 * d'exception susceptible de bloquer le webhook.
 */
require_once __DIR__ . '/functions.php';

/**
 * Envoie un email HTML (via SMTP si SMTP_ENABLED, sinon via mail() de PHP).
 * $inlineImages : images embarquées dans le message (logo en CID) —
 * ex : [['cid' => 'zmlogo', 'path' => '...', 'name' => 'logo.jpeg', 'type' => 'image/jpeg']]
 * Retourne true si l'envoi est accepté, false sinon (jamais d'exception).
 * En cas d'échec, la raison est tracée dans le journal d'erreurs PHP standard
 * (error_log — visible dans les logs du serveur web), pas dans un fichier custom.
 */
function zm_send_mail_html(string $to, string $subject, string $htmlBody, array $inlineImages = [], ?string $replyTo = null): bool
{
    try {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log('[ZEROH MOVA][MAIL] destinataire invalide, envoi abandonne : « ' . $to . ' » (sujet : ' . $subject . ')');
            return false;
        }

        // Développement local : MAIL_REDIRECT remplace le vrai destinataire
        // (client ou admin). En production la constante est vide, donc rien
        // ne change. Voir includes/config.local.php.
        if (defined('MAIL_REDIRECT') && MAIL_REDIRECT !== ''
            && filter_var(MAIL_REDIRECT, FILTER_VALIDATE_EMAIL)) {
            $to = trim(MAIL_REDIRECT);
        }
        $from = defined('MAIL_FROM') && MAIL_FROM !== '' ? MAIL_FROM : 'no-reply@zerohmova.com';
        $fromName = defined('MAIL_FROM_NAME') && MAIL_FROM_NAME !== '' ? MAIL_FROM_NAME : 'ZEROH MOVA';

        // Encodage du sujet en UTF-8 (RFC 2047) pour les accents.
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        $baseHeaders = [
            'MIME-Version: 1.0',
            'From: ' . $fromName . ' <' . $from . '>',
            'X-Mailer: ZEROH MOVA',
        ];

        // Reply-To optionnel : permet à l'admin de répondre directement au
        // client quand il reçoit une notification (From reste MAIL_FROM pour
        // passer SPF/DKIM, Reply-To pointe vers l'adresse du client).
        $replyTo = $replyTo !== null ? trim($replyTo) : '';
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $baseHeaders[] = 'Reply-To: <' . $replyTo . '>';
        }

        if (!empty($inlineImages)) {
            // Images embarquées : message multipart/related (logo inclus dans le mail,
            // donc visible même si le site est hors ligne ou les images distantes bloquées).
            [$contentType, $body] = zm_build_mime_message($htmlBody, $inlineImages);
            $mimeHeaders = array_merge($baseHeaders, [$contentType]);
        } else {
            $mimeHeaders = array_merge($baseHeaders, [
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ]);
            $body = $htmlBody;
        }

        // Envoi via Brevo (API REST Sendinblue) — prioritaire si activé.
        if (defined('BREVO_ENABLED') && BREVO_ENABLED
            && defined('BREVO_API_KEY') && BREVO_API_KEY !== '') {
            // Sujet brut (pas l'encodage RFC 2047) : Brevo l'afficherait
            // tel quel s'il reçoit =?UTF-8?B?...?=.
            return zm_brevo_send($to, $subject, $htmlBody, $inlineImages, $replyTo);
        }

        // Envoi via un vrai serveur SMTP (marche en local ET en production).
        if (defined('SMTP_ENABLED') && SMTP_ENABLED) {
            $fullHeaders = implode("\r\n", array_merge($mimeHeaders, [
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
            ]));
            zm_smtp_send($to, $fullHeaders, $body);
            return true;
        }

        // Sinon : fonction native mail() (nécessite un serveur/relay configuré).
        // @ : en local sans serveur mail, PHP émet un warning qu'on ne veut pas propager.
        $ok = @mail($to, $encodedSubject, $body, implode("\r\n", $mimeHeaders));
        if (!$ok) {
            error_log('[ZEROH MOVA][MAIL] echec mail() vers ' . $to . ' — aucun serveur d\'envoi actif (SMTP_ENABLED=false ?)');
        }
        return $ok;
    } catch (Throwable $e) {
        error_log('[ZEROH MOVA][MAIL] echec envoi vers ' . $to . ' : ' . $e->getMessage());
        return false;
    }
}

/**
 * Construit un message MIME multipart/related : partie HTML + images inline
 * référencées par CID (<img src="cid:...">). Retourne [en-tête Content-Type,
 * corps du message]. Le dot-stuffing éventuel est appliqué par zm_smtp_send().
 */
function zm_build_mime_message(string $htmlBody, array $images): array
{
    $boundary = 'zm-' . md5(uniqid('', true));

    $body = '--' . $boundary . "\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n"
        . "\r\n"
        . str_replace(["\r\n", "\n"], "\r\n", $htmlBody)
        . "\r\n";

    foreach ($images as $img) {
        // Contenu fourni en binaire (image générée) ou via un chemin de fichier.
        if (isset($img['binary'])) {
            $data = $img['binary'];
        } else {
            $data = @file_get_contents($img['path']);
        }
        if ($data === false || $data === '') {
            continue;
        }
        $body .= '--' . $boundary . "\r\n"
            . 'Content-Type: ' . $img['type'] . '; name="' . $img['name'] . "\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . 'Content-Disposition: inline; filename="' . $img['name'] . "\"\r\n"
            . 'Content-ID: <' . $img['cid'] . ">\r\n"
            . "\r\n"
            . chunk_split(base64_encode($data));
    }

    $body .= '--' . $boundary . "--\r\n";
    $contentType = 'Content-Type: multipart/related; type="text/html"; boundary="' . $boundary . '"';

    return [$contentType, $body];
}

// -------------------------------------------------------------------------
// Client SMTP minimal (STARTTLS / SSL, AUTH LOGIN) — zm_send_mail_html()
// l'utilise quand SMTP_ENABLED est actif. Lève RuntimeException en cas
// d'échec : l'appelant journalise et retourne false (jamais bloquant).
// -------------------------------------------------------------------------

/**
 * Lit une réponse SMTP multi-lignes et valide son code.
 * Ex : "250-PIPELINING\r\n250 SIZE 35882577\r\n" → une seule réponse 250.
 */
function zm_smtp_expect($socket, array $expectedCodes, string $label): string
{
    $data = '';
    while (($line = fgets($socket, 1024)) !== false) {
        $data .= $line;
        // La dernière ligne d'une réponse se termine par "CODE espace"
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($data, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('SMTP ' . $label . ' — réponse ' . $code . ' : ' . trim($data));
    }
    return $data;
}

/**
 * Envoie un email via le serveur SMTP configuré (SMTP_HOST/PORT/USER/PASS/SECURE).
 */
function zm_smtp_send(string $to, string $fullHeaders, string $htmlBody): void
{
    $host   = SMTP_HOST;
    $port   = (int) SMTP_PORT;
    $secure = strtolower((string) SMTP_SECURE);
    $timeout = (int) (defined('SMTP_TIMEOUT') ? SMTP_TIMEOUT : 10);

    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout);
    if (!$socket) {
        throw new RuntimeException('Connexion SMTP impossible (' . $errno . ') : ' . $errstr);
    }
    stream_set_timeout($socket, $timeout);

    try {
        $helo = 'EHLO ' . (($_SERVER['SERVER_NAME'] ?? '') !== '' ? $_SERVER['SERVER_NAME'] : 'localhost') . "\r\n";

        zm_smtp_expect($socket, [220], 'connexion');
        fwrite($socket, $helo);
        zm_smtp_expect($socket, [250], 'EHLO');

        // STARTTLS (chiffrement explicite, port 587 classique)
        if ($secure === 'tls') {
            fwrite($socket, "STARTTLS\r\n");
            zm_smtp_expect($socket, [220], 'STARTTLS');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Échec de la négociation TLS avec ' . $host);
            }
            fwrite($socket, $helo);
            zm_smtp_expect($socket, [250], 'EHLO (post-TLS)');
        }

        // Authentification AUTH LOGIN (si des identifiants sont fournis)
        if (SMTP_USER !== '') {
            fwrite($socket, "AUTH LOGIN\r\n");
            zm_smtp_expect($socket, [334], 'AUTH LOGIN');
            fwrite($socket, base64_encode(SMTP_USER) . "\r\n");
            zm_smtp_expect($socket, [334], 'AUTH LOGIN (utilisateur)');
            fwrite($socket, base64_encode(SMTP_PASS) . "\r\n");
            zm_smtp_expect($socket, [235], 'AUTH LOGIN (authentification)');
        }

        fwrite($socket, 'MAIL FROM:<' . MAIL_FROM . ">\r\n");
        zm_smtp_expect($socket, [250], 'MAIL FROM');
        fwrite($socket, 'RCPT TO:<' . $to . ">\r\n");
        zm_smtp_expect($socket, [250, 251], 'RCPT TO');
        fwrite($socket, "DATA\r\n");
        zm_smtp_expect($socket, [354], 'DATA');

        // Normalisation CRLF + dot-stuffing (RFC 5321 : un "." en début de
        // ligne doit être doublé pour ne pas être pris comme fin de message).
        $payload = $fullHeaders . "\r\n\r\n"
            . preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], "\r\n", $htmlBody));
        fwrite($socket, $payload . "\r\n.\r\n");
        zm_smtp_expect($socket, [250], 'envoi du message');

        fwrite($socket, "QUIT\r\n");
    } finally {
        if (is_resource($socket)) {
            @fclose($socket);
        }
    }
}

/**
 * Envoie un email via l'API REST Brevo (Sendinblue) — endpoint /v3/smtp/email.
 * Les images inline ($inlineImages, référencées par cid: dans le HTML) sont
 * converties en data URI base64 pour s'afficher dans tous les clients email.
 * Retourne true en cas de succès, false sinon (jamais d'exception bloquante).
 */
function zm_brevo_send(string $to, string $subject, string $htmlBody, array $inlineImages = [], ?string $replyTo = null): bool
{
    try {
        // Convertir les images CID (cid:zmlogo, cid:zmbrand…) pour Brevo.
        // Si une URL publique est fournie, on l'utilise directement (Gmail /
        // Outlook n'affichent pas les data URI base64). Sinon, repli sur
        // l'encapsulation data URI base64 du fichier binaire/chemin.
        foreach ($inlineImages as $img) {
            if (!empty($img['url'])) {
                $htmlBody = str_replace('src="cid:' . $img['cid'] . '"', 'src="' . $img['url'] . '"', $htmlBody);
                continue;
            }
            $data = isset($img['binary'])
                ? $img['binary']
                : (@file_get_contents($img['path'] ?? ''));
            if ($data !== false && $data !== '') {
                $mime  = $img['type'] ?? 'application/octet-stream';
                $uri   = 'data:' . $mime . ';base64,' . base64_encode($data);
                $htmlBody = str_replace('src="cid:' . $img['cid'] . '"', 'src="' . $uri . '"', $htmlBody);
            }
        }

        $payload = [
            'sender' => [
                'email' => defined('MAIL_FROM') && MAIL_FROM !== '' ? MAIL_FROM : 'no-reply@zerohmova.com',
                'name'  => defined('MAIL_FROM_NAME') && MAIL_FROM_NAME !== '' ? MAIL_FROM_NAME : 'ZEROH MOVA',
            ],
            'to'      => [['email' => $to]],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
        ];

        if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $payload['replyTo'] = ['email' => $replyTo];
        }

        $json = json_encode($payload);
        if ($json === false) {
            error_log('[ZEROH MOVA][BREVO] echec encodage JSON vers ' . $to);
            return false;
        }

        $ch = curl_init(BREVO_API_URL);
        if ($ch === false) {
            error_log('[ZEROH MOVA][BREVO] echec initialisation cURL vers ' . $to);
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'api-key: ' . BREVO_API_KEY,
            ],
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => defined('BREVO_TIMEOUT') ? (int) BREVO_TIMEOUT : 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            error_log('[ZEROH MOVA][BREVO] echec HTTP ' . $httpCode . ' vers ' . $to . ' : ' . $curlError . ' — ' . ($response ?? ''));
            return false;
        }

        $decoded = json_decode($response, true);
        if ($decoded === null || !isset($decoded['messageId'])) {
            error_log('[ZEROH MOVA][BREVO] reponse inattendue vers ' . $to . ' : ' . $response);
            return false;
        }

        return true;
    } catch (Throwable $e) {
        error_log('[ZEROH MOVA][BREVO] exception vers ' . $to . ' : ' . $e->getMessage());
        return false;
    }
}

// -------------------------------------------------------------------------
// Reçu de commande (HTML aux couleurs ZEROH MOVA)
// -------------------------------------------------------------------------

/**
 * Formate un montant pour l'affichage (ex : 59,90 €).
 */
function zm_money(float $amount): string
{
    return number_format($amount, 2, ',', ' ') . ' ' . DEVISE;
}

/**
 * Construit une URL ABSOLUE du site pour les liens contenus dans les emails
 * (un client mail ne comprend pas les URL relatives).
 *
 * Priorité à SITE_URL (includes/config.php) si renseignée — indispensable en
 * production. Sinon, détection automatique depuis la requête HTTP en cours :
 * gère l'hôte local (http://localhost:8000), le HTTPS et le fait que l'email
 * peut être déclenché depuis un script de /api/ (webhook Stripe) ou de la
 * racine (confirmation.php).
 */
function zm_site_url(string $path = ''): string
{
    if (defined('SITE_URL') && SITE_URL !== '') {
        return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '/'));
    // L'appel peut venir d'un sous-dossier (api/stripe_webhook.php) : revenir à la racine du site.
    $dir  = (string) preg_replace('~/(api|includes)$~', '', $dir);
    $base = rtrim($dir, '/');

    return $scheme . '://' . $host . $base . '/' . ltrim($path, '/');
}

/**
 * Rend le nom de marque « ZEROH MOVA » en image PNG (rendu serveur avec la
 * vraie police Gravitas One via GD).
 *
 * Pourquoi une image : Gmail, Outlook et la majorité des clients email
 * suppriment les polices web (<link>/<style>@import), donc un texte en
 * 'Gravitas One' retombe sur Georgia. L'image embarquée (CID) garantit la
 * police exacte partout où les images sont affichées.
 *
 * Retourne ['binary' => PNG, 'w' => largeur 1x, 'h' => hauteur 1x] ou null
 * si GD ou la police TTF ne sont pas disponibles (fallback : texte stylé).
 */
function zm_build_brand_image(): ?array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $fontPath = defined('MAIL_BRAND_FONT') && MAIL_BRAND_FONT !== ''
        ? MAIL_BRAND_FONT
        : __DIR__ . '/../assets/fonts/GravitasOne-Regular.ttf';
    if (!is_file($fontPath) || !is_readable($fontPath) || !function_exists('imagettftext')) {
        return $cache = null;
    }

    $scale    = 2;             // rendu 2x (net sur écrans retina), affiché en 1x
    $fontSize = 26 * $scale;   // aligné sur la taille du texte d'origine
    $padX     = 3 * $scale;
    $padY     = 6 * $scale;

    $box1 = @imagettfbbox($fontSize, 0, $fontPath, 'ZEROH ');
    $box2 = @imagettfbbox($fontSize, 0, $fontPath, 'MOVA');
    if ($box1 === false || $box2 === false) {
        return $cache = null;
    }

    $w1   = abs($box1[4] - $box1[0]);
    $asc  = max(-$box1[5], -$box2[5]);   // hauteur au-dessus de la ligne de base
    $desc = max($box1[1], $box2[1]);     // profondeur sous la ligne de base
    $width  = (int) ceil(abs($box2[4] - $box2[0]) + $w1 + $padX * 2);
    $height = (int) ceil($asc + $desc + $padY * 2);

    $img = @imagecreatetruecolor($width, $height);
    if ($img === false) {
        return $cache = null;
    }

    // Fond identique au bandeau de l'email (#111114) : image intégrée sans bord.
    $bg = imagecolorallocate($img, 0x11, 0x11, 0x14);
    imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $bg);

    $white  = imagecolorallocate($img, 0xf5, 0xf5, 0xf5);
    $orange = imagecolorallocate($img, 0xff, 0x6a, 0x00);
    $y = (int) ($padY + $asc);
    @imagettftext($img, $fontSize, 0, $padX, $y, $white, $fontPath, 'ZEROH ');
    @imagettftext($img, $fontSize, 0, (int) ($padX + $w1), $y, $orange, $fontPath, 'MOVA');

    ob_start();
    imagepng($img, null, 6);
    $binary = (string) ob_get_clean();
    imagedestroy($img);

    return $cache = [
        'binary' => $binary,
        'w'      => (int) ceil($width / $scale),
        'h'      => (int) ceil($height / $scale),
    ];
}

/**
 * Construit le corps HTML du reçu de commande (styles inline, requis en email).
 * $logoSrc : source de l'image du logo ('cid:zmlogo' si embarquée, '' = aucun logo).
 * $brandImage : tableau de zm_build_brand_image() (nom en image, vraie police
 * Gravitas One) ou null = nom en texte (repli Georgia si polices web bloquées).
 */
function zm_build_receipt_html(array $order, array $items, string $logoSrc = '', ?array $brandImage = null, ?string $lang = null): string
{
    // Forcer la langue du client pour cet email (restaurée plus bas).
    $langSaved = null;
    if ($lang !== null) {
        $langSaved = $_SESSION['lang'] ?? 'fr';
        $_SESSION['lang'] = $lang;
    }
    $num      = htmlspecialchars($order['order_number'] ?? '', ENT_QUOTES, 'UTF-8');
    $name     = htmlspecialchars($order['full_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $dateFmt  = 'd/m/Y ' . t('email.receipt.date_at') . ' H:i';
    $date     = !empty($order['created_at']) ? date($dateFmt, strtotime($order['created_at'])) : date($dateFmt);
    // Adresse complète : chaque partie optionnelle n'est ajoutée que si renseignée.
    $addressParts = array_filter([
        trim((string) ($order['address'] ?? '')),
        trim((string) ($order['district'] ?? '')),
        trim((string) $order['postal_code'] ?? '') . ' ' . trim((string) ($order['city'] ?? '')),
        trim((string) ($order['country'] ?? '')),
    ], fn(string $p): bool => $p !== '');
    $address = htmlspecialchars(implode(', ', $addressParts), ENT_QUOTES, 'UTF-8');

    $rows = '';
    foreach ($items as $it) {
        $couleur = zm_format_couleur_motif($it);
        $noms = zm_format_personnalisation_noms($it);
        $nomsHtml = $noms !== ''
            ? '<br><span style="color:#ff9142;font-size:12px;"><strong>' . t('email.receipt.names') . ' :</strong> ' . $noms . '</span>'
            : '';
        $rows .= '<tr>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #26262b;color:#f5f5f5;font-size:14px;">'
            . htmlspecialchars($it['product_name'] ?? t('email.receipt.item_fallback'), ENT_QUOTES, 'UTF-8')
            . '<br><span style="color:#9a9aa3;font-size:12px;">' . t('email.receipt.size') . ' '
            . htmlspecialchars((string) $it['size'], ENT_QUOTES, 'UTF-8')
            . ($couleur !== '' ? ' &middot; ' . t('email.receipt.color') . ' ' . $couleur : '')
            . $nomsHtml
            . ' &middot; ' . t('email.receipt.qty') . ' ' . (int) $it['quantity'] . '</span></td>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #26262b;color:#f5f5f5;font-size:14px;text-align:right;white-space:nowrap;">'
            . zm_money((float) $it['subtotal']) . '</td>'
            . '</tr>';
    }

    $shippingLabel = (float) ($order['shipping_fee'] ?? 0) > 0 ? zm_money((float) $order['shipping_fee']) : t('email.receipt.free');

    // Cellule logo (affichée seulement si une source d'image est fournie).
    $logoCell = $logoSrc !== ''
        ? '<td style="vertical-align:middle;padding-right:14px;"><img src="' . $logoSrc . '" width="54" height="54" alt="ZEROH MOVA" style="display:block;width:54px;height:54px;border-radius:50%;border:1px solid #26262b;"></td>'
        : '';
    $brandAlign = $logoSrc !== '' ? 'left' : 'center';

    // Nom de marque : image PNG rendue en Gravitas One (les clients email
    // bloquant les polices web), sinon texte avec repli Georgia.
    $brandCell = $brandImage !== null
        ? '<img src="cid:zmbrand" width="' . (int) $brandImage['w'] . '" height="' . (int) $brandImage['h'] . '" alt="ZEROH MOVA" style="display:block;width:' . (int) $brandImage['w'] . 'px;height:' . (int) $brandImage['h'] . 'px;">'
        : '<div style="font-family:\'Gravitas One\',\'Georgia\',serif;font-size:26px;letter-spacing:2px;color:#f5f5f5;font-weight:normal;line-height:1.15;">ZEROH <span style="color:#ff6a00;">MOVA</span></div>';

    $discountRow = '';
    if ((float) ($order['discount_amount'] ?? 0) > 0) {
        $discountRow = '<tr>'
            . '<td style="padding:6px 8px;color:#9a9aa3;font-size:13px;">' . t('email.receipt.discount')
            . (!empty($order['coupon_code']) ? ' (' . htmlspecialchars($order['coupon_code'], ENT_QUOTES, 'UTF-8') . ')' : '')
            . '</td>'
            . '<td style="padding:6px 8px;color:#7ddb8a;font-size:13px;text-align:right;white-space:nowrap;">&minus; '
            . zm_money((float) $order['discount_amount']) . '</td></tr>';
    }

    $htmlLang = t('email.receipt.html_lang');
    $receiptTitle = t('email.receipt.receipt_title');
    $receiptSubject = sprintf(t('email.receipt.subject'), $num);
    $docTitle = htmlspecialchars(sprintf(t('email.receipt.title_doc'), $num), ENT_QUOTES, 'UTF-8');
    $introHtml = sprintf(
        str_replace('<strong>', '<strong style="color:#ff9142;">', t('email.receipt.intro')),
        $num,
        $date
    );
    $helloHtml = sprintf(t('email.receipt.hello'), $name);
    return '<!DOCTYPE html><html lang="' . htmlspecialchars($htmlLang, ENT_QUOTES, 'UTF-8') . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Gravitas+One&amp;display=swap" rel="stylesheet">'
        . '<style type="text/css">@import url("https://fonts.googleapis.com/css2?family=Gravitas+One&amp;display=swap");</style>'
        . '<title>' . $docTitle . '</title></head>'
        . '<body style="margin:0;padding:0;background:#0e0e10;font-family:Arial,Helvetica,sans-serif;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0e0e10;padding:24px 12px;"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#1a1a1d;border:1px solid #26262b;border-radius:14px;overflow:hidden;">'

        // Header marque
        . '<tr><td style="background:#111114;padding:24px 28px;text-align:center;border-bottom:2px solid #ff6a00;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;border:0;"><tr>'
        . $logoCell
        . '<td style="vertical-align:middle;text-align:' . $brandAlign . ';">'
        . $brandCell
        . '<div style="font-family:Arial,Helvetica,sans-serif;color:#9a9aa3;font-size:12px;letter-spacing:2px;margin-top:6px;">' . $receiptTitle . '</div>'
        . '</td></tr></table>'
        . '</td></tr>'

        // Intro
        . '<tr><td style="padding:26px 28px 8px 28px;">'
        . '<p style="margin:0 0 12px 0;color:#f5f5f5;font-size:16px;">' . $helloHtml . '</p>'
        . '<p style="margin:0;color:#c9c9d1;font-size:14px;line-height:1.6;">' . $introHtml . '</p>'
        . '</td></tr>'

        // Articles
        . '<tr><td style="padding:18px 28px 4px 28px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #26262b;border-radius:10px;">'
        . '<tr><td colspan="2" style="padding:10px 8px;background:#111114;color:#9a9aa3;font-size:11px;letter-spacing:2px;">' . t('email.receipt.articles') . '</td></tr>'
        . $rows
        . '</table>'
        . '</td></tr>'

        // Totaux
        . '<tr><td style="padding:14px 28px 0 28px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">'
        . '<tr><td style="padding:6px 8px;color:#9a9aa3;font-size:13px;">' . t('email.receipt.subtotal') . '</td>'
        . '<td style="padding:6px 8px;color:#c9c9d1;font-size:13px;text-align:right;white-space:nowrap;">' . zm_money((float) ($order['subtotal'] ?? 0)) . '</td></tr>'
        . $discountRow
        . '<tr><td style="padding:6px 8px;color:#9a9aa3;font-size:13px;">' . t('email.receipt.shipping') . '</td>'
        . '<td style="padding:6px 8px;color:#9a9aa3;font-size:13px;text-align:right;white-space:nowrap;">' . $shippingLabel . '</td></tr>'
        . '<tr><td style="padding:12px 8px;border-top:2px solid #ff6a00;color:#f5f5f5;font-size:15px;font-weight:bold;">' . t('email.receipt.total_paid') . '</td>'
        . '<td style="padding:12px 8px;border-top:2px solid #ff6a00;color:#ff6a00;font-size:18px;font-weight:bold;text-align:right;white-space:nowrap;">' . zm_money((float) ($order['total'] ?? 0)) . '</td></tr>'
        . '</table>'
        . '</td></tr>'

        // Livraison
        . '<tr><td style="padding:14px 28px 0 28px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #26262b;border-radius:10px;">'
        . '<tr><td style="padding:10px 8px;background:#111114;color:#9a9aa3;font-size:11px;letter-spacing:2px;">' . t('email.receipt.delivery') . '</td></tr>'
        . '<tr><td style="padding:10px 8px;color:#c9c9d1;font-size:13px;line-height:1.6;">' . $address . '<br>' . t('email.receipt.payment_online') . '</td></tr></table>'
        . '</td></tr>'

        // CTA suivi (l'espace client affiche la timeline de la commande)
        . '<tr><td style="padding:24px 28px 6px 28px;text-align:center;">'
        . '<a href="' . zm_site_url('account/dashboard.php') . '" style="display:inline-block;background:#ff6a00;color:#0e0e10;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 28px;border-radius:999px;letter-spacing:1px;">' . t('email.receipt.track_button') . '</a>'
        . '<p style="margin:14px 0 0 0;color:#9a9aa3;font-size:12px;line-height:1.6;">' . t('email.receipt.keep_email') . '</p>'
        . '</td></tr>'

        // Footer
        . '<tr><td style="padding:18px 28px 24px 28px;text-align:center;border-top:1px solid #26262b;">'
        . '<div style="color:#6f6f78;font-size:11px;letter-spacing:2px;">' . sprintf(t('email.receipt.footer'), date('Y')) . '</div>'
        . '</td></tr>'

        . '</table></td></tr></table></body></html>';
}

/**
 * Envoie le reçu de la commande $orderId (une seule fois).
 *
 * Utilise la colonne orders.receipt_sent_at comme garde d'unicité. Si cette
 * colonne n'existe pas encore (migration non exécutée), l'envoi a lieu quand
 * même afin de ne jamais bloquer un paiement — exécute
 * database/migration_mail.sql pour activer la protection anti-doublon.
 *
 * Ne lève JAMAIS d'exception : retourne true si l'email est parti.
 */
function zm_send_order_receipt(int $orderId): bool
{
    try {
        $pdo = db();

        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();
        if (!$order || ($order['payment_status'] ?? '') !== 'paid') {
            return false;
        }

        $hasColumn = array_key_exists('receipt_sent_at', $order);
        if ($hasColumn && $order['receipt_sent_at'] !== null) {
            return false; // reçu déjà envoyé
        }

        $itemsStmt = $pdo->prepare('SELECT product_name, size, quantity, unit_price, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id');
        $itemsStmt->execute(['id' => $orderId]);
        $items = $itemsStmt->fetchAll();

        // --- Langue du client : forcer la traduction pour cet email ---
        $orderLang = $order['lang'] ?? 'fr';
        $langSaved = $_SESSION['lang'] ?? 'fr';
        $_SESSION['lang'] = $orderLang;

        $to      = $order['email'];
        $subject = sprintf(t('email.receipt.subject'), $order['order_number']);

        // Logo de marque embarqué dans le message (CID) : visible même si le
        // site est hors ligne. Si le fichier est absent/illisible → pas de logo.
        $inlineImages = [];
        $logoSrc = '';
        $logoPath = defined('MAIL_LOGO_PATH') && MAIL_LOGO_PATH !== '' ? MAIL_LOGO_PATH : '';
        if ($logoPath !== '' && is_file($logoPath) && is_readable($logoPath)) {
            $info = @getimagesize($logoPath);
            $mime = is_array($info) ? ($info['mime'] ?? '') : '';
            if (in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
                $inlineImages[] = [
                    'cid'  => 'zmlogo',
                    'path' => $logoPath,
                    'name' => basename($logoPath),
                    'type' => $mime,
                    'url'  => zm_site_url('assets/images/logo.jpeg'),
                ];
                $logoSrc = 'cid:zmlogo';
            }
        }

        // Nom de marque rendu en image : vraie police Gravitas One garantie
        // même dans Gmail/Outlook (qui suppriment les polices web).
        $brandImage = zm_build_brand_image();
        if ($brandImage !== null) {
            // L'image de marque est générée une fois en local et déployée en
            // tant que assets/images/brand-email.png (évite de dépendre de GD
            // sur Vercel / serverless). L'URL publique est privilégiée par
            // zm_brevo_send() ; le binaire reste un repli pour SMTP/CID.
            $inlineImages[] = [
                'cid'    => 'zmbrand',
                'binary' => $brandImage['binary'],
                'name'   => 'zeroh-mova-brand.png',
                'type'   => 'image/png',
                'url'    => zm_site_url('assets/images/brand-email.png'),
            ];
        }

        $html = zm_build_receipt_html($order, $items, $logoSrc, $brandImage, $orderLang);
        $sent = zm_send_mail_html($to, $subject, $html, $inlineImages);

        // Restaurer la langue de la session.
        $_SESSION['lang'] = $langSaved;

        if ($sent && $hasColumn) {
            $pdo->prepare('UPDATE orders SET receipt_sent_at = NOW() WHERE id = :id')->execute(['id' => $orderId]);
        }

        return $sent;
    } catch (Throwable $e) {
        // L'échec d'envoi ne doit jamais casser le paiement / le webhook.
        return false;
    }
}
