#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    php artisan key:generate --force --no-interaction
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "[CrediFlow] Waiting for PostgreSQL at ${DB_HOST:-postgres}:${DB_PORT:-5432}..."
    until php -r '
        try {
            $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "postgres", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "crediflow");
            new PDO($dsn, getenv("DB_USERNAME") ?: "crediflow", getenv("DB_PASSWORD") ?: "crediflow_secret");
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        sleep 2
    done

    echo "[CrediFlow] Running database migrations..."
    php artisan migrate --force --no-interaction

    TENANTS_COUNT=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\Tenant::count();
    ' 2>/dev/null || echo "0")

    if [ "$TENANTS_COUNT" = "0" ]; then
        echo "[CrediFlow] Seeding demo tenants, users, products, and microcredits..."
        php artisan db:seed --force --no-interaction
    else
        echo "[CrediFlow] Database already seeded (${TENANTS_COUNT} tenants found)."
    fi

    php artisan config:clear --no-interaction || true
    php artisan view:clear --no-interaction || true
fi

exec "$@"
