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
define('MAIL_FROM',      getenv('MAIL_FROM')      ?: 'contact@example.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'ZEROH MOVA');
define('MAIL_LOGO_PATH', __DIR__ . '/../assets/images/logo.jpeg');
define('MAIL_BRAND_FONT',__DIR__ . '/../assets/fonts/GravitasOne-Regular.ttf');

// -----------------------------------------------------------------------------
// SMTP (envoi réel des reçus)
// -----------------------------------------------------------------------------
define('SMTP_ENABLED', getenv('SMTP_ENABLED') ?: true);
define('SMTP_HOST',    getenv('SMTP_HOST')    ?: 'smtp.gmail.com');
define('SMTP_PORT',    getenv('SMTP_PORT')    ?: 587);
define('SMTP_USER',    getenv('SMTP_USER')    ?: '');
define('SMTP_PASS',    getenv('SMTP_PASS')    ?: '');
define('SMTP_SECURE',  getenv('SMTP_SECURE')  ?: 'tls');
define('SMTP_TIMEOUT', getenv('SMTP_TIMEOUT') ?: 10);

// -----------------------------------------------------------------------------
// Sessions stockées dans TiDB (requis sur Vercel serverless)
// -----------------------------------------------------------------------------
define('SESSION_DB_TABLE', 'sessions');

// -----------------------------------------------------------------------------
// Erreurs
// -----------------------------------------------------------------------------
define('APP_ENV', getenv('APP_ENV') ?: 'production');

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');
ini_set('html_errors', '0');

date_default_timezone_set('Europe/Paris');