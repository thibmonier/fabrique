#!/bin/sh
set -e

# Local convenience only: without a provided secret, generate an ephemeral one so
# nothing secret-looking has to be versioned. Sessions reset on container restart.
if [ -z "${APP_SECRET:-}" ]; then
    APP_SECRET="$(php -r 'echo bin2hex(random_bytes(32));')"
    export APP_SECRET
fi

if [ "${APP_ENV:-dev}" = "dev" ] && [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction
fi

exec docker-php-entrypoint "$@"
