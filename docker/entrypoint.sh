#!/bin/sh

set -eu

cd /var/www/html

mkdir -p var/cache var/log var/share

# The console commands below run as www-data, so the cache/log directories must
# be writable by the same user as the PHP-FPM workers.
chown -R www-data:www-data var

echo "[entrypoint] APP_ENV=${APP_ENV:-dev}"

echo "[entrypoint] waiting for the database..."
attempt=0
until su-exec www-data php docker/db-check.php wait >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "[entrypoint] database unreachable after ${attempt} attempts, giving up." >&2
        exit 1
    fi
    echo "[entrypoint]   database not ready (attempt ${attempt}/60), retrying in 2s..."
    sleep 2
done

echo "[entrypoint] running migrations..."
su-exec www-data php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

if [ "${LOAD_FIXTURES:-1}" = "1" ]; then
    users="$(su-exec www-data php docker/db-check.php count-users 2>/dev/null || echo 0)"
    if [ "$users" = "0" ]; then
        echo "[entrypoint] empty database, loading fixtures..."
        su-exec www-data php bin/console doctrine:fixtures:load --no-interaction
    else
        echo "[entrypoint] ${users} user(s) already present, fixtures skipped."
    fi
else
    echo "[entrypoint] LOAD_FIXTURES=0, fixtures skipped."
fi

echo "[entrypoint] starting: $*"
exec "$@"
