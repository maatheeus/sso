#!/bin/sh

set -eu

cd /var/www/html

if [ ! -f .env ]; then
    if [ -f .env.example ]; then
        cp .env.example .env
    else
        touch .env
    fi
fi

if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    php artisan key:generate --force --no-interaction || true
fi

until php -r '
    try {
        new PDO(
            sprintf(
                "pgsql:host=%s;port=%s;dbname=%s",
                getenv("DB_HOST"),
                getenv("DB_PORT"),
                getenv("DB_DATABASE")
            ),
            getenv("DB_USERNAME"),
            getenv("DB_PASSWORD")
        );
        exit(0);
    } catch (Throwable $exception) {
        fwrite(STDERR, "Aguardando PostgreSQL...\n");
        exit(1);
    }
'; do
    sleep 2
done

php artisan migrate --force --no-interaction

if ! php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    exit(App\Models\User::query()->exists() ? 0 : 1);
'; then
    php artisan db:seed --force --no-interaction
fi

php artisan storage:link --force --no-interaction >/dev/null 2>&1 || true

exec php-fpm -F
