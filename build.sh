#!/usr/bin/env bash
set -e

echo "=== [1/5] Installing PHP dependencies ==="
composer install --no-dev --optimize-autoloader

echo "=== [2/5] Generating application key ==="
php artisan key:generate --force

echo "=== [3/5] Caching config ==="
php artisan config:cache
php artisan route:cache

echo "=== [4/5] Running database migrations ==="
php artisan migrate --force

echo "=== [5/5] Seeding demo data ==="
php artisan db:seed --class=DemoSeeder --force

echo "=== Build complete! ==="
