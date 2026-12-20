# One file for development and for production.
# `dev` is what compose.yaml runs with the source mounted; `app` is the image compose.prod.yaml runs.

FROM php:8.6-fpm-alpine AS base
# PSL needs bcmath and intl, and Symfony and PHPUnit want mbstring; the official image ships none of them.
# The compilers go again once they are built.
# The ICU and Oniguruma libraries stay, because intl and mbstring link against them.
# Alpine ships ICU with English only; the full data adds Romanian and German dates.
RUN apk add --no-cache icu-libs icu-data-full oniguruma \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath intl mbstring \
    && apk del .build-deps
WORKDIR /app

FROM base AS dev
RUN apk add --no-cache git unzip \
    && mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY --from=composer:2.11 /usr/bin/composer /usr/bin/composer
# The container runs as your user, who has no home in the image.
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer

FROM dev AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-autoloader --no-scripts
COPY src ./src
RUN composer dump-autoload --no-dev --classmap-authoritative

# Debian, not Alpine: the type-aware linter ships no musl build.
# Development and this stage share one image.
FROM node:26-trixie-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
# The UX packages' JavaScript is installed from vendor/, and Tailwind reads the Twig files in src/.
COPY --from=vendor /app/vendor ./vendor
RUN npm ci --no-audit --no-fund
COPY vite.config.ts tsconfig.json ./
COPY assets ./assets
COPY src ./src
RUN npm run build

FROM base AS app
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/lares.ini"
ENV APP_ENV=prod APP_DEBUG=0
# An explicit list: what is not named here is not in the image.
COPY --from=vendor /app/vendor ./vendor
COPY bin ./bin
COPY config ./config
COPY migrations ./migrations
COPY public ./public
COPY src ./src
COPY assets/icons ./assets/icons
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/lares-entrypoint
COPY docker/console.sh /usr/local/bin/lares-console
# The container and the templates are compiled here, so the first request doesn't pay for it.
# php-fpm's workers run as www-data and may still write to the cache.
RUN APP_SECRET=build php bin/console cache:warmup && chown -R www-data:www-data var
ENTRYPOINT ["lares-entrypoint"]
CMD ["php-fpm"]
