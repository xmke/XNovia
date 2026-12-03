#!/bin/sh
# Updates a Docker Compose installation of XNovia: game code (new image) and database
# (the new container backs it up and applies the pending migrations when it starts).
#
#   docker/update.sh [version] [docker compose options...]
#
#   docker/update.sh                       published images: newest version (XNOVIA_VERSION=latest);
#                                          images built from this folder: git pull, then rebuild
#   docker/update.sh 1.2.0                 published images: that version (written to .env)
#   docker/update.sh latest -f compose.yaml -f compose.nginx.yaml --profile db
#
# Run it from the project folder (where compose.yaml and .env are). Works in sh, bash, Git Bash.
set -eu
cd "$(dirname "$0")/.."

version=""
case "${1:-}" in
    -*|"") ;;
    *) version=$1; shift ;;
esac
options="$*"
[ -n "$options" ] || options="--profile db"
compose() { docker compose $options "$@"; }

image=$(sed -n 's/^XNOVIA_IMAGE=//p' .env 2>/dev/null | tail -1)

if [ -n "$image" ]; then
    if [ -n "$version" ]; then
        if grep -q '^XNOVIA_VERSION=' .env; then
            sed -i.bak "s/^XNOVIA_VERSION=.*/XNOVIA_VERSION=$version/" .env && rm -f .env.bak
        else
            echo "XNOVIA_VERSION=$version" >> .env
        fi
    fi
    echo "[update] Pulling $image:$(sed -n 's/^XNOVIA_VERSION=//p' .env | tail -1)..."
    compose pull --ignore-buildable
else
    if [ -n "$version" ]; then
        echo "[update] A version needs the published images: set XNOVIA_IMAGE=maxkeb/xnovia in .env." >&2
        exit 1
    fi
    if [ -d .git ]; then
        echo "[update] Fetching the code..."
        git pull --ff-only
    fi
    echo "[update] Building the images of version $(cat VERSION)..."
    compose build --pull
fi

echo "[update] Restarting the containers (backup and database migrations run at start)..."
compose up -d --remove-orphans

container=$(compose ps -q app)
printf '[update] Waiting for the game'
for _ in $(seq 1 90); do
    state=$(docker inspect -f '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{end}}' "$container" 2>/dev/null || echo missing)
    case "$state" in
        "running healthy"|"running ") break ;;
        exited*|dead*|restarting*|missing)
            echo
            compose logs --tail 30 app
            echo "[update] The container stopped: see the messages above. Backups are in the backups volume." >&2
            exit 1 ;;
    esac
    printf '.'
    sleep 2
done
echo
compose logs --no-log-prefix app 2>/dev/null | grep '^\[xnovia\]' | tail -6
compose exec -T app sh -c "su -s /bin/sh www-data -c 'php install/cli.php --status'" | grep -v '^\[xnovia\] Database settings'
# The entrypoint already did it at start; checked again in the running container so that an
# update never ends with folders PHP cannot write (Health page of the administration).
if ! compose exec -T app xnovia-entrypoint --permissions; then
    echo "[update] Some folders are not writable by PHP: see the message above." >&2
    exit 1
fi
echo "[update] Done."
