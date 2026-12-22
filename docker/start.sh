#!/usr/bin/env bash
# Container entrypoint for Render (or any Docker host).
set -euo pipefail

cd /var/www/html
export PORT="${PORT:-8080}"

is_true() {
    case "${1:-}" in 1|true|TRUE|True|yes|on) return 0 ;; *) return 1 ;; esac
}

as_www() {
    # Files written while booting (cache, receipts) must stay writable by Apache.
    su -s /bin/bash www-data -c "$*"
}

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

as_www "php artisan storage:link --force"
as_www "php artisan config:cache"
as_www "php artisan route:cache"
as_www "php artisan view:cache"
as_www "php artisan migrate --force"

# Optional first root account, so a free instance (no shell) can be administered.
if [ -n "${ROOT_EMAIL:-}" ] && [ -n "${ROOT_PASSWORD:-}" ]; then
    as_www "php docker/create-root.php"
fi

# Demo data uses the well-known password "password". It only runs when asked for,
# only into an empty database, and the seeder itself refuses production unless
# CLINIC_DEMO_MODE and CLINIC_DEMO_IN_PRODUCTION are both true.
if is_true "${SEED_DEMO_DATA:-false}"; then
    if as_www "php docker/database-is-empty.php"; then
        echo "Seeding demo data (SEED_DEMO_DATA=true, empty database)."
        as_www "php artisan db:seed --force"
    else
        echo "SEED_DEMO_DATA=true but the database already has users; skipping the seeder."
    fi
fi

# Queued mail/notifications and the hourly scheduler run beside the web server.
if is_true "${RUN_QUEUE_WORKER:-true}"; then
    as_www "php artisan queue:work --sleep=3 --tries=3 --max-time=3600" &
fi
if is_true "${RUN_SCHEDULER:-true}"; then
    as_www "php artisan schedule:work" &
fi

echo "Starting Apache on 0.0.0.0:${PORT}"
exec apache2-foreground
