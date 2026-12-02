#!/usr/bin/env bash
# The measurement campaign of PERFORMANCES.md (several hours). Images: bench/bench.sh build <ref> <tag>.
#   bench/matrix.sh baseline-image final-image "o1 o2 o3 o4 o5"
# Every run: bench/bench.sh run <scale> <image> <label> <concurrency> [--ranks]; results in bench/results/<label>/.
set -uo pipefail
cd "${BENCH_ROOT:-$(dirname "$0")/..}"
BASE=$1; FINAL=$2; STEPS=${3:-}
run() { echo "### $(date +%T) $*"; bash bench/bench.sh run "$@" 2>&1 | grep -v "Container\|Network\|Volume\|prepare\]"; }

# 1. Each optimization alone (cumulative images), multi-universe scale.
for step in $STEPS; do run 10x5000 "xnovia-bench:$step" "$step" 64; done

# 2. Baseline and final, every scale, 64 virtual users; 10x5000 also at 16 and 128 users.
for scale in 1x10000 10x1000 50x1000 10x5000; do
    run "$scale" "$BASE" baseline 64
    run "$scale" "$FINAL" final 64
done
for conc in 16 128; do
    run 10x5000 "$BASE" baseline "$conc"
    run 10x5000 "$FINAL" final "$conc"
done

# 3. Repeatability: two more runs of the reference scenario (labels -r2, -r3).
for r in r2 r3; do
    run 10x5000 "$BASE" "baseline-$r" 64
    run 10x5000 "$FINAL" "final-$r" 64
done

# 4. Ranks due in every universe at the start of the run; MySQL default durability.
run 10x5000 "$BASE" baseline 64 --ranks
run 10x5000 "$FINAL" final 64 --ranks
BENCH_FLUSH=1 BENCH_SYNC_BINLOG=1 run 10x5000 "$BASE" baseline 64
BENCH_FLUSH=1 BENCH_SYNC_BINLOG=1 run 10x5000 "$FINAL" final 64

# 5. Largest scale: 50 universes x 5000 players.
if ! docker volume inspect xnovia-bench_snap_50x5000 >/dev/null 2>&1; then
    echo "### $(date +%T) seed 50x5000"
    bash bench/bench.sh seed 50x5000 "$BASE" 2>&1 | grep -v "Container\|Network\|Volume" | tail -3
fi
for conc in 64 256; do
    run 50x5000 "$BASE" baseline "$conc"
    run 50x5000 "$FINAL" final "$conc"
done
echo "### $(date +%T) done"
