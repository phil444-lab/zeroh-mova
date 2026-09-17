<?php
// ---------------------------------------------------------------------
// Moteur de migrations — ZEROH MOVA
// ---------------------------------------------------------------------
// Convention : chaque migration est un fichier database/migration_*.sql dont
// la PREMIÈRE ligne utile porte la directive suivante :
//
//     -- @check: <requête SQL renvoyant 1 si la migration est DÉJÀ appliquée>
//
// La requête @check sert aux bases créées AVANT l'introduction du traçage
// (table schema_migrations) : le moteur y détecte automatiquement les
// migrations déjà appliquées et les enregistre sans les rejouer.
//
// Ajouter une migration :
//   1. créer database/migration_<sujet>.sql avec sa ligne -- @check: en tête ;
//   2. elle doit être indépendante des suivantes (tri par nom via natsort)
//      et rejouable en cas d'échec partiel autant que possible.
//   Rien d'autre : le runner la découvre automatiquement.

require_once __DIR__ . '/db.php';

/** Table de traçage des migrations appliquées. */
function migrations_ensure_table(): void
{
    db()->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        filename VARCHAR(190) NOT NULL PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
}

/** Liste triée des fichiers de migration présents dans database/. */
function migrations_list(): array
{
    $files = glob(__DIR__ . '/../database/migration_*.sql') ?: [];
    $names = array_map('basename', $files);
    natsort($names);
    return array_values($names);
}

/** Extrait la requête -- @check: d'un fichier de migration (null si absente). */
function migrations_check_sql(string $filename): ?string
{
    $handle = @fopen(__DIR__ . '/../database/' . $filename, 'r');
    if (!$handle) {
        return null;
    }
    $check = null;
    while (($line = fgets($handle)) !== false) {
        if (preg_match('/^\s*--\s*@check:\s*(.+?)\s*$/i', $line, $m)) {
            $check = $m[1];
            break;
        }
    }
    fclose($handle);
    return $check;
}

/** La migration est-elle déjà enregistrée comme appliquée (table de traçage) ? */
function migrations_is_recorded(string $filename): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM schema_migrations WHERE filename = :f');
    $stmt->execute(['f' => $filename]);
    return (bool) $stmt->fetchColumn();
}

/**
 * La migration est-elle déjà appliquée selon sa requête @check ?
 * (cas des bases créées avant l'introduction du traçage)
 */
function migrations_check_passes(string $filename): bool
{
    $sql = migrations_check_sql($filename);
    if ($sql === null) {
        return false; // sans sentinelle, on ne peut pas deviner : à appliquer
    }
    try {
        $stmt = db()->query($sql);
        return (int) $stmt->fetchColumn() === 1;
    } catch (Throwable $e) {
        error_log('[ZEROH MOVA][MIGRATIONS] @check failed for ' . $filename . ' : ' . $e->getMessage());
        return false;
    }
}

/**
 * Migrations en attente (ni enregistrées, ni détectées comme appliquées).
 * Ne lève jamais : renvoie [] si la base est injoignable (utilisée par le
 * dashboard admin, qui ne doit jamais planter à cause du moteur).
 */
function migrations_pending(): array
{
    try {
        migrations_ensure_table();
        $pending = [];
        foreach (migrations_list() as $file) {
            if (migrations_is_recorded($file)) {
                continue;
            }
            if (migrations_check_passes($file)) {
                migrations_mark($file); // rattrape le traçage des vieilles bases
                continue;
            }
            $pending[] = $file;
        }
        return $pending;
    } catch (Throwable $e) {
        error_log('[ZEROH MOVA][MIGRATIONS] pending check failed : ' . $e->getMessage());
        return [];
    }
}

function migrations_mark(string $filename): void
{
    $stmt = db()->prepare('INSERT IGNORE INTO schema_migrations (filename) VALUES (:f)');
    $stmt->execute(['f' => $filename]);
}

/**
 * Prépare un fichier SQL pour exécution : retire les lignes de commentaires
 * (leurs apostrophes — ex. « l'un » — fausseraient le comptage des quotes
 * lors du découpage) et les directives USE (le PDO est déjà connecté à la
 * bonne base, quel que soit son nom via DB_NAME).
 */
function migrations_sql_clean(string $raw): string
{
    $lines = preg_split('/\R/', $raw) ?: [];
    $out = [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        if (preg_match('/^USE\s+[A-Za-z0-9_`]+;\s*$/i', $trimmed)) {
            continue;
        }
        $out[] = rtrim($line);
    }
    return implode("\n", $out);
}

/**
 * Découpe un script SQL en statements individuels (PDO MySQL n'exécute qu'un
 * statement par appel). Respecte les chaînes quotées : un « ; » à l'intérieur
 * de '…', "…" ou `…` ne coupe pas.
 */
function migrations_split_statements(string $sql): array
{
    $statements = [];
    $current = '';
    $quote = null; // ' " ou `
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];

        if ($quote !== null) {
            $current .= $char;
            // Échappement backslash dans les chaînes (pas pour les identifiants `…`)
            if ($quote !== '`' && $char === '\\' && $i + 1 < $length) {
                $current .= $sql[$i + 1];
                $i++;
                continue;
            }
            if ($char === $quote) {
                // Quote échappée par doublement ('' ou "")
                if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                    $current .= $quote;
                    $i++;
                    continue;
                }
                $quote = null;
            }
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $current .= $char;
            continue;
        }

        if ($char === ';') {
            $statement = trim($current);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $current = '';
            continue;
        }

        $current .= $char;
    }

    $statement = trim($current);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}

/** Exécute un fichier SQL statement par statement. */
function migrations_execute_file(string $filename): void
{
    $raw = file_get_contents(__DIR__ . '/../database/' . $filename);
    if ($raw === false) {
        throw new RuntimeException('Fichier illisible : ' . $filename);
    }
    foreach (migrations_split_statements(migrations_sql_clean($raw)) as $statement) {
        db()->exec($statement);
    }
}

/**
 * Applique toutes les migrations en attente.
 * $log(string $message, string $status) : callback d'affichage (CLI, tests).
 * Retourne ['applied' => [...], 'failed' => [fichier => message]].
 * Chaque migration n'est enregistrée qu'APRÈS succès complet du fichier.
 */
function migrations_run(?callable $log = null): array
{
    $log = $log ?? static function (string $m, string $s = 'info'): void {};
    migrations_ensure_table();

    $applied = [];
    $failed = [];

    foreach (migrations_list() as $file) {
        if (migrations_is_recorded($file)) {
            $log($file, 'recorded');
            continue;
        }
        if (migrations_check_passes($file)) {
            migrations_mark($file);
            $log($file, 'backfilled');
            continue;
        }
        try {
            migrations_execute_file($file);
            migrations_mark($file);
            $applied[] = $file;
            $log($file, 'applied');
        } catch (Throwable $e) {
            $failed[$file] = $e->getMessage();
            $log($file . ' : ' . $e->getMessage(), 'failed');
        }
    }

    return ['applied' => $applied, 'failed' => $failed];
}