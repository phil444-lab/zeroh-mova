<?php
// ---------------------------------------------------------------------
// Bootstrap : la configuration locale (includes/config.php) n'est pas
// versionnée, car elle contient des secrets. On vérifie sa présence AVANT
// de la charger, afin de guider l'installation au lieu d'afficher l'erreur
// fatale illisible « Failed opening required …/includes/config.php ».
// Le modèle versionné à copier : includes/config.example.php
// ---------------------------------------------------------------------
if (!is_file(__DIR__ . '/config.php')) {
    $zm_cmd = PHP_OS_FAMILY === 'Windows'
        ? 'copy includes\\config.example.php includes\\config.php'
        : 'cp includes/config.example.php includes/config.php';

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR,
            "Configuration manquante : includes/config.php\n\n"
            . "Ce fichier n'est pas versionné (il contient tes secrets).\n"
            . "Crée-le depuis le modèle, puis renseigne tes clés :\n\n"
            . "    " . $zm_cmd . "\n\n"
        );
        exit(1);
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Configuration manquante — ZEROH MOVA</title>
</head>
<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#08080a;color:#e9e9ec;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;padding:24px;">
  <div style="max-width:660px;width:100%;background:#111114;border:1px solid rgba(255,255,255,0.09);border-radius:14px;padding:34px 32px;box-shadow:0 24px 60px rgba(0,0,0,0.6);">
    <p style="margin:0 0 10px;font-size:0.72rem;font-weight:800;letter-spacing:2px;text-transform:uppercase;color:#ff6a00;">Configuration manquante</p>
    <h1 style="margin:0 0 14px;font-size:1.5rem;">Le fichier <code style="color:#ff9142;">includes/config.php</code> n'existe pas</h1>
    <p style="margin:0 0 22px;line-height:1.6;color:#a9a9b2;">
      Ce fichier n'est <strong style="color:#e9e9ec;">pas versionné</strong>, car il contient tes clés API et tes mots de passe.
      Chaque installation part donc du modèle <code style="color:#ff9142;">includes/config.example.php</code>.
    </p>
    <p style="margin:0 0 8px;font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#a9a9b2;">1. Créer le fichier</p>
    <pre style="margin:0 0 22px;background:#08080a;border:1px solid rgba(255,255,255,0.09);border-radius:8px;padding:14px 16px;overflow-x:auto;color:#ff9142;font-size:0.9rem;">{$zm_cmd}</pre>
    <p style="margin:0 0 8px;font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#a9a9b2;">2. Renseigner les clés (facultatif pour démarrer)</p>
    <p style="margin:0 0 22px;line-height:1.6;color:#a9a9b2;">
      Remplace les <code style="color:#ff9142;">REMPLACE_MOI</code> par tes propres clés (Stripe, FedaPay, EasyShip, Shippo, SMTP).
      Sans clés, le catalogue, le panier et l'admin fonctionnent&nbsp;; seuls le paiement en ligne et l'envoi des reçus seront inactifs.
    </p>
    <p style="margin:0;padding-top:18px;border-top:1px solid rgba(255,255,255,0.09);line-height:1.6;color:#a9a9b2;font-size:0.88rem;">
      💡 Sous Docker, le dossier du projet est monté dans le conteneur : la même commande exécutée à la racine du projet suffit.
      Détails dans <strong style="color:#e9e9ec;">README.md</strong> (« Installation en local ») et <strong style="color:#e9e9ec;">DOCKER.md</strong>.
    </p>
  </div>
</body>
</html>
HTML;
    exit(1);
}

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    return $pdo;
}
