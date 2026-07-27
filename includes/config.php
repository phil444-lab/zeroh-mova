<?php
// Configuration générale du site ZEROH MOVA

// --- Base de données ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'zeroh_mova_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- Site ---
define('SITE_NOM', 'ZEROH MOVA');
define('DEVISE', '€');
define('BASE_URL', '');

// --- Stripe ---
// Remplace ces valeurs par tes propres clés Stripe (mode test d'abord : https://dashboard.stripe.com/test/apikeys)
define('STRIPE_SECRET_KEY', 'sk_test_REMPLACE_MOI');
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_REMPLACE_MOI');
define('STRIPE_WEBHOOK_SECRET', 'whsec_REMPLACE_MOI');

// --- Session ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Erreurs (désactiver display_errors en production) ---
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Europe/Paris');
