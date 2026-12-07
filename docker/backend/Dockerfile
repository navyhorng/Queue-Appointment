FROM php:8.4-cli-alpine

RUN apk add --no-cache \
    bash \
    curl \
    git \
    libzip-dev \
    linux-headers \
    tzdata \
    unzip \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        pcntl \
        pdo_mysql \
        zip \
    && rm -rf /var/cache/apk/*

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/99-queuekh.ini

WORKDIR /var/www/html

EXPOSE 8000
