<?php
// ---------------------------------------------------------------------
// Sessions PHP stockées dans TiDB (requis sur Vercel serverless)
// Le système de fichiers de Vercel est éphémère et read-only :
// $_SESSION classique ne fonctionne pas.
// ---------------------------------------------------------------------

// Charger la config et la fonction db() (définies dans includes/db.php)
require_once __DIR__ . '/db.php';

if (!defined('SESSION_DB_TABLE')) {
    define('SESSION_DB_TABLE', 'sessions');
}

/**
 * Démarre une session avec stockage dans TiDB.
 * Si la base de données est indisponible, la session fonctionne en mémoire
 * pour la requête en cours (le site s'affiche, mais les données ne persistent pas).
 */
function zm_session_start(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $table    = SESSION_DB_TABLE;
    $lifetime = (int) (getenv('SESSION_LIFETIME') ?: ini_get('session.gc_maxlifetime'));
    $dbReady  = false;

    // Données de session lues depuis TiDB (pour détecter si elles changent
    // et éviter une écriture inutile à la fin de la requête).
    $sessionDataOriginal = '';

    // Teste si la fonction db() existe et est joignable
    if (function_exists('db')) {
        try {
            $pdo = db();
            $pdo->query('SELECT 1');
            $dbReady = true;
        } catch (Throwable $e) {
            error_log('[ZEROH MOVA][SESSION] DB indisponible : ' . $e->getMessage());
        }
    }

    if (!$dbReady) {
        // Fallback : session en mémoire uniquement pour cette requête
        session_start();
        return;
    }

    session_set_save_handler(
        // open
        function ($savePath, $sessionName) use ($table) {
            return true;
        },
        // close (PHP 8.x : aucun argument)
        function () use ($table) {
            return true;
        },
        // read
        function ($sessionId) use ($table, $lifetime, &$sessionDataOriginal) {
            try {
                $pdo = db();
                $stmt = $pdo->prepare(
                    "SELECT session_data FROM {$table} WHERE session_id = :id AND expiry > :now"
                );
                $stmt->execute(['id' => $sessionId, 'now' => time()]);
                $row = $stmt->fetch();
                $sessionDataOriginal = $row ? $row['session_data'] : '';
                return $sessionDataOriginal;
            } catch (Throwable $e) {
                error_log('[ZEROH MOVA][SESSION] Erreur lecture : ' . $e->getMessage());
                return '';
            }
        },
        // write
        function ($sessionId, $sessionData) use ($table, $lifetime, &$sessionDataOriginal) {
            // Si la session n'a pas été modifiée, on évite l'allers-retour TiDB.
            if ($sessionData === $sessionDataOriginal) {
                return true;
            }

            try {
                $pdo = db();
                $expiry = time() + $lifetime;
                $stmt = $pdo->prepare(
                    "INSERT INTO {$table} (session_id, session_data, expiry)
                     VALUES (:id, :data, :expiry)
                     ON DUPLICATE KEY UPDATE session_data = :data2, expiry = :expiry2"
                );
                $result = $stmt->execute([
                    'id'     => $sessionId,
                    'data'   => $sessionData,
                    'expiry' => $expiry,
                    'data2'  => $sessionData,
                    'expiry2'=> $expiry,
                ]);
                if (!$result) {
                    error_log(sprintf(
                        '[ZEROH MOVA][SESSION] Écriture session refusée sans exception : id=%s, taille=%d octets',
                        $sessionId,
                        strlen($sessionData)
                    ));
                }
                return $result;
            } catch (Throwable $e) {
                error_log(sprintf(
                    '[ZEROH MOVA][SESSION] Erreur écriture session : %s (id=%s, taille=%d octets, %s:%d)',
                    $e->getMessage(),
                    $sessionId,
                    strlen($sessionData),
                    $e->getFile(),
                    $e->getLine()
                ));
                return false;
            }
        },
        // destroy
        function ($sessionId) use ($table) {
            try {
                $pdo = db();
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE session_id = :id");
                return $stmt->execute(['id' => $sessionId]);
            } catch (Throwable $e) {
                error_log('[ZEROH MOVA][SESSION] Erreur destruction : ' . $e->getMessage());
                return false;
            }
        },
        // gc
        function ($maxlifetime) use ($table) {
            try {
                $pdo = db();
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE expiry < :now");
                return $stmt->execute(['now' => time()]);
            } catch (Throwable $e) {
                error_log('[ZEROH MOVA][SESSION] Erreur GC : ' . $e->getMessage());
                return false;
            }
        }
    );

    session_start();

    /*
     * À l'arrêt du script, on force l'écriture de la session TANT QUE la
     * connexion à la base de données est encore valide.
     *
     * Si on laisse PHP écrire la session pendant le request shutdown (après
     * destruction des ressources), l'erreur remonte sous la forme illisible :
     *   "PHP Request Shutdown: Failed to write session data using user defined
     *    save handler. (...) in Unknown on line 0"
     *
     * En écrivant explicitement ici, on conserve le vrai message et le vrai
     * numéro de ligne. error_get_last() capte ensuite l'erreur réelle.
     */
    register_shutdown_function(function () {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $ok = @session_write_close();

        $error = error_get_last();
        if (!$ok || ($error !== null && stripos((string) ($error['message'] ?? ''), 'session') !== false)) {
            error_log(sprintf(
                '[ZEROH MOVA][SESSION][SHUTDOWN] Écriture session à l’arrêt du script : %s '
                . '(session_write_close : %s, fichier : %s, ligne : %s, type : %s)',
                $error['message'] ?? 'aucune erreur',
                $ok ? 'ok' : 'échec',
                $error['file'] ?? 'inconnu',
                $error['line'] ?? 'inconnu',
                $error['type'] ?? 'inconnu'
            ));
        }
    });
}
