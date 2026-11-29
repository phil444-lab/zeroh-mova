<?php
// ---------------------------------------------------------------------
// Cache applicatif simple (fichier) — ZEROH MOVA
//
// En production sur Vercel + TiDB Cloud, chaque requête SQL traverse
// le réseau. Ce cache permet de garder en mémoire disque les données
// peu changeantes (settings, catégories, produits populaires) pour
// réduire le nombre d'allers-retours vers TiDB.
// ---------------------------------------------------------------------

if (!function_exists('cache_path')) {
    function cache_path(string $key): string
    {
        // Sur Vercel/serverless, le filesystem de l'app est read-only.
        // On tente le dossier local ../cache, sinon on bascule sur /tmp.
        $dir = __DIR__ . '/../cache';
        if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
            $dir = '/tmp/zm-cache';
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
        }
        $safe = preg_replace('/[^a-z0-9_-]/i', '_', $key);
        return $dir . '/' . $safe . '.php';
    }
}

if (!function_exists('cache_get')) {
    /**
     * Lit une valeur depuis le cache fichier.
     * Retourne false si absent ou expiré.
     */
    function cache_get(string $key, int $ttl = 300)
    {
        $file = cache_path($key);
        if (!is_file($file)) {
            return false;
        }
        if (time() - filemtime($file) > $ttl) {
            @unlink($file);
            return false;
        }
        $content = @file_get_contents($file);
        if ($content === false) {
            return false;
        }
        $data = unserialize($content);
        return $data !== false ? $data : false;
    }
}

if (!function_exists('cache_set')) {
    /**
     * Écrit une valeur dans le cache fichier.
     */
    function cache_set(string $key, $value, int $ttl = 300): void
    {
        $file = cache_path($key);
        $data = serialize($value);
        @file_put_contents($file, $data, LOCK_EX);
        // On touche le mtime pour que le TTL soit basé sur l'écriture
        @touch($file);
    }
}

if (!function_exists('cache_clear')) {
    function cache_clear(?string $key = null): void
    {
        // Même logique que cache_path() pour trouver le bon dossier.
        $dir = __DIR__ . '/../cache';
        if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
            $dir = '/tmp/zm-cache';
        }
        if (!is_dir($dir)) {
            return;
        }
        if ($key !== null) {
            @unlink($dir . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $key) . '.php');
            return;
        }
        foreach (glob($dir . '/*.php') as $file) {
            @unlink($file);
        }
    }
}