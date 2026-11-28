<?php
// Configuration générale du site ZEROH MOVA — EXEMPLE (à copier vers includes/config.php).
// Ne jamais committer de vraies clés API ici : renseignez vos secrets
// uniquement dans votre copie locale includes/config.php (ou config.local.php / .env).

// =============================================================================
// Base de données TiDB Cloud (remplace MySQL local)
// =============================================================================
define('DB_HOST', 'REMPLACE_MOI.tidbcloud.com');
define('DB_PORT', 4000);
define('DB_NAME', 'REMPLACE_MOI');
define('DB_USER', 'REMPLACE_MOI');
define('DB_PASS', 'REMPLACE_MOI');
define('DB_SSL', true);
define('DB_SSL_CERT', '');

// Sous Docker, ces constantes sont surchargées automatiquement par les
// variables d'environnement du conteneur (DB_HOST=mysql, DB_NAME=zeroh_mova_db,
// DB_USER=root, DB_PASS=root). Rien à modifier dans ce fichier pour Docker.
// Voir includes/db.php (getenv) et DOCKER.md.

// =============================================================================
// Cloudinary — stockage des images (obligatoire sur Vercel, FS read-only)
// =============================================================================
define('CLOUDINARY_CLOUD_NAME', 'REMPLACE_MOI');
define('CLOUDINARY_API_KEY', 'REMPLACE_MOI');
define('CLOUDINARY_API_SECRET', 'REMPLACE_MOI');
define('CLOUDINARY_FOLDER', 'zeroh-mova');

// =============================================================================
// Site
// =============================================================================
define('SITE_NOM', 'ZEROH MOVA');
define('DEVISE', '€');
define('BASE_URL', '');
define('SITE_URL', '');
define('ORDER_EXPIRY_HOURS', 24);

// =============================================================================
// Stripe
// =============================================================================
define('STRIPE_SECRET_KEY', 'sk_test_REMPLACE_MOI');
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_REMPLACE_MOI');
define('STRIPE_WEBHOOK_SECRET', 'whsec_REMPLACE_MOI');

// =============================================================================
// FedaPay (paiement Mobile Money)
// =============================================================================
define('FEDAPAY_SECRET_KEY', 'sk_sandbox_REMPLACE_MOI');
define('FEDAPAY_WEBHOOK_SECRET', '');
define('FEDAPAY_CURRENCY', 'XOF');
define('FEDAPAY_PHONE_COUNTRY', 'bj');
define('FEDAPAY_EUR_TO_XOF', 655.957);

// =============================================================================
// E-mail (reçus de commande)
// =============================================================================
define('MAIL_FROM', 'contact@example.com');
define('MAIL_FROM_NAME', 'ZEROH MOVA');
define('MAIL_LOGO_PATH', __DIR__ . '/../assets/images/logo.jpeg');
define('MAIL_BRAND_FONT', __DIR__ . '/../assets/fonts/GravitasOne-Regular.ttf');

// =============================================================================
// SMTP (envoi réel des reçus)
// =============================================================================
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'REMPLACE_MOI');
define('SMTP_PASS', 'REMPLACE_MOI');
define('SMTP_SECURE', 'tls');
define('SMTP_TIMEOUT', 10);

// =============================================================================
// Sessions stockées dans TiDB (requis sur Vercel serverless)
// =============================================================================
define('SESSION_DB_TABLE', 'sessions');

// =============================================================================
// Session
// =============================================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =============================================================================
// Erreurs
// =============================================================================
define('APP_ENV', getenv('APP_ENV') ?: 'local');   // 'local' | 'production'

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');
ini_set('html_errors', '0');

date_default_timezone_set('Europe/Paris');
