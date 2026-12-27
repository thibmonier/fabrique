# syntax=docker/dockerfile:1
# Single image, three targets: base (runtime), dev (tooling + coverage), prod.

ARG FRANKENPHP_TAG=1.14.2-php8.6.1-trixie
ARG XDEBUG_REF=3.6.0alpha1

# ---- base: FrankenPHP + the PHP extensions Symfony, Doctrine and API Platform need
FROM dunglas/frankenphp:${FRANKENPHP_TAG} AS base
WORKDIR /app

# The base image ships none of these; mbstring, intl, pdo_pgsql and zip are compiled
# here. Opcache is already bundled. See README "Limites constatées".
RUN install-php-extensions intl mbstring pdo_pgsql zip

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint
ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# ---- xdebug-build: Xdebug is built from source because no stable release
# supports PHP 8.6 yet (3.5.3 refuses to configure on >= 8.6) and the PHP 8.6
# image has no PEAR, so install-php-extensions cannot fetch it.
FROM base AS xdebug-build
ARG XDEBUG_REF
RUN apt-get update && apt-get install -y --no-install-recommends git autoconf gcc make libtool pkg-config \
    && git clone --depth 1 --branch "${XDEBUG_REF}" https://github.com/xdebug/xdebug /usr/src/xdebug \
    && cd /usr/src/xdebug && phpize && ./configure --enable-xdebug && make -j"$(nproc)" \
    && cp modules/xdebug.so "$(php-config --extension-dir)/xdebug.so"

# ---- dev: Composer, git, unzip, and Xdebug (installed but NOT enabled by default)
FROM base AS dev
COPY --from=composer:2.11 /usr/bin/composer /usr/local/bin/composer
COPY --from=xdebug-build /usr/local/lib/php/extensions /usr/local/lib/php/extensions
# Chromium and its driver are here for Panther, which drives a real browser: it
# renders CSS, runs JavaScript and presses real keys, which BrowserKit cannot do.
# Keyboard accessibility is a Definition of Done criterion, so it needs a real
# browser to be checked at all. Chromium rather than Chrome: Google ships no
# arm64 Linux build. The dev stage only -- production carries neither.
RUN apt-get update && apt-get install -y --no-install-recommends git unzip chromium chromium-driver \
    && rm -rf /var/lib/apt/lists/*
ENV APP_ENV=dev COMPOSER_ALLOW_SUPERUSER=1 \
    PANTHER_NO_SANDBOX=1 \
    PANTHER_CHROME_BINARY=/usr/bin/chromium \
    PANTHER_CHROME_DRIVER_BINARY=/usr/bin/chromedriver

# ---- prod
FROM base AS prod
COPY --from=composer:2.11 /usr/bin/composer /usr/local/bin/composer
ENV APP_ENV=prod COMPOSER_ALLOW_SUPERUSER=1
COPY . /app
# `--no-scripts` ne declenche pas les scripts auto de Symfony : sans les deux commandes
# ci-dessous, `assets/vendor` et `public/assets` n'existent pas dans l'image et toute page
# qui charge Stimulus repond 500, alors que `/sante` repond 200 (docs/05, « L'image de
# production se suffit a elle-meme »).
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction \
    && php bin/console importmap:install \
    && php bin/console asset-map:compile \
    && rm /usr/local/bin/composer
