<?php
// ---------------------------------------------------------------------
// Sessions PHP stockées dans TiDB (requis sur Vercel serverless)
// Le système de fichiers de Vercel est éphémère et read-only :
// $_SESSION classique ne fonctionne pas.
// ---------------------------------------------------------------------

require_once __DIR__ . '/db.php';

if (!defined('SESSION_DB_TABLE')) {
    define('SESSION_DB_TABLE', 'sessions');
}

/**
 * Handler de session stocké en base (SessionHandlerInterface, PHP 8.4 OK).
 */
class ZmSessionHandler implements SessionHandlerInterface
{
    private string $table;
    private int $lifetime;
    private string $dataOriginal = '';

    public function __construct(string $table, int $lifetime)
    {
        $this->table = $table;
        $this->lifetime = $lifetime;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $stmt = db()->prepare(
                "SELECT session_data FROM {$this->table} WHERE session_id = :id AND expiry > :now"
            );
            $stmt->execute(['id' => $id, 'now' => time()]);
            $row = $stmt->fetch();
            $this->dataOriginal = $row ? (string) $row['session_data'] : '';
            return $this->dataOriginal;
        } catch (Throwable $e) {
            error_log('[ZEROH MOVA][SESSION] Erreur lecture : ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        // Session inchangée : on évite l'aller-retour TiDB.
        if ($data === $this->dataOriginal) {
            return true;
        }
        try {
            $expiry = time() + $this->lifetime;
            $stmt = db()->prepare(
                "INSERT INTO {$this->table} (session_id, session_data, expiry)
                 VALUES (:id, :data, :expiry)
                 ON DUPLICATE KEY UPDATE session_data = :data2, expiry = :expiry2"
            );
            $ok = $stmt->execute([
                'id'      => $id,
                'data'    => $data,
                'expiry'  => $expiry,
                'data2'   => $data,
                'expiry2' => $expiry,
            ]);
            if (!$ok) {
                error_log(sprintf(
                    '[ZEROH MOVA][SESSION] Écriture refusée : id=%s, taille=%d octets',
                    $id,
                    strlen($data)
                ));
            }
            return $ok;
        } catch (Throwable $e) {
            error_log(sprintf(
                '[ZEROH MOVA][SESSION] Erreur écriture : %s (id=%s, taille=%d octets, %s:%d)',
                $e->getMessage(),
                $id,
                strlen($data),
                $e->getFile(),
                $e->getLine()
            ));
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = db()->prepare("DELETE FROM {$this->table} WHERE session_id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (Throwable $e) {
            error_log('[ZEROH MOVA][SESSION] Erreur destruction : ' . $e->getMessage());
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = db()->prepare("DELETE FROM {$this->table} WHERE expiry < :now");
            $stmt->execute(['now' => time()]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('[ZEROH MOVA][SESSION] Erreur GC : ' . $e->getMessage());
            return false;
        }
    }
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

    $lifetime = (int) (defined('SESSION_LIFETIME') ? SESSION_LIFETIME : (getenv('SESSION_LIFETIME') ?: ini_get('session.gc_maxlifetime')));
    $dbReady  = false;

    if (function_exists('db')) {
        try {
            db()->query('SELECT 1');
            $dbReady = true;
        } catch (Throwable $e) {
            error_log('[ZEROH MOVA][SESSION] DB indisponible : ' . $e->getMessage());
        }
    }

    if (!$dbReady) {
        session_start();
        return;
    }

    session_set_save_handler(new ZmSessionHandler(SESSION_DB_TABLE, $lifetime), true);
    session_start();

    // Écriture forcée tant que la connexion DB est valide (évite l'erreur
    // illisible « Failed to write session data ... on line 0 » à l'arrêt).
    register_shutdown_function(function () {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $ok = @session_write_close();

        $error = error_get_last();
        if (!$ok || ($error !== null && stripos((string) ($error['message'] ?? ''), 'session') !== false)) {
            error_log(sprintf(
                '[ZEROH MOVA][SESSION][SHUTDOWN] Écriture session à l’arrêt : %s '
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