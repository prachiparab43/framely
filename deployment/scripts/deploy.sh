#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/framely"
BRANCH="main"

echo ">>> Deploying Framely from branch '${BRANCH}'..."
cd "${APP_DIR}"

php artisan down --retry=60 || true

git fetch origin "${BRANCH}"
git reset --hard "origin/${BRANCH}"

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan storage:link || true

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

sudo chown -R www-data:www-data "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"
sudo chmod -R 775 "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"

sudo supervisorctl restart framely-worker:* || true
sudo systemctl reload php8.3-fpm
sudo nginx -t && sudo systemctl reload nginx

php artisan up
echo ">>> Deployment finished successfully."
