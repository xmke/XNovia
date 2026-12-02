#!/usr/bin/env bash
# Golden master: same snapshot, same script, two images; every answer and the final database compared.
#   bench/golden.sh <image-A (reference)> <image-B (candidate)> [scale=2x200] [players=40]
# Exit code 0 when no answer differs. Results: bench/results/golden/<A>__<B>.json and .db.diff
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
A=$1; B=$2; scale=${3:-2x200}; players=${4:-40}
out=bench/results/golden; mkdir -p "$out"
name="$(echo "${A#*:}__${B#*:}" | tr '/:' '--')"

for side in a b; do
    image=$A; [ $side = b ] && image=$B
    dc="docker compose -p xnovia-gold-$side -f bench/compose.yaml"
    BENCH_IMAGE=$image $dc down -v >/dev/null 2>&1 || true
    BENCH_IMAGE=$image $dc up -d db >/dev/null
    BENCH_IMAGE=$image $dc stop db >/dev/null
    docker run --rm -v xnovia-bench_snap_$scale:/from -v xnovia-gold-${side}_db:/to alpine sh -c 'rm -rf /to/* && cp -a /from/. /to/'
    BENCH_IMAGE=$image $dc up -d db app >/dev/null
done
for side in a b; do
    for _ in $(seq 1 120); do
        docker exec xnovia-gold-$side-app-1 php -d allow_url_fopen=1 -r 'exit(@file_get_contents("http://127.0.0.1/index.php?page=login") === false ? 1 : 0);' && break
        sleep 2
    done
done
# Both sides are prepared at the same second.
for side in a b; do
    docker exec -u www-data xnovia-gold-$side-app-1 sh -c 'php /bench/prepare.php && php /bench/golden-prepare.php' &
done
wait
docker rm -f xnovia-gold-loader >/dev/null 2>&1 || true
docker run -d --name xnovia-gold-loader --network xnovia-gold-a_default -v "$(pwd)/bench:/bench" -w /bench php:8.5-cli sleep infinity >/dev/null
docker network connect xnovia-gold-b_default xnovia-gold-loader
status=0
docker exec xnovia-gold-loader php golden.php --a=http://xnovia-gold-a-app-1 --b=http://xnovia-gold-b-app-1 \
    --players="$players" --tokens="data/tokens-$scale.csv" --admin=data/golden-admin.token --out="results/golden/$name.json" || status=$?
# Database after the script: every table, rows in primary key order.
for side in a b; do
    docker exec xnovia-gold-$side-db-1 sh -c 'mysqldump -uroot -pbenchroot --skip-dump-date --order-by-primary --skip-extended-insert --compact --no-create-info xnovia 2>/dev/null' \
        | grep -v "^INSERT INTO \`game_migrations\`" | sed -E "s/'172\.[0-9]+\.[0-9]+\.[0-9]+'/'<ip>'/g" > "$out/$name.$side.sql"
done
if diff -q "$out/$name.a.sql" "$out/$name.b.sql" >/dev/null; then
    echo "database: identical ($(wc -l < "$out/$name.a.sql") rows)"
    rm -f "$out/$name.db.diff"
else
    diff "$out/$name.a.sql" "$out/$name.b.sql" > "$out/$name.db.diff" || true
    echo "database: $(grep -c '^<' "$out/$name.db.diff") rows differ, see $out/$name.db.diff"
    status=1
fi
rm -f "$out/$name.a.sql" "$out/$name.b.sql"
docker rm -f xnovia-gold-loader >/dev/null
for side in a b; do BENCH_IMAGE=x docker compose -p xnovia-gold-$side -f bench/compose.yaml down -v >/dev/null 2>&1; done
exit $status
