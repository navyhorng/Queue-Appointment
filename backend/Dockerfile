FROM php:8.4-apache AS base

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_TIMEZONE=Asia/Phnom_Penh \
    LOG_CHANNEL=stderr \
    PORT=10000

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath intl pcntl pdo_mysql zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'date.timezone = Asia/Phnom_Penh' > "$PHP_INI_DIR/conf.d/timezone.ini" \
    && a2enmod rewrite \
    && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/; s|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

FROM base AS build
COPY --from=composer:2.8 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader

# Copy application code explicitly to keep local databases, storage and caches out.
COPY artisan ./
COPY app/ app/
COPY bootstrap/*.php bootstrap/
COPY config/ config/
COPY database/migrations/ database/migrations/
COPY database/seeders/ database/seeders/
COPY database/factories/ database/factories/
COPY public/.htaccess public/index.php public/favicon.ico public/robots.txt public/
COPY resources/ resources/
COPY routes/ routes/

# The project's autoload scripts discover Laravel packages and publish Filament assets.
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM base AS runtime
COPY --from=build /var/www/html/ ./
RUN chown -R www-data:www-data storage bootstrap/cache

USER www-data
EXPOSE 10000
CMD ["apache2-foreground"]
