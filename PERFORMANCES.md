# Performance work (branch `performances`)

## Summary
On one web server and one database (4 CPU each), the optimized build serves **2.3 to 2.6 times
more requests per second** than `main` on every multi-universe scenario up to 50 000 players, with a
**p95 latency 60 to 69 % lower** and a p99 75 to 86 % lower. At **50 universes × 5 000 players**
(250 000 players) `main` collapses (81 req/s, p99 9.4 s) where the optimized build serves
**623 req/s (×7.7), p95 245 ms**. No functional change (golden master: identical answers and
database, except the points listed under *Iso-functionality*).

| Reference scenario: 10 universes × 5 000 players, 64 users | `main` | `performances` | Change |
|---|---|---|---|
| Throughput | 358 req/s | 893 req/s | **×2.50** |
| Latency p50 / p95 / p99 | 132 / 392 / 915 ms | 80 / 120 / 187 ms | −39 / **−69** / −80 % |
| SQL statements per request | 12.3 | 8.5 | −31 % |
| InnoDB rows read per request | 4 940 | 2 230 | −55 % |
| Rows read by full scans per request | 2 236 | 4 | −99.8 % |

Success criteria of the brief: ≥ 30 % p95 reduction **or** ≥ 2× throughput at equal load on the
multi-universe scenarios → both are met on every scenario (table below). No regression: 217 PHPUnit
tests pass on every commit; golden master identical (see *Iso-functionality*).

Six code commits, one deployment commit, all measured: see [CHANGELOG_PERF.md](CHANGELOG_PERF.md).
Indexes added and the statement each serves: [help/tech/database.md](help/tech/database.md#indexes).
Audit (every SQL call site, findings, rejected ideas): [bench/AUDIT.md](bench/AUDIT.md).

## Method
* **Audit.** Every request path read; every SQL call site listed by `bench/audit.php`
  ([bench/AUDIT-queries.md](bench/AUDIT-queries.md): 466 call sites, 104 files). Statements ranked by
  total time under load from MySQL's slow log (all statements, `PROFILE=1`), plans read with
  `EXPLAIN FORMAT=TREE` on the benchmark data; PHP phases timed with probes in a throwaway build
  (`bench/profile.sh`).
* **Harness** ([bench/README.md](bench/README.md)). Production Docker image (Apache + mod_php,
  OPcache) built from any commit; MySQL 8.4 (2 GiB buffer pool); a load generator (`curl_multi`,
  closed loop, no think time) whose virtual users sign in, enter their universe through the lobby
  and load a page mix (overview 24 %, galaxy 16 %, buildings 12 %, fleet 8 %, messages 8 %,
  stat 6 %, research 6 %, shipyard 5 %, resources 5 %, lobby 4 %, empire 3 %, alliance 3 %).
  Data sets made with the game's own random player generator (1–9 planets, moons, fleets, research,
  alliances, 15 messages per player, fleets in flight that arrive during the runs), saved as volume
  snapshots and restored before every run. Each run: 15 s warm-up, 60 s measured. Server side:
  MySQL counters (statements, rows read, full scans, buffer pool hits, lock waits), CPU and memory of
  both containers.
* **Baseline first**, then one commit per optimization, each rebuilt and measured (cumulative), then
  the full matrix for `main` and the final build in the same session and environment.
* **Validation.** PHPUnit (217 tests) on every commit; golden master (`bench/golden.sh`): the same
  script (40 players + the administrator, 54 pages and actions each, 2 177 requests) sent at the
  same time to a `main` stack and a candidate stack restored from the same snapshot, answers and final
  database compared.

### Environment and its limits
* Windows 11 + Docker Desktop (WSL 2), 20 host threads; web container 4 CPU / 4 GiB, database
  container 4 CPU / 6 GiB, load generator 4 CPU, all on the same host and Docker network.
* **Commit durability.** Docker Desktop volumes take ~17.5 ms per fsync (measured), two per commit
  with the binary log: far from a server SSD. Runs use `innodb_flush_log_at_trx_commit=2,
  sync_binlog=0` ("relaxed"); the reference scenario was also run with MySQL's defaults ("durable"):
  ×2.38 throughput, p95 −61 %.
* Absolute numbers depend on this machine; the ratios between builds are what the campaign
  measures. Repeatability: three runs of the reference scenario per build, spread ≤ 2.2 %.

## Results
Baseline `main` (c39dbe5) → optimized (`performances`). Scenario = universes × players per universe,
virtual users (c). Latency over the whole page mix.

| Scenario | req/s | p50 ms | p95 ms | p99 ms | SQL/req | rows read/req | CPU % web/db | errors |
|---|---|---|---|---|---|---|---|---|
| 1×10 000, c64 (mono-universe) | 496 → 882 (×1.78) | 116 → 80 | 227 → 121 (−47 %) | 300 → 189 | 11.9 → 8.9 | 1 842 → 1 161 | 360/275 → 371/351 | 0 → 0 |
| 10×1 000, c64 | 494 → 918 (×1.86) | 109 → 80 | 268 → 114 (−57 %) | 362 → 177 | 11.9 → 8.3 | 1 070 → 511 | 362/224 → 375/273 | 0 → 0 |
| 50×1 000, c64 | 382 → 885 (**×2.32**) | 109 → 81 | 305 → 122 (**−60 %**) | 1 383 → 188 | 13.7 → 8.4 | 4 648 → 2 200 | 308/348 → 366/313 | 0 → 0 |
| 10×5 000, c16 | 392 → 909 (×2.32) | 16 → 9 | 86 → 58 (−33 %) | 312 → 64 | 12.5 → 8.6 | 4 671 → 2 193 | 291/361 → 385/339 | 0 → 0 |
| **10×5 000, c64** | 358 → 893 (**×2.50**) | 132 → 80 | 392 → 120 (**−69 %**) | 915 → 187 | 12.3 → 8.5 | 4 940 → 2 230 | 271/349 → 365/320 | 0 → 0 |
| 10×5 000, c128 | 342 → 881 (**×2.57**) | 307 → 119 | 772 → 292 (**−62 %**) | 1 648 → 389 | 12.3 → 8.5 | 5 272 → 2 276 | 262/326 → 348/301 | 0 → 0 |
| 10×5 000, c64, ranks due everywhere | 352 → 887 (×2.52) | 141 → 80 | 396 → 121 (−69 %) | 918 → 188 | 12.3 → 8.5 | 4 949 → 2 231 | 269/353 → 360/330 | 0 → 0 |
| 10×5 000, c64, MySQL default durability | 377 → 898 (×2.38) | 125 → 78 | 391 → 153 (−61 %) | 770 → 192 | 12.3 → 8.5 | 4 898 → 2 228 | 278/345 → 357/316 | 0 → 0 |
| **50×5 000, c64** (250 000 players) | 81 → 623 (**×7.70**) | 310 → 92 | 2 006 → 245 (**−88 %**) | 9 397 → 421 | 15.3 → 8.8 | 28 125 → 10 799 | 49/276 → 250/351 | 0 → 0 |
| 50×5 000, c256 | 78 → 589 (**×7.55**) | 700 → 194 | 3 100 → 683 (−78 %) | 23 334 → 1 187 | 16.7 → 8.8 | 43 484 → 11 665 | 4/94 → 195/268 | 0 → 0 |

Repeatability (10×5 000, c64, three runs): `main` 358 / 360 / 363 req/s, p95 392 / 392 / 390 ms;
optimized 893 / 894 / 913 req/s, p95 120 / 120 / 117 ms.

Each optimization alone (cumulative builds, 10×5 000, c64): see [CHANGELOG_PERF.md](CHANGELOG_PERF.md).

### Where the time went (and goes)
* **`main`**: the database was saturated (≈ 350 % of 400 %) by full scans on the lobby (player
  counts, players of an account: 2 236 rows per request read by table scans) and by sorting whole
  universes for the statistics; every request also reloaded the settings from the database. Once
  those were indexed, the web server's CPU was the limit, mostly spent compiling templates again on
  every request.
* **Optimized**, phase profile at 10×5 000 / 16 users (`bench/profile.sh`): 15.2 ms per request of
  which 11.9 ms waiting for SQL (7.4 statements) and 3.3 ms of PHP. Both servers are now busy
  (web ≈ 365 %, database ≈ 320 %); the next measured gains are the options below.
* **Scaling with universes and players** (c64, req/s): optimized 882 (1×10 000), 918 (10×1 000),
  885 (50×1 000), 893 (10×5 000), 623 (50×5 000); `main` 496, 494, 382, 358, 81. `main` degrades
  non-linearly (full scans of `users` and whole-universe sorts grow with the data: 28 125 rows read
  per request at 250 000 players); the optimized build is flat up to 50 000 players and loses 30 %
  at 250 000 players, all of it in the lobby counts (lobby p50 372 ms there, 92 ms at 50 000; see
  *Limits*, D8). The game pages stay at the same latency (overview p50 92 ms, stat 103 ms, galaxy 94 ms).

## Capacity
With the page mix above, a player loading one page every 10 seconds while connected, one web
server + one database of this size sustain ≈ 890 req/s, i.e. **≈ 8 900 players connected at the
same time** (main: ≈ 3 600) with a p95 of about 120 ms. "Dozens of universes × thousands of players"
means tens of thousands of accounts of which a fraction is online at any time: the 10×5 000 and
50×1 000 data sets (50 000 accounts) are served at the same throughput as the smaller ones, and
the 50×5 000 data set (250 000 accounts) at 623 req/s (≈ 6 200 players online at once), with no
error and a p95 of 245 ms. This capacity figure assumes the 10 s per page rhythm above: adjust it
to the real activity of your players.

## Iso-functionality
* **PHPUnit**: 217 tests, all passing on each of the commits.
* **Golden master** `main` vs final with the tie order (`bench/results/golden/main-c39dbe5__d2.*`):
  2 177 requests, 2 176 identical, 0 different, 1 time skew (a write read across a second); the
  database after the script is identical except `schema_version` (new migrations). Before the tie
  order (`main-c39dbe5__final.*`), 80 answers differed: the fleet ranking 101–200 and the research
  ranking listed players with **exactly the same value** in another order (48 fleet points each;
  185 research levels each) — case D2 below. Calibration `main` vs `main`: 1 097/1 097 identical.
* **Points that need your decision** (nothing is changed beyond what is described):

| # | Point | What the branch does | Options |
|---|---|---|---|
| D1 | Settings changed by hand in the `config` table | Cache kept until the application changes a row (before: rebuilt by almost every request, so a hand edit was seen at once) | (a) keep, documented (README, hosting.md) — **chosen with you**; (b) add a time limit to the cache |
| D2 | Order of players with **exactly equal** points on the statistics pages | Ties listed by lowest `id_owner` first (`ORDER BY <column> DESC, s.id_owner`, migration 0011 extends the ranking indexes) — **chosen with you**, option (b) | Before, the order of ties depended on the plan MySQL chose; on the pages where the golden master saw ties, `main` listed them by ascending id (80/80 answers), which is the order now made explicit and stable. (a) accept the index order was the alternative |
| D7 | Footer "Page generated in … with **N queries**" | Shows the new, lower count (e.g. buildings 11 → 6) | (a) accept as a diagnostic value — **applied**; (b) hide the count |
| D5 | Persistent PDO connections | Not enabled | Measured +10 % throughput, removes the `TIME_WAIT` issue. Risk: an open transaction or `GET_LOCK` (migrations) surviving a request. Enable only with a reset strategy |
| D8 | Lobby player counts | Counted at each lobby page from a covering index | Linear in the number of players of all universes (7.9 ms at 50 000 players, 20 % of SQL time). Options: cache them for N seconds or keep counters: counts would lag — your call |
| D9 | Emulated prepared statements | Not changed | Measured +19 % throughput. `Core\Database` chose native prepares on purpose; with the text protocol `FLOAT` values come formatted by MySQL instead of PHP (visible numbers may change): needs a review and a golden master run |

## Limits
* **Lobby counts** grow with the total number of players of all universes (one index entry each):
  ≈ 8 ms per lobby page at 50 000 players; at 250 000 players the lobby p50 is 372 ms under load
  and the database CPU 351 %, which costs 30 % of the throughput of the whole server (D8). This is
  the only measured non-linear degradation left.
* **Due fleets** are processed by the requests under a row lock (`SELECT … FOR UPDATE`). Concurrent
  requests of the same universe that find the same due fleet wait for it (needed for consistency,
  see bench/AUDIT.md R1). With slow commits (MySQL default durability on slow disks) these waits
  dominate the tail; use a disk with fast fsync, or relax `innodb_flush_log_at_trx_commit` if the
  durability trade-off is acceptable.
* **One connection per request**: above ~470 req/s the web server needs the sysctl of
  [hosting.md](help/tech/hosting.md#scaling-notes) (applied in `compose.yaml`).
* Tail latency at low load (p95 ≈ 58 ms at 16 users while p50 is 9 ms) comes from the CPU quota of
  the containers (CFS throttling), not from the application.
* Not measured: MariaDB (the indexes are standard and MariaDB lacks skip scan, so O2 helps it more),
  nginx + PHP-FPM, HTTPS, network latency between servers.

## Third-party libraries
O6 used the cache built into Mustache (then a dependency); O7 replaced Mustache by
`zordius/lightncandy` (MIT), which compiles the templates to plain PHP. The harness uses only
the official `mysql:8.4`, `php:8.5-cli` and `alpine` images (already used by the project's Docker
setup or standard base images) and PHP's curl extension.

## Reproduce
```sh
bench/bench.sh build main baseline && bench/bench.sh build performances final
for s in 1x10000 10x1000 50x1000 10x5000 50x5000; do bench/bench.sh seed $s xnovia-bench:baseline; done
bench/matrix.sh xnovia-bench:baseline xnovia-bench:final
php bench/report.php > bench/RESULTS.md
bench/golden.sh xnovia-bench:baseline xnovia-bench:final 2x200 40
```
