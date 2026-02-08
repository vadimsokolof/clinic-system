#!/usr/bin/env sh
set -e

# Initialize writable Laravel directories (storage is a volume in production).
mkdir -p \
  storage/app/public \
  storage/framework/cache \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache || true

exec "$@"
