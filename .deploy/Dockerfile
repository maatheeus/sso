FROM ubuntu:20.04

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates curl gnupg2 software-properties-common lsb-release; \
    add-apt-repository -y ppa:ondrej/php; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        apache2 \
        git unzip zip \
        php8.4 php8.4-apache2 php8.4-bcmath php8.4-gd php8.4-gmp \
        php8.4-intl php8.4-mbstring php8.4-mysql php8.4-pgsql \
        php8.4-zip php8.4-xml php8.4-curl php8.4-redis php8.4-imagick; \
    a2enmod rewrite headers php8.4; \
    a2dismod mpm_event || true; \
    a2enmod mpm_prefork; \
    sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf; \
    sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/*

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

RUN set -eux; \
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    chown -R www-data:www-data /var/www/html; \
    chmod -R ug+rwx storage bootstrap/cache

EXPOSE 80

CMD ["sh", "-lc", "php artisan storage:link --force && exec apache2-foreground"]