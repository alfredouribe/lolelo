#!/usr/bin/env bash
# lolelo — update the server to the latest code (C-OPS-1). Run on the VPS as the lolelo user:
#   sudo -iu lolelo /var/www/lolelo/deploy/deploy.sh [branch]   (default: main)
# Short downtime (maintenance mode) while migrating; fine for this stage.
set -euo pipefail

cd /var/www/lolelo
PHP=/usr/bin/php8.3
BRANCH="${1:-main}"

echo "==> code"
git fetch --quiet --prune origin
git checkout -q "$BRANCH"
git reset --hard "origin/$BRANCH"

echo "==> maintenance mode"
$PHP artisan down --retry=15 --refresh=15 || true
trap '$PHP artisan up' EXIT

echo "==> PHP dependencies"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --quiet

echo "==> front-end build (app + OBS widget)"
npm ci --no-audit --no-fund --silent
npm run build --silent
npm run --silent size

echo "==> database"
$PHP artisan migrate --force
$PHP artisan db:seed --class='Database\Seeders\TemplateSeeder' --force

echo "==> caches"
$PHP artisan optimize:clear >/dev/null
$PHP artisan optimize

echo "==> workers"
$PHP artisan queue:restart
# CR-011: Supervisor restarts the SSR process with the new bundle (bootstrap/ssr).
$PHP artisan inertia:stop-ssr || true

echo "==> done: $(git log --oneline -1)"
