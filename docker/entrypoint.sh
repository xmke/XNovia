#!/bin/sh
# Prepares the database (install or upgrade, first administrator) and starts the server.
# XNOVIA_SKIP_INSTALL=1 starts the server without touching the database.
set -eu

export TZ="${TZ:-UTC}"

if [ "${XNOVIA_SKIP_INSTALL:-0}" != "1" ]; then
    su -s /bin/sh www-data -c 'php /var/www/html/install/cli.php' || {
        echo "[xnovia] Installation failed, see the messages above." >&2
        exit 1
    }
fi

exec "$@"
