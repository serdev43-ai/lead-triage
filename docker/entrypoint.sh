#!/bin/sh
# Uses APP_KEY when it is set, otherwise a key generated once per installation.
set -e

if [ -z "$APP_KEY" ]; then
    if [ ! -s /state/app.key ]; then
        umask 077
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > /state/app.key.tmp
        chown www-data:www-data /state/app.key.tmp 2>/dev/null || true
        mv /state/app.key.tmp /state/app.key
    fi
    APP_KEY="$(cat /state/app.key)"
    export APP_KEY
fi

# Settings come from the environment, so they are cached at start and not at build time.
if [ "$1" = "php-fpm" ]; then
    php artisan config:cache --quiet
    php artisan route:cache --quiet
fi

exec "$@"
