<?php
// Configuration générale du site ZEROH MOVA — EXEMPLE (à copier vers includes/config.php).
// Ne jamais committer de vraies clés API ici : renseignez vos secrets
// uniquement dans votre copie locale includes/config.php (ou config.local.php / .env).

// --- Base de données ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'zeroh_mova_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- Site ---
define('SITE_NOM', 'ZEROH MOVA');
define('DEVISE', '€');
define('BASE_URL', '');
// URL absolue du site, utilisée dans les emails (lien « Suivre ma commande »
// du reçu). En local, laisse vide : le lien est auto-détecté depuis la requête
// (http://localhost:8000, sous-dossier, etc.). En production, renseigne
// l'URL publique, ex : define('SITE_URL', 'https://zerohmova.com');
define('ORDER_EXPIRY_HOURS', 24);
define('SITE_URL', '');

// --- Stripe ---
// Remplace ces valeurs par tes propres clés Stripe (mode test d'abord : https://dashboard.stripe.com/test/apikeys)
define('STRIPE_SECRET_KEY', 'sk_test_REMPLACE_MOI');
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_REMPLACE_MOI');
define('STRIPE_WEBHOOK_SECRET', 'whsec_REMPLACE_MOI');

// --- FedaPay (paiement Mobile Money) ---
// Clé secrète API : https://dashboard.fedapay.com → Paramètres → API.
// Clé de TEST en sandbox (préfixe « sk_sandbox_ »), « sk_live_ » en production.
define('FEDAPAY_SECRET_KEY', 'sk_sandbox_REMPLACE_MOI');
// Secret du endpoint webhook (préfixe « wh_ », dashboard FedaPay → Paramètres →
// Webhooks) : sert à vérifier la signature « X-FEDAPAY-SIGNATURE » des
// notifications (webhooks/fedapay.php). Vide = signature non vérifiée, la
// transaction est alors revérifiée via l'API. À renseigner en production.
define('FEDAPAY_WEBHOOK_SECRET', '');
// Devise envoyée à FedaPay. ⚠️ En sandbox, les méthodes Mobile Money (MTN, Moov,
// Orange, numéros de test) sont en XOF : une transaction en EUR peut rester
// bloquée sur la page de paiement (« Vérification des détails… » → /404).
// Passer à 'EUR' en production si tu actives le paiement par carte.
define('FEDAPAY_CURRENCY', 'XOF');
// Code pays du numéro de téléphone du client pour FedaPay (format ISO 3166-1
// alpha-2, minuscule). 'bj' = Bénin.
define('FEDAPAY_PHONE_COUNTRY', 'bj');
// Conversion EUR → XOF pour FedaPay : le franc CFA est arrimé à l'euro à taux
// fixe officiel (1 EUR = 655,957 XOF). Les prix du site sont en EUR mais le
// Mobile Money (sandbox comme production) facture en XOF.
define('FEDAPAY_EUR_TO_XOF', 655.957);

// --- Livraison (masquage temporaire des frais — tests de paiement) ---
// false = calcul des frais de livraison MASQUÉ : la livraison est traitée comme
// « offerte » (0 €) partout — ligne Livraison et code postal cachés sur le
// panier, aucun appel EasyShip/Shippo au checkout, total = sous-total −
// réduction. Rien n'est supprimé : remettre true pour réactiver le calcul
// temps réel (bouton « Appliquer les frais », code postal requis).
define('ZM_SHIPPING_ENABLED', false);

// --- Expédition ---
// L'adresse d'expédition (point de départ des colis) est enregistrée en base
// via Admin → Tarifs de livraison (table settings, clés ship_from_*).
// Aucune valeur en dur ici : voir includes/functions.php → ship_from_address().

// --- EasyShip (tarifs de livraison temps réel — multi-transporteurs) ---
// Token de compte : préfixe « sand_ » = sandbox (tarifs illustratifs),
// préfixe « prod_ » = production (vrais tarifs). Ne jamais exposer côté client.
define('EASYSHIP_API_TOKEN', 'REMPLACE_MOI');

// Poids par défaut d'un article (kg) quand le produit n'a pas de poids renseigné.
define('EASYSHIP_DEFAULT_WEIGHT_KG', 0.3);

// Dimensions par défaut du colis (cm) — exigées par l'API pour chaque article.
define('EASYSHIP_PARCEL_DIMS', ['length' => 20, 'width' => 10, 'height' => 3]);

// Devise de facturation demandée à l'API (le compte EasyShip est en EUR).
define('EASYSHIP_OUTPUT_CURRENCY', 'EUR');

// --- Shippo (second agrégateur multi-transporteurs, parallèle à EasyShip) ---
// Préfixe « shippo_test_ » = mode test (tarifs simulés), « shippo_live_ » =
// production. Doc : docs.goshippo.com. Ne jamais exposer côté client.
define('SHIPPO_API_TOKEN', 'REMPLACE_MOI');

// --- E-mail (reçus de commande) ---
define('MAIL_FROM', 'contact@example.com');
define('MAIL_FROM_NAME', 'ZEROH MOVA');
define('MAIL_LOGO_PATH', __DIR__ . '/../assets/images/logo.jpeg');
define('MAIL_BRAND_FONT', __DIR__ . '/../assets/fonts/GravitasOne-Regular.ttf');

// --- SMTP (envoi réel des reçus) ---
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'REMPLACE_MOI');
define('SMTP_PASS', 'REMPLACE_MOI');
define('SMTP_SECURE', 'tls');   // 'tls' = STARTTLS (port 587), 'ssl' = implicite (port 465), '' = aucun
define('SMTP_TIMEOUT', 10);     // secondes

// --- Session ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Erreurs (désactiver display_errors en production) ---
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Europe/Paris');
