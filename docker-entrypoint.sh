#!/bin/sh
# ---------------------------------------------------------------------
# Entrypoint du conteneur ZEROH MOVA (Vercel / Docker)
# ---------------------------------------------------------------------
# 1. Attend que la base de données soit disponible
# 2. Applique les migrations en attente (php database/migrate.php)
# 3. Lance FrankenPHP (+ Caddy) uniquement si les migrations ont réussi
# ---------------------------------------------------------------------

set -e

echo "[ENTRYPOINT] Attente de la base de données ..."

# Boucle d'attente (max 60 secondes) : on teste une connexion PDO brute
# pour ne pas dépendre du chargement complet de l'application.
for i in $(seq 1 60); do
  if php -r "
    \$host = getenv('DB_HOST') ?: '127.0.0.1';
    \$port = getenv('DB_PORT') ?: '3306';
    \$name = getenv('DB_NAME') ?: 'zeroh_mova_db';
    \$user = getenv('DB_USER') ?: 'root';
    \$pass = getenv('DB_PASS') ?: '';
    \$dsn  = 'mysql:host=\$host;port=\$port;dbname=\$name';
    try {
      \$pdo = new PDO(\$dsn, \$user, \$pass, [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      ]);
      echo 'DB OK';
      exit(0);
    } catch (Throwable \$e) {
      exit(1);
    }
  " 2>/dev/null; then
    echo "[ENTRYPOINT] Base de données disponible."
    break
  fi

  if [ "$i" -eq 60 ]; then
    echo "[ENTRYPOINT] ÉCHEC : base de données indisponible après 60 tentatives."
    exit 1
  fi

  sleep 1
done

echo "[ENTRYPOINT] Application des migrations ..."
if ! php /app/database/migrate.php; then
  echo "[ENTRYPOINT] ÉCHEC des migrations. Le conteneur ne démarre pas."
  exit 1
fi

echo "[ENTRYPOINT] Migrations appliquées avec succès."
echo "[ENTRYPOINT] Démarrage de FrankenPHP ..."

exec frankenphp run --config /etc/frankenphp/Caddyfile
