FROM php:8.1-cli

RUN apt-get update && apt-get install -y \
    curl \
    libcurl4-openssl-dev \
    pkg-config \
    && docker-php-ext-install pdo_mysql curl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /app

EXPOSE 8000

# Default environment variables (can be overridden in docker-compose.yml)
ENV DB_HOST=mysql \
    DB_PORT=3306 \
    DB_NAME=zeroh_mova_db \
    DB_USER=root \
    DB_PASS=root

CMD ["php", "-S", "0.0.0.0:8000"]
