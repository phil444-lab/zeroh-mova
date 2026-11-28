FROM dunglas/frankenphp:8.4

WORKDIR /app

# System dependencies (optional, add what you need)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install zip \
    && rm -rf /var/lib/apt/lists/*

# Copy Composer files first for better layer caching
COPY composer.json composer.lock ./

# Install PHP dependencies (production only)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Copy application code
COPY . .

# Vercel Functions expect an HTTP server on port 80 (overridable via PORT env var)
EXPOSE 80

# FrankenPHP launches Caddy + PHP automatically using the Caddyfile