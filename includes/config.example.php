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

// --- Livraison ---
// Les intégrations transporteurs (EasyShip, Shippo) ont été retirées : aucun
// frais de livraison n'est appliqué pour l'instant (panier et checkout se
// contentent du sous-total − réduction). Le futur système de livraison
// s'appuiera sur les colonnes déjà en base : products.weight_kg et
// orders.shipping_* (voir database/migration_shipping.sql).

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

// --- Erreurs ---
// En LOCAL : on affiche tout, pour voir immédiatement un warning ou une
// erreur durante le développement.
//
// En PRODUCTION : display_errors DOIT valoir '0'. Avec '1', un simple
// warning afficherait le chemin des fichiers, une requête SQL et surtout le
// contenu de config.php (clé secrète Stripe, mot de passe SMTP) directement
// dans la page vue par n'importe quel visiteur. Les erreurs restent
// enregistrées dans le log du serveur (error_log), ce qui suffit à les
// diagnostiquer sans les exposer.
define('APP_ENV', getenv('APP_ENV') ?: 'local');   // 'local' | 'production'

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');
// Les chemins de fichiers ne doivent pas apparaître dans les réponses.
ini_set('html_errors', '0');

date_default_timezone_set('Europe/Paris');
