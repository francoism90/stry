#!/usr/bin/env bash
set -euo pipefail

# Unlike production, this image is built locally with the host's UID/GID
# (see the app quadlet's BuildArg=UID/GID) and the Containerfile ends as
# USER docker, not root -- so there's no renumbering or chown to do here.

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

# Xdebug only reads its mode from the environment, so pass on the one in
# /app/.env. It stays off by default.
XDEBUG_MODE="$(env_setting XDEBUG_MODE off)"
export XDEBUG_MODE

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

# Drop config, route and event caches left behind by an `optimize`, so code
# edits show up. The application cache holds data rather than build output,
# so it is kept, and compiled views already recompile when a view changes.
declare -A STALE_CACHES=(
    [config.php]=config:clear
    [routes-v7.php]=route:clear
    [events.php]=event:clear
)

for file in "${!STALE_CACHES[@]}"; do
    if [ -f "/app/bootstrap/cache/${file}" ]; then
        log "INFO" "Clearing stale ${file}..."
        ${PHP_CLI} "${STALE_CACHES[$file]}"
    fi
done

# Size the web server. Every Octane worker keeps a booted copy of the app in
# memory, and FrankenPHP's default starts two per CPU core, so start a fixed
# number instead. OCTANE_WORKERS ("auto" for FrankenPHP's default) and
# OCTANE_MAX_REQUESTS (requests a worker serves before it restarts, which
# returns memory it has grown) are read from the container environment or
# /app/.env.
if [[ "${APP_COMMAND}" == *octane:frankenphp* ]]; then
    OCTANE_WORKERS="$(env_setting OCTANE_WORKERS 2)"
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
