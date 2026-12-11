#!/usr/bin/env bash
# Benchmark driver (run from the repository root, Docker required). See bench/README.md.
#
#   bench/bench.sh build <git-ref>                      image xnovia-bench:<ref> from that commit
#   bench/bench.sh seed <scale> <image>                 data set, e.g. scale 10x1000 (universes x players)
#   bench/bench.sh run <scale> <image> <label> [conc] [--ranks]
#                                                       restore the snapshot, run the load, save results
#
# Results: bench/results/<label>/<scale>-c<conc>[-ranks].json (+ .server.json: SQL counters, CPU, memory)
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
P=${BENCH_PROJECT:-xnovia-bench}   # another name runs a second stack (snapshots are shared)
DC="docker compose -p $P -f bench/compose.yaml"
DURATION=${DURATION:-60}
WARMUP=${WARMUP:-15}

sql() { $DC exec -T db mysql -uroot -pbenchroot -N -B xnovia -e "$1" 2>/dev/null; }

wait_app() {
    for _ in $(seq 1 180); do
        if $DC exec -T app php -r 'exit(@file_get_contents("http://127.0.0.1/index.php?page=login") === false ? 1 : 0);' -d allow_url_fopen=1 >/dev/null 2>&1; then
            return 0
        fi
        sleep 2
    done
    echo "app did not start" >&2; $DC logs app | tail -30; exit 1
}

snapshot() { # save|restore <scale>
    $DC stop db >/dev/null
    if [ "$1" = save ]; then
        docker run --rm -v ${P}_db:/from -v xnovia-bench_snap_$2:/to alpine sh -c 'rm -rf /to/* && cp -a /from/. /to/'
    else
        # docker run would create an empty volume: a missing snapshot must stop the run.
        docker volume inspect "xnovia-bench_snap_$2" >/dev/null 2>&1 || { echo "no snapshot for $2 (bench.sh seed $2 first)" >&2; exit 1; }
        docker run --rm -v xnovia-bench_snap_$2:/from -v ${P}_db:/to alpine sh -c 'rm -rf /to/* && cp -a /from/. /to/'
    fi
}

case "${1:-}" in
build)
    ref=$2
    # "worktree": the working tree as it is (uncommitted changes included), via a stash commit.
    if [ "$ref" = worktree ]; then
        untracked=$(git ls-files --others --exclude-standard -- src includes templates language scripts css)
        [ -n "$untracked" ] && { echo "untracked files would be missing from the image (git add them): $untracked" >&2; exit 1; }
        ref=$(git stash create); ref=${ref:-HEAD}
    fi
    sha=$(git rev-parse --short "$ref")
    tag="xnovia-bench:${3:-${2//\//-}-$sha}"   # optional third argument: the tag
    git archive --format=tar "$ref" | docker build -q --target apache -t "$tag" - >/dev/null
    echo "$tag"
    ;;

seed)
    scale=$2; export BENCH_IMAGE=$3
    universes=${scale%x*}; players=${scale#*x}
    mkdir -p bench/data
    $DC down -v >/dev/null 2>&1 || true
    $DC up -d db app >/dev/null
    wait_app
    $DC exec -T -u www-data app php /bench/seed.php universes --count="$universes"
    pids=()
    for u in $(seq 1 "$universes"); do
        $DC exec -T -u www-data app php /bench/seed.php players --universe="$u" --players="$players" > "bench/data/seed-$u.log" 2>&1 &
        pids+=($!)
        # At most 8 universes at a time.
        if [ ${#pids[@]} -ge 8 ]; then wait "${pids[0]}" || true; pids=("${pids[@]:1}"); fi
    done
    wait || true
    # Every universe must have its players (a failed process leaves a short universe).
    for u in $(seq 1 "$universes"); do
        grep -q "universe $u: $players players" "bench/data/seed-$u.log" || { echo "universe $u incomplete, see bench/data/seed-$u.log" >&2; exit 1; }
    done
    $DC exec -T -u www-data app php /bench/seed.php finish --sessions=300
    cp bench/data/tokens.csv "bench/data/tokens-$scale.csv"
    sql "ANALYZE TABLE game_users, game_users_rpg, game_users_settings, game_planets, game_planets_ships, game_planets_defense, game_galaxy, game_moons, game_statpoints, game_messages, game_fleets, game_alliance, game_accounts" >/dev/null
    $DC stop app >/dev/null
    snapshot save "$scale"
    echo "snapshot xnovia-bench_snap_$scale ready"
    ;;

run)
    scale=$2; export BENCH_IMAGE=$3; label=$4; conc=${5:-64}; ranks=${6:-}
    universes=${scale%x*}
    suffix=""; [ "$ranks" = "--ranks" ] && suffix="-ranks"
    [ "${BENCH_FLUSH:-2}" = 1 ] && suffix="$suffix-durable"
    out="bench/results/$label"; mkdir -p "$out"
    name="$scale-c$conc$suffix"
    $DC stop app >/dev/null 2>&1 || true
    snapshot restore "$scale"
    $DC up -d --force-recreate db app loader >/dev/null
    wait_app   # the entrypoint applies the migrations of the image
    $DC exec -T -u www-data app php /bench/prepare.php $ranks
    sql "ANALYZE TABLE game_users, game_users_rpg, game_users_settings, game_planets, game_planets_ships, game_planets_defense, game_galaxy, game_moons, game_statpoints, game_messages, game_fleets, game_alliance, game_accounts" >/dev/null
    if [ "${PROFILE:-0}" = 1 ]; then
        # Analysis only (every statement is logged, timings are not comparable): PROFILE=1 bench/bench.sh run ...
        sql "SET GLOBAL log_output='TABLE'; SET GLOBAL long_query_time=0; TRUNCATE mysql.slow_log; SET GLOBAL slow_query_log=1;"
        name="$name-profile"
    fi
    status_before=$(sql "SHOW GLOBAL STATUS WHERE Variable_name IN ('Questions','Innodb_rows_read','Innodb_rows_updated','Innodb_rows_inserted','Innodb_buffer_pool_read_requests','Innodb_buffer_pool_reads','Innodb_data_written','Handler_read_rnd_next','Select_scan','Created_tmp_disk_tables','Sort_rows','Innodb_row_lock_time','Innodb_row_lock_waits')" | tr '\t' '=' | tr '\n' ' ')
    # CPU and memory of the two server containers, sampled every 2 s during the run.
    ( end=$((SECONDS + WARMUP + DURATION + 5)); while [ $SECONDS -lt $end ]; do
        docker stats --no-stream --format '{{.Name}} {{.CPUPerc}} {{.MemUsage}} {{.BlockIO}}' ${P}-app-1 ${P}-db-1; sleep 2; done ) > "$out/$name.stats.txt" 2>/dev/null &
    sampler=$!
    $DC exec -T loader php run.php --url=http://app --concurrency="$conc" --warmup="$WARMUP" --duration="$DURATION" \
        --universes="$universes" --tokens="data/tokens-$scale.csv" --out="results/$label/$name.json"
    wait $sampler || true
    status_after=$(sql "SHOW GLOBAL STATUS WHERE Variable_name IN ('Questions','Innodb_rows_read','Innodb_rows_updated','Innodb_rows_inserted','Innodb_buffer_pool_read_requests','Innodb_buffer_pool_reads','Innodb_data_written','Handler_read_rnd_next','Select_scan','Created_tmp_disk_tables','Sort_rows','Innodb_row_lock_time','Innodb_row_lock_waits')" | tr '\t' '=' | tr '\n' ' ')
    if [ "${PROFILE:-0}" = 1 ]; then
        sql "SET GLOBAL slow_query_log=0;"
        # calls, total ms, avg ms, rows examined, rows sent, lock ms, normalized statement
        sql "SELECT COUNT(*), ROUND(SUM(CAST(query_time AS DECIMAL(12,6)))*1000,1) AS ms, ROUND(AVG(CAST(query_time AS DECIMAL(12,6)))*1000,3),
                SUM(rows_examined), SUM(rows_sent), ROUND(SUM(CAST(lock_time AS DECIMAL(12,6)))*1000,1), LEFT(d, 300)
             FROM (SELECT query_time, lock_time, rows_examined, rows_sent, STATEMENT_DIGEST_TEXT(CONVERT(sql_text USING utf8mb4)) AS d
                   FROM mysql.slow_log WHERE db = 'xnovia' AND user_host LIKE 'xnovia%'
                     AND CONVERT(sql_text USING utf8mb4) REGEXP '^[[:space:](]*(SELECT|UPDATE|INSERT|DELETE|WITH|REPLACE)') AS l
             GROUP BY d ORDER BY ms DESC LIMIT 40" > "$out/$name.digests.tsv"
    fi
    printf 'before: %s\nafter:  %s\n' "$status_before" "$status_after" > "$out/$name.status.txt"
    php bench/summarize.php "$out/$name"
    ;;

*)
    sed -n '2,10p' "$0"; exit 1 ;;
esac
