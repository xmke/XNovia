#!/usr/bin/env bash
# Disposable release check. Use a unique Compose project and ignore developer settings.
set -euo pipefail
cd "$(dirname "$0")/.."
project="xnovia-install-$BASHPID-$RANDOM-$RANDOM"
files=(-f compose.yaml)
case "${1:-}" in
    apache) front=app; export XNOVIA_DB_IMAGE=mysql:8.4 ;;
    nginx) front=web; files+=(-f compose.nginx.yaml); export XNOVIA_DB_IMAGE=mariadb:11.4 ;;
    *) echo "Usage: bash tests/fresh-install.sh apache|nginx" >&2; exit 2 ;;
esac
export COMPOSE_DISABLE_ENV_FILE=1 XNOVIA_IMAGE="$project" XNOVIA_VERSION=test
export XNOVIA_HTTP_PORT=127.0.0.1: XNOVIA_FPM_WORKERS=2
export XNOVIA_DB_HOST=db XNOVIA_DB_PORT=3306 XNOVIA_DB_NAME=realtime XNOVIA_DB_PREFIX=game_
export XNOVIA_DB_USER=realtime XNOVIA_DB_PASSWORD=local-test XNOVIA_DB_ROOT_PASSWORD=local-root
export XNOVIA_ADMIN_NAME=rtadmin XNOVIA_ADMIN_EMAIL=admin@example.invalid
export XNOVIA_ADMIN_PASSWORD=local-test-admin XNOVIA_OPEN_GAME=1 XNOVIA_CRON=0 XNOVIA_WORKER=1

compose() { docker compose -p "$project" "${files[@]}" --profile db "$@"; }
cleanup() {
    if [ "$?" -ne 0 ]; then compose logs --tail 60 || true; fi
    compose down -v --rmi local
}
trap cleanup EXIT
compose up --build -d --wait --wait-timeout 240
address=$(compose port "$front" 80)
curl -fsS --max-time 10 --retry 60 --retry-delay 2 --retry-max-time 180 --retry-connrefused \
    "http://$address/index.php?page=login" | grep -i 'type="password"' >/dev/null
app() { compose exec -T -u www-data app "$@"; }
app php install/cli.php --status
app sh -ec '
    for worker in resource queue fleet; do
        tries=0
        until test -S "cache/${worker}_worker.sock" && test -f "cache/${worker}_worker-1.heartbeat"; do
            tries=$((tries + 1))
            if [ "$tries" -ge 30 ]; then echo "$worker worker failed to start" >&2; exit 1; fi
            sleep 1
        done
    done'
app php < tests/live-resources.php
app php < tests/realtime.php
