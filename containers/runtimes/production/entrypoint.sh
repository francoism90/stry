#!/usr/bin/env bash
set -euo pipefail

# Renumber the "docker" user/group to match the host's PUID/PGID, then drop
# from root down to it. The image itself is always built with UID/GID 1000;
# this is what lets one shared, prebuilt image still write correctly-owned
# files on hosts where the deploying user isn't 1000.
if [ "$(id -u)" = '0' ]; then
    PUID=${PUID:-1000}
    PGID=${PGID:-1000}

    if [ "$(id -g docker)" != "${PGID}" ]; then
        groupmod -o -g "${PGID}" docker
    fi

    if [ "$(id -u docker)" != "${PUID}" ]; then
        usermod -o -u "${PUID}" docker
    fi

    # The image's own directories follow the renumbered user, and so must
    # volumes written by anything running as root. Only when the top-level
    # directory is still owned by someone else: containers start often (the
    # scheduler runs every minute), and /cache can be large. /cache/temp and
    # /cache/temp/media are checked on their own, because the media temporary
    # files live there and a root-owned folder breaks every ffmpeg run while
    # /cache itself looks fine.
    # Skipped for /media, /import and /exports: those are host bind mounts that already
    # line up via UserNS=keep-id.
    for dir in /app/storage /app/bootstrap/cache /config /data /cache /cache/temp /cache/temp/media; do
        if [ -d "${dir}" ] && [ "$(stat -c '%u:%g' "${dir}")" != "${PUID}:${PGID}" ]; then
            chown -R docker:docker "${dir}"
        fi
    done

    exec gosu docker "$0" "$@"
fi

APP_COMMAND=${APP_COMMAND:-'/usr/bin/bash'}

log() {
    local type="$1"
    local message="$2"
    echo "[$type] $message"
}

# Read a setting from the container environment, then from /app/.env, then
# fall back to the given default
env_setting() {
    local name="$1"
    local default="$2"
    local value="${!name:-}"

    if [ -z "${value}" ]; then
        value="$(grep -E "^${name}=" /app/.env | tail -n 1 | cut -d= -f2- | tr -d "\"' " || true)"
    fi

    echo "${value:-${default}}"
}

# Set up SQLite database
if [ ! -f "/app/database/database.sqlite" ]; then
    log "INFO" "Creating SQLite database..."
    touch /app/database/database.sqlite
fi

# Set up environment configuration
if [ ! -f "/app/.env" ]; then
    log "ERROR" "Missing /app/.env. Provide a Laravel env file mounted at: /app/.env"
    exit 1
fi

log "INFO" "Loading runtime environment configuration from /app/.env..."

# PHP's memory limit (php-*.ini reads PHP_MEMORY_LIMIT, 512M by default).
# Read here so it can also be set in /app/.env; a container's own
# Environment= (Horizon and the scheduler set 4096M) comes first.
PHP_MEMORY_LIMIT="$(env_setting PHP_MEMORY_LIMIT 512M)"

if [[ ! "${PHP_MEMORY_LIMIT}" =~ ^([1-9][0-9]*[KMG]?|-1)$ ]]; then
    log "ERROR" "PHP_MEMORY_LIMIT must be a size such as 512M, or -1 for no limit."
    exit 1
fi

export PHP_MEMORY_LIMIT

# Ensure APP_KEY is provided in runtime configuration
if ! grep -q '^APP_KEY=.' /app/.env && [ -z "${APP_KEY:-}" ]; then
    GENERATED_KEY="$(${PHP_CLI} key:generate --show || true)"

    if [ -n "${GENERATED_KEY}" ]; then
        log "ERROR" "APP_KEY is missing from runtime configuration. Paste this line into app.env: APP_KEY=${GENERATED_KEY}"
    else
        log "ERROR" "APP_KEY is missing from runtime configuration and generation failed."
    fi

    exit 1
fi

# Create PWA manifest — only the web server serves manifest.json/sw.js to
# browsers, so skip this for the horizon/reverb/schedule/ssr containers
# sharing this same image and entrypoint.
if [[ "${APP_COMMAND}" == *octane:frankenphp* ]]; then
    log "INFO" "Creating PWA manifest..."
    ${PHP_CLI} pwa:generate
fi

# Ensure all caches are warmed up. Short-lived containers such as the
# scheduler set APP_OPTIMIZE=false, since they exit before it pays off.
if [ "${APP_OPTIMIZE:-true}" = "true" ]; then
    log "INFO" "Optimizing application..."
    ${PHP_CLI} optimize
fi

# Run the migrations of a new release before the web server starts, when
# APP_AUTO_UPDATE=true. Only the web server does this: the other containers
# share this image and entrypoint, and the scheduler starts every minute.
if [[ "${APP_COMMAND}" == *octane:frankenphp* ]] && { grep -q '^APP_AUTO_UPDATE=true' /app/.env || [ "${APP_AUTO_UPDATE:-false}" = "true" ]; }; then
    log "INFO" "Updating application..."
    ${PHP_CLI} app:update --no-restart --no-interaction || log "ERROR" "Updating failed. Run 'php artisan app:update' by hand."
fi

# Size the web server. Every Octane worker keeps a booted copy of the app in
# memory, and FrankenPHP's default starts two per CPU core, so start a fixed
# number instead. OCTANE_WORKERS ("auto" for FrankenPHP's default) and
# OCTANE_MAX_REQUESTS (requests a worker serves before it restarts, which
# returns memory it has grown) are read from the container environment or
# /app/.env.
if [[ "${APP_COMMAND}" == *octane:frankenphp* ]]; then
    OCTANE_WORKERS="$(env_setting OCTANE_WORKERS 4)"
    OCTANE_MAX_REQUESTS="$(env_setting OCTANE_MAX_REQUESTS 500)"

    if [[ ! "${OCTANE_WORKERS}" =~ ^([1-9][0-9]*|auto)$ ]] || [[ ! "${OCTANE_MAX_REQUESTS}" =~ ^[1-9][0-9]*$ ]]; then
        log "ERROR" "OCTANE_WORKERS must be a positive number or auto, and OCTANE_MAX_REQUESTS a positive number."
        exit 1
    fi

    APP_COMMAND+=" --workers=${OCTANE_WORKERS} --max-requests=${OCTANE_MAX_REQUESTS}"
fi

# Run the provided command
log "INFO" "Starting command..."
exec ${APP_COMMAND}
