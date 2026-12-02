#!/usr/bin/env bash
# Phase timings of a build under load (instrumented copy, never committed).
#   bench/profile.sh <git-ref> <scale> [concurrency=16]
# Builds xnovia-bench:prof from <ref> + bench/profile-instrument.php, runs bench/bench.sh run with
# it (label profile-<ref>), then prints the mean time per phase and per page (profile-report.php).
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
ref=$1; scale=$2; conc=${3:-16}
tmp=bench/data/prof-tree   # relative: the same folder for Git Bash and git.exe
rm -rf "$tmp"; git worktree prune
git worktree add -q --detach "$tmp" "$ref"
php bench/profile-instrument.php "$tmp"
(cd "$tmp" && git add -A && git -c user.name=bench -c user.email=bench@invalid commit -q -m "instrumented (throwaway)")
commit=$(git -C "$tmp" rev-parse HEAD)
git archive --format=tar "$commit" | docker build -q --target apache -t xnovia-bench:prof - >/dev/null
git worktree remove --force "$tmp"
label="profile-$(echo "$ref" | tr '/' '-')"
bash bench/bench.sh run "$scale" xnovia-bench:prof "$label" "$conc" | grep -v "Container\|Network\|Volume"
docker cp "${BENCH_PROJECT:-xnovia-bench}-app-1:/tmp/xnovia-prof.log" "bench/results/$label/$scale-c$conc.prof.log"
php bench/profile-report.php "bench/results/$label/$scale-c$conc.prof.log"
