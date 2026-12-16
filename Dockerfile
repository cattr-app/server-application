# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Common build environment
# ---------------------------------------------------------------------------

FROM ghcr.io/jdx/mise:2026.12.8-debian AS mise-base

USER root

ENV IMAGE_VERSION=7.0.0

ENV HOME=/opt/cattr \
    MISE_DATA_DIR=/opt/cattr/.local/share/mise \
    MISE_CONFIG_DIR=/opt/cattr/.config/mise \
    MISE_CACHE_DIR=/opt/cattr/.cache/mise \
    MISE_AUTO_INSTALL=false

RUN groupadd --gid 10000 cattr \
    && useradd --uid 10000 \
        --gid 10000 \
        --create-home \
        --home-dir /opt/cattr \
        cattr \
    && install -d -o 10000 -g 10000 \
        /opt/cattr/app \
        /opt/cattr/artifacts/bin

USER 10000:10000
WORKDIR /opt/cattr/app

COPY --chown=10000:10000 mise.toml mise.lock ./

RUN mise trust --all && mise install --locked

# ---------------------------------------------------------------------------
# Frontend
# ---------------------------------------------------------------------------

FROM mise-base AS frontend

COPY --chown=10000:10000 \
    package.json \
    pnpm-lock.yaml \
    pnpm-workspace.yaml \
    ./

COPY --chown=10000:10000 \
    resources/frontend/vendor_modules/ \
    resources/frontend/vendor_modules/

RUN mise exec -- pnpm install --frozen-lockfile

COPY --chown=10000:10000 \
    webpack.mix.js \
    .browserslistrc \
    .env.example \
    ./

COPY --chown=10000:10000 resources/frontend/ resources/frontend/
COPY --chown=10000:10000 public/ public/

ARG APP_VERSION
ARG APP_ENV=production
ARG REVERB_SCHEME=http
ARG REVERB_PORT=8081

ENV APP_VERSION=${APP_VERSION} \
    APP_ENV=${APP_ENV} \
    REVERB_APP_KEY=cattr \
    REVERB_HOST=127.0.0.1 \
    REVERB_SCHEME=${REVERB_SCHEME} \
    REVERB_PORT=${REVERB_PORT}

RUN set -eux; \
    cp .env.example .env; \
    mise exec -- pnpm prod

# ---------------------------------------------------------------------------
# Backend
# ---------------------------------------------------------------------------

FROM mise-base AS backend

RUN install -m755 \
    "$(mise which php)" \
    /opt/cattr/artifacts/bin/php

COPY --chown=10000:10000 . .

ARG APP_VERSION
ARG APP_ENV=production
ARG REVERB_SCHEME=http
ARG REVERB_PORT=8081

ENV APP_VERSION=${APP_VERSION} \
    APP_ENV=${APP_ENV} \
    REVERB_APP_KEY=cattr \
    REVERB_HOST=127.0.0.1 \
    REVERB_SCHEME=${REVERB_SCHEME} \
    REVERB_PORT=${REVERB_PORT}

RUN set -eux; \
    mise exec -- composer install \
        --no-interaction \
        --no-dev \
        --no-cache \
        --no-ansi \
        --no-autoloader; \
    mise exec -- composer dump-autoload \
        --no-interaction \
        --optimize \
        --apcu \
        --classmap-authoritative

RUN set -eux; \
    mise exec -- php artisan storage:link; \
    rm -rf \
        build \
        runtime \
        init \
        .mise \
        .env \
        .agents \
        mise.toml \
        mise.lock \
        mise.container.toml \
        mise.container.lock

# ---------------------------------------------------------------------------
# Runtime executables
# ---------------------------------------------------------------------------

FROM mise-base AS runtime-tools

COPY --chown=10000:10000 \
    mise.container.toml \
    mise.container.lock \
    ./

ENV MISE_ENV=container

RUN mise -E container install --locked

RUN set -eux; \
    for tool in caddy pebble supercronic; do \
        install -m755 \
            "$(mise which "$tool")" \
            "/opt/cattr/artifacts/bin/$tool"; \
    done

# ---------------------------------------------------------------------------
# Production runtime
# ---------------------------------------------------------------------------

FROM docker.io/library/alpine:3.25.1 AS runtime

RUN addgroup -S -g 10000 cattr \
    && adduser -S -D -H \
        -u 10000 \
        -G cattr \
        -h /opt/cattr \
        cattr \
    && mkdir -p \
        /opt/cattr/app \
        /opt/cattr/etc/php/conf.d \
        /opt/cattr/etc/pebble \
        /opt/cattr/.pebble/layers \
        /etc/caddy \
    && chmod 0750 /opt/cattr/.pebble \
        /opt/cattr/.pebble/layers \
    && chown -R 10000:10000 /opt/cattr/.pebble

# Runtime executables.
COPY --from=backend --chown=0:0 \
    /opt/cattr/artifacts/bin/php /usr/bin/php

COPY --from=runtime-tools --chown=0:0 \
    /opt/cattr/artifacts/bin/ /usr/bin/

WORKDIR /opt/cattr/app

# Backend application, dependencies and Composer-published assets.
COPY --from=backend --chown=0:0 \
    /opt/cattr/app/ /opt/cattr/app/

# Merge frontend assets into the public directory.
COPY --from=frontend --chown=0:0 \
    /opt/cattr/app/public/ /opt/cattr/app/public/

# Only Laravel's mutable directories are writable by the runtime user.
RUN chown -R 10000:10000 \
    /opt/cattr/app/bootstrap/cache \
    /opt/cattr/app/storage

# Runtime configuration.
COPY --chown=0:0 --chmod=0644 \
    runtime/supercronic/crontab \
    /opt/cattr/crontab

COPY --chown=0:0 --chmod=0644 \
    runtime/php/conf.d/99-cattr.ini \
    /opt/cattr/etc/php/conf.d/99-cattr.ini

COPY --chown=0:0 --chmod=0644 \
    runtime/caddy/Caddyfile \
    /etc/caddy/Caddyfile

COPY --chown=10000:10000 --chmod=0644 \
    init/pebble/001-cattr.yaml \
    /opt/cattr/.pebble/layers/001-cattr.yaml

COPY --chown=0:0 --chmod=0644 \
    init/pebble/002-shutdown-policy.yaml \
    /opt/cattr/etc/pebble/002-shutdown-policy.yaml

COPY --chown=0:0 --chmod=0755 \
    init/container-entrypoint.sh \
    /opt/cattr/entrypoint

    ARG APP_VERSION
    ARG APP_ENV=production
    ARG REVERB_SCHEME=http
    ARG REVERB_PORT=8081

    ENV TZ=UTC \
        IMAGE_VERSION=7.0.0 \
        HOME=/opt/cattr \
        APP_VERSION=${APP_VERSION} \
        APP_ENV=${APP_ENV} \
        REVERB_HOST=127.0.0.1 \
        REVERB_SCHEME=${REVERB_SCHEME} \
        REVERB_PORT=${REVERB_PORT} \
        DB_CONNECTION=mysql \
        DB_HOST=db \
        LOG_CHANNEL=stderr \
        PEBBLE=/opt/cattr/.pebble \
        PHP_INI_SCAN_DIR=/opt/cattr/etc/php/conf.d \
        XDG_CONFIG_HOME=/tmp/caddy/config \
        XDG_DATA_HOME=/tmp/caddy/data

    # REVERB_APP_KEY is a public identifier, not a secret.
    # trivy:ignore:DS-0031
    ENV REVERB_APP_KEY=cattr

# Validate the actual runtime as the unprivileged user.
USER 10000:10000

VOLUME ["/opt/cattr/app/storage"]

EXPOSE 8080 8081 8090

STOPSIGNAL SIGTERM

ENTRYPOINT ["/opt/cattr/entrypoint"]
CMD ["all"]
