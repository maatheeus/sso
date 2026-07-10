FROM node:20-bullseye AS assets

WORKDIR /var/www/html

COPY ./app/package*.json ./

RUN npm ci

COPY ./app ./

RUN npm run build

FROM php:8.4-apache-bullseye

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

RUN set -eux; \
    rm -f /etc/apt/apt.conf.d/docker-clean; \
    printf 'APT::Update::Post-Invoke "";\nAPT::Update::Post-Invoke-Success "";\n' > /etc/apt/apt.conf.d/99jenkins-no-post-invoke; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        gnupg2 \
        libfreetype6-dev \
        libgmp-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libmagickwand-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libzip-dev \
        unzip \
        zip; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gettext \
        gd \
        gmp \
        intl \
        mbstring \
        mysqli \
        pcntl \
        pdo \
        pdo_mysql \
        pdo_pgsql \
        pgsql \
        sockets \
        zip; \
    pecl channel-update pecl.php.net; \
    pecl install redis imagick; \
    docker-php-ext-enable redis imagick; \
    a2enmod rewrite headers; \
    sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf; \
    sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/* /var/cache/apt/archives/* /tmp/pear ~/.pearrc

COPY --from=composer:2.7 /usr/bin/composer /usr/local/bin/composer

COPY ./app/composer.json ./app/composer.lock* ./

RUN set -eux; \
    composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts

COPY ./app ./

COPY --from=assets /var/www/html/public/build ./public/build

RUN set -eux; \
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    chown -R www-data:www-data /var/www/html; \
    chmod -R ug+rwx storage bootstrap/cache

EXPOSE 80

CMD ["sh", "-lc", "php artisan storage:link --force && exec apache2-foreground"]
