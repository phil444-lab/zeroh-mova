<?php
/**
 * Affiche le HTML rendu du récapitulatif et de la confirmation, pour
 * contrôler la mise en page sans navigateur.
 *   php -S 127.0.0.1:8899 -t d:\DEV\zeroh-mova
 *   php database/apercu_commande.php recap|confirmation
 */
$mode = $argv[1] ?? 'recap';
$base = 'http://127.0.0.1:8899';
$jar  = __DIR__ . '/../cookies_apercu_commande.txt';
@unlink($jar);

function http(string $url, ?array $post = null): string
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 20,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = (string) curl_exec($ch);
    $url  = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return $body . "\n\n<!-- URL finale : $url -->\n";
}

function hidden(string $html, string $name): string
{
    $n = preg_quote($name, '/');
    if (preg_match('/name="' . $n . '"[^>]*value="([^"]*)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

// Panier + checkout commun aux deux aperçus.
$boutique = http("$base/boutique.php");
preg_match('/data-add-to-cart data-product-id="(\d+)"/', $boutique, $m);
http("$base/api/cart_add.php", [
    'product_id' => $m[1], 'size' => 'M', 'qty' => 2,
    'csrf_token' => hidden($boutique, 'csrf_token'),
]);
$panier = http("$base/panier.php");
$checkout = http("$base/api/create_checkout.php", [
    'csrf_token'     => hidden($panier, 'csrf_token'),
    'full_name'      => 'Jean Dupont',
    'email'          => 'jean.dupont@exemple.com',
    'phone'          => '0166000001',
    'address'        => 'Rue des Coco, Carré 1234',
    'city'           => 'Cotonou',
    'postal_code'    => '01000',
    'country'        => 'Bénin',
    'payment_method' => 'wero',
]);

if ($mode === 'confirmation') {
    // Numéro de commande repris de l'URL finale du récapitulatif.
    preg_match('/order=([A-Z0-9\-]+)/', $checkout, $mm);
    $orderNumber = $mm[1] ?? '';
    if ($orderNumber === '') {
        fwrite(STDERR, "Récapitulatif introuvable : lancez le serveur avant ce script.\n");
        exit(1);
    }
    // Validation (pose last_confirmed_order en session), puis affichage.
    http("$base/api/confirm_order.php", [
        'csrf_token' => hidden($checkout, 'csrf_token'),
        'order'      => $orderNumber,
    ]);
    echo http("$base/commande-validee.php?order=" . urlencode($orderNumber));
} else {
    echo $checkout;
}

// Nettoyage de la commande d'aperçu.
require_once __DIR__ . '/../includes/db.php';
if (preg_match('/(ZM-[0-9\-]+)/', $checkout, $mm)) {
    $del = db()->prepare('DELETE FROM orders WHERE order_number = :n');
    $del->execute(['n' => $mm[1]]);
}
@unlink($jar);
