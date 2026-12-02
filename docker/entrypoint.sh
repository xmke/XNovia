#!/bin/sh
# Starts a container of XNovia: empties the caches left by the previous image, backs up the
# database when migrations are pending (XNOVIA_BACKUP_DIR), installs or migrates the database,
# then starts the server. Updating a container (new image, same volumes) therefore updates
# both the game code and the database.
#   XNOVIA_SKIP_INSTALL=1   start the server without touching the database
#   XNOVIA_BACKUP_DIR=dir   back up the database there before applying migrations ("" disables)
set -eu

export TZ="${TZ:-UTC}"
cd /var/www/html
as_www() { su -s /bin/sh www-data -c "$1"; }

echo "[xnovia] XNovia $(cat VERSION 2>/dev/null || echo unknown)"

# The cache volume outlives the image: templates of the previous version must not be reused.
find cache -type f \( -name '*.cache' -o -name 'config.json' \) -delete 2>/dev/null || true

if [ "${XNOVIA_SKIP_INSTALL:-0}" != "1" ]; then
    if [ -n "${XNOVIA_BACKUP_DIR:-}" ]; then
        # A volume or bind mount created before this image (or by root) hides the folder made
        # at build time: give it to www-data, which writes the backups.
        if [ "$(id -u)" = "0" ]; then
            install -d -m 0750 "$XNOVIA_BACKUP_DIR"
            chown www-data:www-data "$XNOVIA_BACKUP_DIR"
            chmod u+rwx,g+rx,o-rwx "$XNOVIA_BACKUP_DIR"
        fi
        status=0
        as_www 'php install/cli.php --status >/dev/null 2>&1' || status=$?
        if [ "$status" = "2" ]; then
            echo "[xnovia] Migrations are pending: backing up the database first."
            as_www "php -d disable_functions= install/backup.php '${XNOVIA_BACKUP_DIR}'" || {
                echo "[xnovia] Backup failed: the database was not migrated. Fix the backup or set XNOVIA_BACKUP_DIR= to skip it." >&2
                exit 1
            }
        fi
    fi
    as_www 'php install/cli.php' || {
        echo "[xnovia] Installation failed, see the messages above." >&2
        exit 1
    }
fi

# Scheduled tasks (docker/crontab: stock exchange closes). XNOVIA_CRON=0 leaves them to the
# players' pages, e.g. when another container or the host runs install/stock-exchange.php.
if [ "${XNOVIA_CRON:-1}" = "1" ] && [ "$(id -u)" = "0" ] && command -v cron >/dev/null 2>&1; then
    cron
    echo "[xnovia] Scheduled tasks started (cron)."
fi

exec "$@"
