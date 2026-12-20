# ==========================================
# Stage 1: Builder (PHP extensions + Composer dependencies)
# ==========================================
FROM dunglas/frankenphp:1.14.2-php8.4-alpine AS builder

WORKDIR /app

RUN install-php-extensions \
    pdo_mysql \
    zip \
    opcache \
    bcmath

COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev

# ==========================================
# Stage 2: Hardened Runtime (Non-root USER, No Composer)
# ==========================================
FROM dunglas/frankenphp:1.14.2-php8.4-alpine AS runtime

WORKDIR /app

RUN apk upgrade --no-cache \
    && install-php-extensions \
    pdo_mysql \
    zip \
    opcache \
    bcmath \
    && addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S appuser -G appgroup \
    && mkdir -p /data/caddy /config/caddy /tmp/caddy-data /tmp/caddy-config \
    && chown -R appuser:appgroup /data /config /tmp/caddy-data /tmp/caddy-config

COPY --from=builder --chown=appuser:appgroup /app /app

RUN chmod +x /app/docker-entrypoint.sh \
    && printf "expose_php=Off\n" > /usr/local/etc/php/conf.d/security.ini \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R appuser:appgroup storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

ENV XDG_DATA_HOME=/tmp/caddy-data \
    XDG_CONFIG_HOME=/tmp/caddy-config

USER appuser

EXPOSE 8000

ENTRYPOINT ["/app/docker-entrypoint.sh"]
