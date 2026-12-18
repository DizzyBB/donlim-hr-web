#!/bin/bash
set -e

if [ -f package.json ] && command -v npm >/dev/null 2>&1; then
    npm ci --no-audit --no-fund
    npm run build
    rm -f public/hot
fi

php artisan filament:assets || true
php artisan storage:link --force || true
php artisan migrate --force
php artisan optimize
