# EduKSX-Flow – Image «eduksx-flow»
# Composer und Node bauen Abhängigkeiten und Oberfläche; zur Laufzeit laufen PHP 8.5 und Apache.
# Basis-Images per Digest festgelegt: Jeder Build nimmt dieselbe Basis, neue Stände schlägt Dependabot als PR vor.

# ---------- PHP-Abhängigkeiten ----------
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Die PHP-Version des Composer-Images zählt nicht, massgebend ist das Laufzeit-Image
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY app app
COPY bootstrap bootstrap
COPY database database
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative --ignore-platform-reqs

# ---------- Oberfläche ----------
FROM node:26-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY vite.config.ts tsconfig.json ./
COPY scripts scripts
COPY public public
COPY resources resources
RUN npm run build

# ---------- Laufzeit ----------
FROM php:8.5-apache@sha256:482f5e761acf3dae9115046094165205ec33f6492de9d0f1fc714a634f2b2d5e AS app

# PostgreSQL für den Betrieb. FLOW_PGSQL=0 baut ohne (nur SQLite) und braucht dann keine Debian-Pakete.
ARG FLOW_PGSQL=1
RUN if [ "$FLOW_PGSQL" = "1" ]; then \
        apt-get update \
        && apt-get install -y --no-install-recommends libpq-dev \
        && rm -rf /var/lib/apt/lists/* \
        && docker-php-ext-install pdo_pgsql; \
    fi

COPY docker/apache.conf /etc/apache2/conf-enabled/zz-flow.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-flow.ini
COPY docker/entrypoint.sh /usr/local/bin/flow-entrypoint
RUN a2enmod -q rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!^(\s*CustomLog \S+) combined$!\1 flow env=\!still!' /etc/apache2/sites-available/000-default.conf \
    && grep -q 'flow env=!still' /etc/apache2/sites-available/000-default.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && chmod +x /usr/local/bin/flow-entrypoint \
    && apache2ctl -t

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor vendor
COPY --from=assets --chown=www-data:www-data /app/public public
RUN php artisan package:discover --no-ansi && chown -R www-data:www-data bootstrap/cache

# Stand des Images (Commit); erscheint im Fuss und in /version.json
ARG APP_BUILD=""
ENV APP_BUILD=$APP_BUILD \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/storage/app/database/flow.sqlite \
    EDUKSX_BACKUP_OPERATION_PATH=/var/www/html/storage/app/backups

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/up") === false ? 1 : 0);'

ENTRYPOINT ["flow-entrypoint"]
CMD ["apache2-foreground"]
