#!/usr/bin/env bash
# Zero-downtime-ish deploy on the single VPS (C-OPS-1): run as the app user from the app directory.
#   cd /var/www/lolelo && ./deploy/deploy.sh [branch]
set -euo pipefail

BRANCH="${1:-main}"
cd "$(dirname "$0")/.."

echo "→ Maintenance mode"
php artisan down --retry=15 --refresh=15 || true
trap 'php artisan up' EXIT

echo "→ Code ($BRANCH)"
git fetch --prune origin
git checkout -q "$BRANCH"
git reset --hard "origin/$BRANCH"

echo "→ PHP dependencies"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "→ Assets (app + render)"
npm ci
npm run build

echo "→ Database"
php artisan migrate --force

echo "→ Caches"
php artisan optimize:clear
php artisan optimize

echo "→ Restart queue workers (Supervisor picks them up again)"
php artisan queue:restart

echo "✓ Deployed $(git rev-parse --short HEAD)"
