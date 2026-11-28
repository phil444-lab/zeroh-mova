FROM dunglas/frankenphp:8.4

WORKDIR /app

# Dépendances système (ajoute ce dont ton projet a besoin)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install zip \
    && rm -rf /var/lib/apt/lists/*

# Copier les fichiers Composer d'abord pour le cache de layers
COPY composer.json composer.lock ./

# Installer les dépendances PHP (production uniquement)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Copier le code de l'application
COPY . .

# Vercel Functions attend un serveur HTTP sur le port 80 (overridable via PORT)
EXPOSE 80

# FrankenPHP lance Caddy + PHP automatiquement via le Caddyfile
