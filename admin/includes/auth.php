<?php
require_once __DIR__ . '/../../includes/functions.php';

// Forcer HTTPS sur toutes les routes admin avant le contrôle d'authentification.
zm_force_https();

require_admin_login();
