#!/bin/bash
set -e

echo "=== [1/4] Generating Laravel app key ==="
php artisan key:generate --force

echo "=== [2/4] Caching config & routes ==="
php artisan config:cache
php artisan route:cache

echo "=== [3/4] Running database migrations ==="
php artisan migrate --force

echo "=== [4/4] Seeding demo data ==="
php artisan db:seed --class=DemoSeeder --force

echo "=== Starting Apache ==="
exec "$@"
