<?php
// ---------------------------------------------------------------------
// Runner CLI des migrations — ZEROH MOVA
// ---------------------------------------------------------------------
// Usage (local)   : php database/migrate.php [--list]
// Usage (Docker)  : docker-compose exec php php database/migrate.php [--list]
//
// Applique les migrations database/migration_*.sql non encore appliquées,
// avec détection automatique des bases anciennes (directive -- @check: de
// chaque fichier) et traçage en base (table schema_migrations).

require_once __DIR__ . '/../includes/migrations.php';

$listOnly = in_array('--list', $argv ?? [], true);

try {
    migrations_ensure_table();
} catch (Throwable $e) {
    fwrite(STDERR, "Impossible de se connecter a la base : " . $e->getMessage() . "\n");
    exit(1);
}

if ($listOnly) {
    echo "Etat des migrations (" . db()->query('SELECT DATABASE()')->fetchColumn() . ") :\n\n";
    foreach (migrations_list() as $file) {
        if (migrations_is_recorded($file)) {
            $status = 'APPLIQUEE';
        } elseif (migrations_check_passes($file)) {
            $status = 'APPLIQUEE (detectee, pas encore tracee)';
        } else {
            $status = 'EN ATTENTE';
        }
        printf("  [%-44s] %s\n", $file, $status);
    }
    exit(0);
}

echo "Migrations en cours...\n\n";

$result = migrations_run(function (string $message, string $status): void {
    $tag = match ($status) {
        'applied'    => '  [APPLIQUEE] ',
        'backfilled' => '  [A JOUR]     ',
        'recorded'   => '  [A JOUR]     ',
        default      => '  [ECHEC]      ',
    };
    echo $tag . $message . "\n";
});

echo "\n";

if ($result['failed']) {
    fwrite(STDERR, count($result['failed']) . " migration(s) en echec. Corrige le fichier puis relance.\n");
    exit(1);
}

if (!$result['applied']) {
    echo "Base de donnees deja a jour.\n";
    exit(0);
}

echo count($result['applied']) . " migration(s) appliquee(s) avec succes.\n";
exit(0);