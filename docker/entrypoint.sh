#!/bin/sh
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "[CrediFlow] ERROR: APP_KEY is not set. Configure APP_KEY in .env before starting." >&2
    exit 1
fi

if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "[CrediFlow] Waiting for PostgreSQL at ${DB_HOST:-postgres}:${DB_PORT:-5432}..."
    until php -r '
        try {
            $dsn = sprintf(
                "pgsql:host=%s;port=%s;dbname=%s",
                getenv("DB_HOST") ?: "postgres",
                getenv("DB_PORT") ?: "5432",
                getenv("DB_DATABASE") ?: ""
            );
            new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "");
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
