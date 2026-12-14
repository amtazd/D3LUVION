
FROM php:8.4-fpm-bookworm

# System dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    ca-certificates \
    supervisor \
    libpq-dev \
    libzip-dev \
    libonig-dev \
    libicu-dev \
    && docker-php-ext-install \
    pdo_pgsql \
    pgsql \
    mbstring \
    zip \
    intl \
    bcmath \
    opcache \
    pcntl \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Node.js and npm for Laravel Vite
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Non-root user
RUN groupadd -g 1005 flood \
    && useradd -m -u 1004 -g 1005 -s /bin/bash flood

# Supervisor configuration
COPY --chown=1004:1005 --chmod=600 supervisor/supervisord.conf /etc/supervisor/deluvion.conf

WORKDIR /app

ENV HOME=/home/flood

USER flood

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/deluvion.conf"]
