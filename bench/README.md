# Benchmark harness

Everything needed to measure the game under load and to prove that two builds behave the same.
Results and conclusions: [../PERFORMANCES.md](../PERFORMANCES.md), [../CHANGELOG_PERF.md](../CHANGELOG_PERF.md).

Requirements: Docker (Compose v2) and Git Bash (or any POSIX shell) with `php` on the host
(only for `summarize.php` and `audit.php`). Nothing touches the development database: the
stacks have their own volumes (`xnovia-bench_*`, `xnovia-gold-*`).

## Stack (`compose.yaml`)
| Service | Image | Limits | Role |
| --- | --- | --- | --- |
| `app` | the image under test (Apache + mod_php, production `Dockerfile` target `apache`, OPcache on) | 4 CPU, 4 GiB | the single web server |
| `db` | `mysql:8.4`, buffer pool 2 GiB, performance schema on | 4 CPU, 6 GiB | the single database |
| `loader` | `php:8.5-cli` | 4 CPU | load generator, same Docker network |

The same limits and database settings are used for every build, so only the code changes.
The web container gets the sysctls of `compose.yaml` (wider local port range, `tcp_tw_reuse`):
without them, every request's new MySQL connection leaves a port in `TIME_WAIT` and the default
range runs out beyond ~470 req/s (see help/tech/hosting.md).

Commit durability: Docker Desktop volumes take ~17.5 ms per fsync. The default "relaxed" profile
(`innodb_flush_log_at_trx_commit=2`, `sync_binlog=0`) removes that wait;
`BENCH_FLUSH=1 BENCH_SYNC_BINLOG=1` keeps MySQL's defaults (results suffixed `-durable`).

## Steps
```sh
bench/bench.sh build main                     # -> xnovia-bench:main-<sha>   (any ref, or "worktree")
bench/bench.sh seed 10x1000 <image>           # data set: 10 universes x 1000 players -> snapshot volume
bench/bench.sh run 10x1000 <image> <label> 64 # restore snapshot, 15 s warm-up + 60 s load, 64 virtual users
bench/bench.sh run 10x1000 <image> <label> 64 --ranks   # same, ranks due in every universe at the start
PROFILE=1 bench/bench.sh run ...              # analysis only: top statements from the slow log
bench/golden.sh <reference image> <candidate image> 2x200 40   # iso-functionality check
php bench/audit.php > bench/AUDIT-queries.md  # inventory of every SQL call site
bench/matrix.sh <baseline image> <final image> "o1 o2 ..."   # the whole campaign (hours)
php bench/report.php                          # Markdown tables of bench/results/
bench/profile.sh <ref> 10x5000 16             # mean time per phase and per page (instrumented copy)
docker exec -u www-data xnovia-bench-app-1 php /bench/micro-due-fleets.php 2000   # DueEvents with 6 000 fleets
```
`BENCH_PROJECT=<name>` runs a second stack (snapshots are shared). `bench.sh build worktree <tag>`
builds the working tree (tracked files) without committing.
`DURATION` and `WARMUP` (seconds) override the run length.

## Data sets (`seed.php`)
Built once per scale with the game's own `Admin\RandomPlayerGenerator` (profile "random": veterans,
casual players and newcomers, 1 to 9 planets, moons, fleets, defenses, research), then:
one lobby account per player, one alliance per 25 players (60 % are members), 15 messages per
player, fleets in flight (transports by 3 % of the players, attacks by 0.5 %, arriving over
15 minutes), ranks computed, remember-me tokens for 300 players per universe
(`data/tokens-<scale>.csv`). The database is then saved as a Docker volume snapshot and restored
before every run, so every build starts from exactly the same state. `prepare.php` moves the
snapshot to "now" (fleets keep their delay, so the same share arrives during every run).

## Load (`run.php`)
Closed loop without think time: each virtual user signs in with its token, enters its universe
through the lobby form (as a browser does), then loads pages drawn at random from this mix:

| Page | Share | Page | Share |
| --- | --- | --- | --- |
| overview | 24 % | fleet | 8 % |
| galaxy (random system, POST) | 16 % | messages (all) | 8 % |
| buildings | 12 % | stat (random page of 100) | 6 % |
| research | 6 % | lobby | 4 % |
| shipyard | 5 % | empire | 3 % |
| resources | 5 % | alliance | 3 % |

Virtual users are spread evenly over the universes of the scale. A response that is not a 200, or
that shows the sign-in form, counts as an error. Latency is curl's total time (server + Docker
network). Fleets that arrive during the run are processed by the requests, as in production.

## Output (`results/<label>/<scale>-c<concurrency>[-ranks]`)
* `.json`: requests, req/s, mean, p50, p95, p99, max, overall and per page; errors.
* `.server.json` (`summarize.php`): SQL statements per request, InnoDB rows read per request,
  full-scan rows per request (`Handler_read_rnd_next`), buffer pool hit rate, temporary tables on
  disk, row lock waits, MiB written, average CPU (% of one core) and peak memory of both containers.
* `.stats.txt`, `.status.txt`: raw `docker stats` samples and MySQL counters.
* `.digests.tsv` (PROFILE=1): calls, total ms, mean ms, rows examined, rows sent, lock ms, statement.

## Golden master (`golden.sh`, `golden.php`)
Two stacks restored from the same snapshot (reference image A, candidate image B). For 40 players
(both universes, all profiles) and the administrator, 54 requests each: every main page, four
random galaxy systems, three searches, and the actions building, research, shipyard order,
defense order, message sent, messages deleted, then the pages again. Each request goes to A and B
at the same time; status, redirect and body must be identical once the volatile values are
masked (CSRF tokens, CSP nonces, asset versions, container IPs, generation time in the footer).
Differences that are only a clock value one second apart (a countdown read across a second) are
reported as "skew". The SQL count in the footer is reported apart (`footer_queries`). After the
script, both databases are dumped (primary key order) and compared line by line. Attack fleets are
removed before the script because their outcome is random. Calibration `main` vs `main`:
1097/1097 identical answers, identical database.
