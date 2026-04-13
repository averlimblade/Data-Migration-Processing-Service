#!/usr/bin/env sh
set -eu

if [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist --no-progress
fi

exec "$@"
