#!/usr/bin/env bash
#
# Deploy DB Backup: pull the latest code, install dependencies, build assets,
# migrate, rebuild caches and restart the backup worker.
#
# Usage (as root, on the server):
#   /var/www/db-backup/deploy.sh [branch]        default branch: main
#
# Settings can be overridden with environment variables, for example:
#   APP_DIR=/srv/db-backup PHP=/usr/bin/php8.4 ./deploy.sh
#
# A backup that is running when you deploy is not interrupted: the worker
# finishes its current job before it restarts with the new code.
#
set -euo pipefail

# Everything runs inside main(), which bash reads completely before running it,
# so the script is safe even though `git pull` may replace this file mid-deploy.
main() {
    local app_dir="${APP_DIR:-/var/www/db-backup}"
    local branch="${1:-main}"
    local app_user="${APP_USER:-deploy}"
    local web_group="${WEB_GROUP:-www-data}"
    local php="${PHP:-/usr/bin/php8.5}"
    local php_fpm="${PHP_FPM_SERVICE:-php8.5-fpm}"
    local worker="${WORKER:-db-backup-worker}"

    run() { sudo -u "$app_user" -H bash -c "cd '$app_dir' && $*"; }
    step() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
    on_error() {
        printf '\n\033[1;31mDeploy FAILED - the app is still in maintenance mode.\033[0m\n'
        printf 'Fix the error and run this script again, or bring the app back with:\n'
        printf '  cd %s && sudo -u %s %s artisan up\n' "$app_dir" "$app_user" "$php"
    }

    if [ "$(id -u)" -ne 0 ]; then
        echo "Run this script as root (it reloads PHP-FPM and the worker)." >&2
        exit 1
    fi

    cd "$app_dir"

    step "Maintenance mode on"
    run "$php artisan down --retry=30" || true
    trap on_error ERR

    step "Pulling $branch"
    run "git fetch --prune origin && git checkout '$branch' && git pull --ff-only origin '$branch'"
    run "git log -1 --format='%h %s (%an, %ar)'"

    step "Composer install"
    run "composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist"

    step "Building frontend assets"
    run "npm ci --no-audit --no-fund && npm run build"

    step "Running migrations"
    [ -f database/database.sqlite ] || run "touch database/database.sqlite"
    run "$php artisan migrate --force --no-interaction"

    step "Rebuilding caches"
    run "$php artisan optimize:clear"
    run "$php artisan optimize"

    step "Fixing permissions"
    chown -R "$app_user:$web_group" storage bootstrap/cache database
    chmod -R ug+rwX storage bootstrap/cache database

    step "Reloading PHP-FPM and restarting the backup worker"
    systemctl reload "$php_fpm"
    run "$php artisan queue:restart"

    step "Maintenance mode off"
    trap - ERR
    run "$php artisan up"

    printf '\n\033[1;32mDeploy finished.\033[0m\n'
    supervisorctl status "$worker" || true
}

main "$@"
