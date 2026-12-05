<?php
// Configuration générale du site ZEROH MOVA
// Compatible Vercel (serverless) : les secrets viennent des variables d'environnement.
// Aucune vraie clé n'est écrite en dur ici.

// -----------------------------------------------------------------------------
// Base de données TiDB Cloud (MySQL-compatible, SSL requis)
// -----------------------------------------------------------------------------
define('DB_HOST',     getenv('DB_HOST')     ?: 'gateway01.eu-central-1.prod.aws.tidbcloud.com');
define('DB_PORT',     getenv('DB_PORT')     ?: 4000);
define('DB_NAME',     getenv('DB_NAME')     ?: 'zerohmova');
define('DB_USER',     getenv('DB_USER')     ?: '');
define('DB_PASS',     getenv('DB_PASS')     ?: '');
define('DB_SSL',      getenv('DB_SSL')      ?: true);
define('DB_SSL_CERT', getenv('DB_SSL_CERT') ?: __DIR__ . '/../certs/tidb-ca.pem');

// -----------------------------------------------------------------------------
// Cloudinary — stockage des images (obligatoire sur Vercel, FS read-only)
// -----------------------------------------------------------------------------
define('CLOUDINARY_CLOUD_NAME', getenv('CLOUDINARY_CLOUD_NAME') ?: '');
define('CLOUDINARY_API_KEY',    getenv('CLOUDINARY_API_KEY')    ?: '');
define('CLOUDINARY_API_SECRET', getenv('CLOUDINARY_API_SECRET') ?: '');
define('CLOUDINARY_FOLDER',     getenv('CLOUDINARY_FOLDER')     ?: 'zeroh-mova');

// -----------------------------------------------------------------------------
// Site
// -----------------------------------------------------------------------------
define('SITE_NOM',          getenv('SITE_NOM')          ?: 'ZEROH MOVA');
define('DEVISE',            getenv('DEVISE')            ?: '€');
define('BASE_URL',          getenv('BASE_URL')          ?: '');
define('SITE_URL',          getenv('SITE_URL')          ?: '');
define('ORDER_EXPIRY_HOURS',getenv('ORDER_EXPIRY_HOURS')?: 24);

// -----------------------------------------------------------------------------
// Stripe
// -----------------------------------------------------------------------------
define('STRIPE_SECRET_KEY',      getenv('STRIPE_SECRET_KEY')      ?: '');
define('STRIPE_PUBLISHABLE_KEY', getenv('STRIPE_PUBLISHABLE_KEY') ?: '');
define('STRIPE_WEBHOOK_SECRET',  getenv('STRIPE_WEBHOOK_SECRET')  ?: '');

// -----------------------------------------------------------------------------
// FedaPay (paiement Mobile Money)
// -----------------------------------------------------------------------------
define('FEDAPAY_SECRET_KEY',    getenv('FEDAPAY_SECRET_KEY')    ?: '');
define('FEDAPAY_WEBHOOK_SECRET',getenv('FEDAPAY_WEBHOOK_SECRET') ?: '');
define('FEDAPAY_CURRENCY',      getenv('FEDAPAY_CURRENCY')      ?: 'XOF');
define('FEDAPAY_PHONE_COUNTRY',getenv('FEDAPAY_PHONE_COUNTRY') ?: 'bj');
define('FEDAPAY_EUR_TO_XOF',    getenv('FEDAPAY_EUR_TO_XOF')    ?: 655.957);

// -----------------------------------------------------------------------------
// E-mail (reçus de commande)
// -----------------------------------------------------------------------------
define('MAIL_FROM',      getenv('MAIL_FROM')      ?: 'contact@zerohmova.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'ZEROH MOVA');
define('MAIL_ADMIN',     getenv('MAIL_ADMIN')     ?: 'philippadda9@gmail.com');
define('MAIL_LOGO_PATH', __DIR__ . '/../assets/images/logo.jpeg');
define('MAIL_BRAND_FONT',__DIR__ . '/../assets/fonts/GravitasOne-Regular.ttf');

/**
 * Lit une variable d'environnement et l'interprète comme un booléen.
 *
 * getenv() retourne une chaîne : "false", "0", "1", "true"...
 * L'opérateur ?: est piégeux car '0' est une chaîne non vide (truthy) :
 * getenv('SMTP_ENABLED') ?: true avec SMTP_ENABLED=0 donne true, donc on
 * ne peut pas désactiver. filter_var(..., FILTER_VALIDATE_BOOLEAN) gère
 * correctement 1/0/true/false/on/off/yes/no.
 */
function zm_env_bool(string $key, bool $default = false): bool
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : filter_var($v, FILTER_VALIDATE_BOOLEAN);
}

// -----------------------------------------------------------------------------
// SMTP (envoi réel des reçus)
// -----------------------------------------------------------------------------
define('SMTP_ENABLED',  zm_env_bool('SMTP_ENABLED', false));
define('SMTP_HOST',    getenv('SMTP_HOST')    ?: 'smtp.gmail.com');
define('SMTP_PORT',    getenv('SMTP_PORT')    ?: 587);
define('SMTP_USER',    getenv('SMTP_USER')    ?: '');
define('SMTP_PASS',    getenv('SMTP_PASS')    ?: '');
define('SMTP_SECURE',  getenv('SMTP_SECURE')  ?: 'tls');
define('SMTP_TIMEOUT', getenv('SMTP_TIMEOUT') ?: 10);

// -----------------------------------------------------------------------------
// Brevo (Sendinblue) — envoi d'emails transactionnels via API REST
// -----------------------------------------------------------------------------
define('BREVO_ENABLED', zm_env_bool('BREVO_ENABLED', false));
define('BREVO_API_KEY',  getenv('BREVO_API_KEY')  ?: '');
define('BREVO_API_URL',  getenv('BREVO_API_URL')  ?: 'https://api.brevo.com/v3/smtp/email');
define('BREVO_TIMEOUT',  getenv('BREVO_TIMEOUT')  ?: 30);

// -----------------------------------------------------------------------------
// Sessions stockées dans TiDB (requis sur Vercel serverless)
// -----------------------------------------------------------------------------
// Durée de vie de la session en secondes (défaut : 86400 = 24h)
// Peut être remplacé par la variable d'environnement SESSION_LIFETIME
define('SESSION_LIFETIME', getenv('SESSION_LIFETIME') ?: 86400);
define('SESSION_DB_TABLE', 'sessions');

// -----------------------------------------------------------------------------
// Erreurs
// -----------------------------------------------------------------------------
define('APP_ENV', getenv('APP_ENV') ?: 'production');

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');
ini_set('html_errors', '0');
ini_set('default_charset', 'UTF-8');

header('Content-Type: text/html; charset=UTF-8');

date_default_timezone_set('Europe/Paris');