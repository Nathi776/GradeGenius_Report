#!/bin/sh
set -e
cd /app

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# Optional: add the sample school once (set SEED_SAMPLE_DATA=true and SAMPLE_DATA_PASSWORD, then remove them again).
if [ "$SEED_SAMPLE_DATA" = "true" ]; then
    if [ -n "$SAMPLE_DATA_PASSWORD" ]; then
        php artisan app:seed-sample-data --force --password="$SAMPLE_DATA_PASSWORD" || echo "Sample data could not be added."
    else
        echo "SEED_SAMPLE_DATA is true but SAMPLE_DATA_PASSWORD is empty; skipping sample data."
    fi
fi

exec frankenphp-run run --config /etc/caddy/Caddyfile
