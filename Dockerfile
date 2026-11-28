FROM php:8.1-cli

RUN apt-get update && apt-get install -y \
    curl \
    libcurl4-openssl-dev \
    pkg-config \
    && docker-php-ext-install pdo_mysql curl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Copie des fichiers de l'application (requis par Fly.io, qui ne monte pas de volume)
COPY . /app

EXPOSE 8080

# Variables par défaut (surchargées par fly secrets en production)
ENV DB_HOST=gateway01.eu-central-1.prod.aws.tidbcloud.com \
    DB_PORT=4000 \
    DB_NAME=zerohmova \
    DB_USER= \
    DB_PASS= \
    DB_SSL=true \
    DB_SSL_CERT=/app/certs/tidb-ca.pem \
    APP_ENV=production

# Fly.io définit automatiquement la variable d'environnement PORT
CMD ["sh", "-c", "php -d post_max_size=32M -d upload_max_filesize=30M -S 0.0.0.0:${PORT:-8080}"]
