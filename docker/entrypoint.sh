#!/bin/sh
# Starts a container of XNovia: empties the caches left by the previous image, backs up the
# database when migrations are pending (XNOVIA_BACKUP_DIR), installs or migrates the database,
# then starts the server. Updating a container (new image, same volumes) therefore updates
# both the game code and the database.
#   XNOVIA_SKIP_INSTALL=1   start the server without touching the database
#   XNOVIA_BACKUP_DIR=dir   back up the database there before applying migrations ("" disables)
#   XNOVIA_WORKER=0         do not start the background workers (resources, queues, fleets) in this container
# At every start it also checks, and when run as root repairs, the permissions of the folders
# PHP writes (cache/, cache/templates/, cache/admin/, cache/language/, cache/compiled/, config/).
set -eu

export TZ="${TZ:-UTC}"
cd /var/www/html
as_www() { su -s /bin/sh www-data -c "$1"; }

echo "[xnovia] XNovia $(cat VERSION 2>/dev/null || echo unknown)"

# Folders PHP writes (see Install\FilePermissions and the Health page of the administration).
WRITABLE_DIRS="cache cache/templates cache/admin cache/language cache/compiled config"

# The cache volume (or a bind mount) outlives the image: it keeps the folders and the owners of
# the image that created it, which may lack a folder of this version or belong to root. Checked
# and repaired at every start, hence after every update.
repair_permissions() {
    for dir in $WRITABLE_DIRS; do
        [ -d "$dir" ] || install -d "$dir"
    done
    chown -R www-data:www-data $WRITABLE_DIRS
    chmod -R u+rwX,g+rwX,o-rwx $WRITABLE_DIRS
}
# Prints the folders www-data cannot write (empty when everything is fine).
unwritable_dirs() {
    for dir in $WRITABLE_DIRS; do
        if [ "$(id -u)" = "0" ]; then
            as_www "test -d '$dir' && test -w '$dir' && test -x '$dir'" || printf '%s/ ' "$dir"
        else
            { test -d "$dir" && test -w "$dir" && test -x "$dir"; } || printf '%s/ ' "$dir"
        fi
    done
}
if [ "$(id -u)" = "0" ]; then
    repair_permissions || echo "[xnovia] Could not repair the permissions of: $WRITABLE_DIRS" >&2
fi
problems=$(unwritable_dirs)
if [ -n "$problems" ]; then
    echo "[xnovia] Not writable by the PHP user: ${problems}(templates and settings are not cached). Run the container as root once, or give these folders to uid $(id -u www-data 2>/dev/null || echo 33)." >&2
else
    echo "[xnovia] Permissions checked: $WRITABLE_DIRS writable by www-data."
fi
# "xnovia-entrypoint --permissions": only this check and repair (docker/update.sh runs it in the
# running container); exit status 1 when a folder is still not writable.
if [ "${1:-}" = "--permissions" ]; then
    [ -z "$problems" ]
    exit $?
fi

# Catalogs ship with the image. Validate the runtime before clearing caches or migrating.
php -r 'if (!extension_loaded("intl")) { fwrite(STDERR, "[xnovia] PHP extension intl is required for ICU catalogs.\n"); exit(1); }'

# Caches of the previous version must not be reused: templates compiled to PHP by LightnCandy
# (cache/templates/), language catalogs compiled to PHP (cache/language/), values computed from
# the game files (cache/compiled/), all built again below, settings and the minified templates
# of older versions (*.tpl.cache). Emptied at every start, hence after every update of the
# container (a cache volume or bind mount outlives the image; compose.yaml uses a tmpfs).
find cache -type f \( -name '*.cache' -o -name 'config*.json' \) -delete 2>/dev/null || true
find cache/templates -type f \( -name '*.php' -o -name '*.tmp' \) -delete 2>/dev/null || true
# Compiled templates of the versions that used Mustache.
rm -rf cache/mustache 2>/dev/null || true
find cache/language cache/compiled -mindepth 1 -delete 2>/dev/null || true
echo "[xnovia] Caches emptied (templates, compiled templates, language catalogs, settings)."

# Templates and language catalogs of this image compiled to PHP before the first request
# (served by OPcache, which does not check timestamps in the images). Requests compile a missing
# file themselves, so a failure only costs speed.
if [ "$(id -u)" = "0" ]; then
    as_www 'php install/build-cache.php' || echo "[xnovia] Caches not fully compiled: requests will compile the rest." >&2
else
    php install/build-cache.php || echo "[xnovia] Caches not fully compiled: requests will compile the rest." >&2
fi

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

# Background workers: install/resource-worker.php adds the production of every planet in real
# time, install/queue-worker.php completes the constructions, research and shipyard units,
# install/fleet-worker.php runs the fleet missions and missiles; the pages only read and change them. Each one is restarted when it stops; output goes to the
# container logs. XNOVIA_WORKER=0 leaves them to another container or the host. Several
# containers on one database may all start them: one of each works, the others stand by.
start_worker() {
    script="$1"
    args="$2"
    (
        while :; do
            status=0
            if [ "$(id -u)" = "0" ]; then
                as_www "php install/$script $args" || status=$?
            else
                php install/$script $args || status=$?
            fi
            echo "[xnovia] $script stopped (exit $status): restarting in 5 seconds." >&2
            sleep 5
        done
    ) &
}
if [ "${XNOVIA_WORKER:-1}" = "1" ]; then
    worker_interval="${XNOVIA_WORKER_INTERVAL:-1}"
    worker_idle="${XNOVIA_WORKER_IDLE_INTERVAL:-30}"
    # Numbers only: the values end up in a shell command.
    case "$worker_interval" in ''|*[!0-9.]*) worker_interval=1 ;; esac
    case "$worker_idle" in ''|*[!0-9.]*) worker_idle=30 ;; esac
    start_worker resource-worker.php "--quiet --interval=$worker_interval --idle-interval=$worker_idle"
    start_worker queue-worker.php "--quiet --interval=$worker_interval"
    start_worker fleet-worker.php "--quiet --interval=$worker_interval"
    echo "[xnovia] Resource, queue and fleet workers started (tick $worker_interval s)."
fi

exec "$@"
