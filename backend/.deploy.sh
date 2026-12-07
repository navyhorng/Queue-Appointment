#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

echo "==> Running database migrations..."
php artisan migrate --force

if [[ "${1:-}" == "--seed" ]]; then
  echo "==> Running database seeders..."
  php artisan db:seed --force
fi

echo "==> Publishing Filament assets..."
php artisan filament:assets

echo "==> Clearing caches (optimize:clear)..."
php artisan optimize:clear

echo "==> Done."
