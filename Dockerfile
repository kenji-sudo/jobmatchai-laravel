# JobMatchAI (Laravel) production image: PHP 8.3 + Apache.
# Database: PostgreSQL (recommended; the C# schema) or SQLite on a persistent volume (small demos).
# Build:  docker build -t jobmatchai-laravel .   (see docs/DEPLOYMENT.md)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

FROM php:8.3-apache AS app
RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev libpq-dev unzip \
 && docker-php-ext-install zip opcache pdo_pgsql \
 && apt-get purge -y libpq-dev && apt-get install -y --no-install-recommends libpq5 \
 && apt-get purge -y --auto-remove && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/jobmatch.ini
RUN sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf
WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/jobmatch-entrypoint
RUN chmod +x /usr/local/bin/jobmatch-entrypoint \
 && rm -f database/database.sqlite .env \
 && chown -R www-data:www-data storage bootstrap/cache
ENV PORT=8080 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DATA_DIR=/var/data \
    DB_CONNECTION=sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    TRUSTED_PROXIES=*
EXPOSE 8080
ENTRYPOINT ["jobmatch-entrypoint"]
CMD ["apache2-foreground"]
