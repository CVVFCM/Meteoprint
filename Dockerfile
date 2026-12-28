ARG PHP_VERSION=8.5
ARG FRANKENPHP_VERSION=1.14
ARG DEBIAN_VERSION=trixie

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-builder-php${PHP_VERSION}-${DEBIAN_VERSION} AS builder

COPY --from=caddy:builder /usr/bin/xcaddy /usr/bin/xcaddy

WORKDIR /go/src/app

# Plugins are pinned: newer releases may require a more recent Go than the builder image ships.
# The Go caches are deleted in the same layer: they weighed 750 MB in the build cache.
RUN set -eux; \
    CGO_ENABLED=1 \
    XCADDY_SETCAP=1 \
    XCADDY_GO_BUILD_FLAGS="-ldflags='-w -s' -tags=nobadger,nomysql,nopgx" \
    CGO_CFLAGS=$(php-config --includes) \
    CGO_LDFLAGS="$(php-config --ldflags) $(php-config --libs)" \
    xcaddy build \
        --output /usr/local/bin/frankenphp \
        --with github.com/dunglas/frankenphp=./ \
        --with github.com/dunglas/frankenphp/caddy=./caddy/ \
        --with github.com/dunglas/caddy-cbrotli@v1.0.1 \
        --with github.com/dunglas/vulcain/caddy@v1.4.6 \
        --with github.com/darkweak/souin/plugins/caddy@v1.7.10; \
    rm -rf "$(go env GOCACHE)" "$(go env GOMODCACHE)"

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-${DEBIAN_VERSION} AS app


LABEL org.opencontainers.image.source=https://github.com/cvvfcm/meteoprint
LABEL org.opencontainers.image.licenses=GPL-3.0-or-later
LABEL org.opencontainers.image.authors="Yohan Giarelli <yohan@giarel.li>"
LABEL org.opencontainers.image.description="An application for generating pintable weather reports"

SHELL ["/bin/bash", "-euxo", "pipefail", "-c"]

ARG EXTERNAL_USER_ID

RUN set -eux; \
    install-php-extensions \
          @composer \
          apcu \
          intl \
          mbstring \
          opcache \
          pcntl \
          pdo_pgsql \
          zip \
      ; \
    sync


COPY --chown=www-data:www-data .infra/docker/php/Caddyfile /etc/caddy/Caddyfile
COPY --chown=www-data:www-data .infra/docker/php/docker-entrypoint /usr/local/bin/docker-entrypoint

COPY --from=builder /usr/local/bin/frankenphp /usr/local/bin/frankenphp

RUN chmod a+x /usr/local/bin/docker-entrypoint

RUN set -eux; \
    sed -i -r s/"(www-data:x:)([[:digit:]]+):([[:digit:]]+):"/\\1${EXTERNAL_USER_ID}:${EXTERNAL_USER_ID}:/g /etc/passwd; \
    sed -i -r s/"(www-data:x:)([[:digit:]]+):"/\\1${EXTERNAL_USER_ID}:/g /etc/group; \
    mkdir -p /var/run/php /app/var /var/www /data /config; \
    chown -R www-data:www-data /usr/local/etc/php /var/run/php /var/www /app /app/var /data /config

# The uid comes from the EXTERNAL_USER_ID build argument; the name resolves in the image.
# hadolint ignore=DL3066
USER www-data

ENV APP_ENV=prod
ENV APP_DEBUG=false

WORKDIR /app

COPY --chown=www-data:www-data composer.json composer.lock symfony.lock ./
RUN set -eux; \
    composer install --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress; \
    composer clear-cache; \
    mkdir -p var assets/vendor


COPY --chown=www-data:www-data . ./


RUN set -eux; \
    mkdir -p var/cache var/log; \
    composer install --prefer-dist --no-dev --no-progress; \
    composer dump-autoload --optimize --no-dev --classmap-authoritative; \
    php bin/console importmap:install; \
    php bin/console asset-map:compile; \
    php bin/console cache:clear; \
    php bin/console cache:warmup -eprod; \
    chmod +x bin/console; \
    sync


EXPOSE 80
EXPOSE 443
EXPOSE 443/udp

HEALTHCHECK --start-period=60s CMD ["bash", "-c", "curl -f http://localhost:2019/metrics || exit 1"]

ENTRYPOINT ["docker-entrypoint"]

CMD [ "frankenphp", "run", "--config", "/etc/caddy/Caddyfile" ]
