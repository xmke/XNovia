# Performance changelog (branch `performances`)

One entry per optimization commit, in order. Figures: reference scenario **10 universes × 5 000
players, 64 virtual users** (bench/README.md), each build measured on the same snapshot, same
limits (4 CPU web, 4 CPU database), cumulative builds (each row includes the previous ones).
Full matrix and method: [PERFORMANCES.md](PERFORMANCES.md). Raw results: `bench/results/`.

| Step | Commit | req/s | p95 ms | p99 ms | SQL/req | rows read/req | target page |
|---|---|---|---|---|---|---|---|
| baseline `main` | c39dbe5 | 358 | 392 | 915 | 12.3 | 4 940 | |
| O1 settings cache | f1c1bc6 | 369 | 414 | 1 172 | **8.5** | 4 817 | every page: −3.8 statements |
| O2 `users.account_id` | 90941c1 | 414 | 370 | 966 | 8.5 | **2 587** | lobby p50 990 → 778 ms |
| O3 population index | 8193c45 | **545** | **208** | **289** | 8.5 | 2 584 | lobby p50 778 → 117 ms, DB CPU 373 → 224 % |
| O4 ranking indexes | 319c479 | 547 | 206 | 287 | 8.5 | 2 341 | stat p50 176 → 120 ms (−32 %) |
| O5 due fleet indexes | e05924a | 546 | 207 | 288 | 8.5 | 2 228 | `DueEvents::find()` with 6 000 fleets in flight: 5.53 → 0.72 ms |
| O6 compiled templates | 6b4eb5c | **893** | **120** | **187** | 8.5 | 2 230 | every page (web CPU was the bottleneck) |
| D1 port range (deployment) | 29ad7b6 | – | – | – | – | – | removes HTTP 500 beyond ~470 req/s |
| D2 tie order (migration 0011) | see below | 892 | 121 | 185 | 8.5 | 2 230 | stat p50 92.4 → 92.4 ms (unchanged) |

## O1 — Stop clearing the settings cache on every request (`f1c1bc6`)
* **Problem.** `PlayerCleanup::run()` claimed its hourly slot with an `UPDATE config` on every
  request, and `Database::query()` cleared the settings cache after any write to `config`, even
  one that changed no row. Every request therefore deleted every `cache/config-*.json` (`glob` +
  `unlink`), and the next ones read the settings from the database and rewrote the file.
  Slow log (10×1000): 27 773 settings loads for 14 090 requests; `UPDATE config` + `SELECT 1`
  on every request.
* **Change.** Writes on `config` that change no row keep the cache; `PlayerCleanup` reads the
  cached `players_cleaned_at` first (as `Scoreboard::refreshRanks()` already does).
* **Measured.** 12.3 → 8.5 statements per request (−31 %), no more cache file churn; throughput
  +3 % (the database was saturated by scans, fixed by O2/O3).
* **Iso-functionality.** Same claims, same cleanups. Difference: the settings cache now lives until
  the application changes a row of `config`; a hand edit of the table needs the cache files to be
  deleted (as the README already said) — decision D1.

## O2 — Index the players of an account (`90941c1`, migration 0007)
* **Problem.** `Lobby\Account::players()` (`WHERE account_id = ?`, every lobby page): table scan of
  `users` (`EXPLAIN`: *Table scan on game_users*, 10 347 rows at 10×1000; MariaDB has no skip scan).
* **Change.** `user_account (account_id)`. `IndexMigration`: idempotent index migrations.
* **Measured.** Rows read per request 4 817 → 2 587 (−46 %), full-scan rows per request
  2 249 → 7; lobby p50 990 → 778 ms; +12 % throughput.

## O3 — Covering index for the lobby counts (`8193c45`, migration 0008)
* **Problem.** `Lobby\Universes::population()` groups every row of `users` by universe on every
  lobby page (13 ms and 10 000 rows per call at 10×1000, the top statement of the profile).
* **Change.** `user_population (universe_id, authlevel, onlinetime)`: the count reads only this
  narrow index.
* **Measured.** Lobby p50 778 → 117 ms (÷6.6); database CPU 373 → 224 %; throughput +32 %,
  p95 −44 %, p99 −70 %.
* **Limit.** The count still reads one index entry per player of every universe (see
  PERFORMANCES.md, *Limits*).

## O4 — Per-universe ranking indexes (`319c479`, migration 0009)
* **Problem.** Statistics pages: `ORDER BY <column> DESC LIMIT n, 100` of one universe used the
  global single-column indexes (all universes mixed) or sorted the whole universe
  (`Sort: s.total_points DESC`). The research page sorts by `tech_count`, which had no index.
* **Change.** `(universe_id, stat_type, stat_code, <column>)` for total, fleet, tech_count, build and
  defense, replacing `TOTAL`, `FLEET`, `TECH`, `BUILDS`, `DEFS` (same number of indexes to maintain).
* **Measured.** Stat page p50 176 → 120 ms (−32 %), rows read per request −9 %.
* **Iso-functionality.** Same rows on every page; the display order of players with **exactly the
  same points** may differ (decision D2): it already depended on the plan MySQL picked. Made
  explicit by D2 below (migration 0011).

## O5 — Index the due fleet lookup (`e05924a`, migration 0010)
* **Problem.** `DueEvents::find()` (every request) read every returning fleet and every fleet
  without a stay with the `(universe_id, time)` indexes.
* **Change.** `(universe_id, fleet_mess, fleet_start_time)` and
  `(universe_id, fleet_mess, fleet_mission, fleet_end_stay)`.
* **Measured.** `bench/micro-due-fleets.php`, 6 000 fleets in flight in one universe:
  5.53 → 0.72 ms per call (−87 %), 6 524 → 404 index rows read. In the load scenario (≈ 175 fleets
  per universe) rows read per request −5 %, throughput unchanged (within noise): the gain grows with
  the number of fleets in flight.

## O6 — Keep compiled Mustache templates (`6b4eb5c`)
* **Problem.** `View\Template::engine()` created Mustache without a cache: every template of every
  request was tokenized, parsed, compiled to PHP and `eval()`'d. With the database relieved, the web
  server's CPU was the bottleneck (≈ 362 % of 400 %).
* **Change.** The library's own filesystem cache (`cache/mustache`, already a dependency, no new
  code path in the templates). File names hash the source and compilation options; helpers (CSP
  nonce) are not part of them. No writable folder: compiled per request as before.
* **Measured.** 546 → 893 req/s (+64 %), p95 207 → 120 ms (−42 %), p99 288 → 187 ms.
* **Iso-functionality.** Same compiler, same output (golden master identical).

## O7 — LightnCandy instead of Mustache
* **Problem.** Even compiled, Mustache resolved every `{{name}}` through its context stack (a method
  call and a search through every enclosing context) and every section by testing the type of its value.
* **Change.** `mustache/mustache` replaced by `zordius/lightncandy` (`View\Template`): templates are
  compiled once to PHP closures in `cache/templates/` (OPcache), without `FLAG_MUSTACHE` nor
  `FLAG_MUSTACHELOOKUP`: a value is an inline array read of the current context. The templates say
  what each block does (`{{#if}}`, `{{#each}}`, `{{#with}}`) and read enclosing contexts with
  `{{../name}}` (see `help/tech/development.md#templates`). `View\TemplateRuntime` keeps PHP's truth
  (`"0"` false) and the escaping that keeps existing entities. Docker: the entrypoint empties
  `cache/templates/` at every start (after every update).
* **Measured.** Galaxy page (15 filled positions, most nested template), render only, OPcache on:
  1 360 → 947 µs per render (−30 %).
* **Iso-functionality.** Same output as Mustache for the galaxy page and for the buddy, admin menu,
  empire, stock exchange, alliance ranks, commanders and lobby templates on the same data; every
  template compiles (`TemplateTest`).

## D1 — Local port range of the web container (`29ad7b6`, deployment only)
* **Problem found by the benchmark.** Beyond ~470 requests/s, each request's new MySQL connection
  left its local port in `TIME_WAIT` for 60 s; the container's default range was exhausted after
  ~40 s and requests failed (HTTP 500 *Cannot assign requested address*): 10×5000, 16 users,
  13 398 errors (29 %) in 60 s.
* **Change.** `compose.yaml`: `net.ipv4.ip_local_port_range=1024 65535`, `net.ipv4.tcp_tw_reuse=1`
  on the game container; `help/tech/hosting.md` gives the sysctl for other servers. No code change.
* **Measured.** Same scenario: 0 errors, 908 req/s.

## D2 — Explicit order of tied ranks (migration 0011)
* **Problem found by the golden master.** With the O4 indexes, players with exactly the same points
  were listed in another order than on `main` (fleet ranking 101–200 and research ranking: 80
  answers). The order of ties was never specified: it followed the plan MySQL picked.
* **Change (decision D2, option b).** `ORDER BY <column> DESC, s.id_owner` on the statistics pages
  (players and alliances) and the lobby ranking: ties listed by lowest id first, the order `main`
  showed on every tied page of the golden master. The O4 indexes become
  `(universe_id, stat_type, stat_code, <column> DESC, id_owner)` (`stat_order_*`), so the page still
  reads its 100 rows in index order. MariaDB before 10.8 ignores `DESC` in an index and sorts the
  universe's rows, as on `main`.
* **Measured.** 10×5000, 64 users: 893 → 892 req/s, p95 120 → 121 ms, stat page p50 92.4 ms both
  (within noise). Golden master `main` vs this build: 0 different answers (was 80).

## Measured but not applied (decisions pending, see PERFORMANCES.md)
| Option | Measured (10×5000, 16 users, vs final) | Why not applied |
|---|---|---|
| D5 persistent PDO connections | 915 → 1 003 req/s (+10 %), −10 % time per request, no `TIME_WAIT` | state can survive a request (open transaction after a fatal error, `GET_LOCK`, session variables) |
| D9 emulated prepared statements | 915 → 1 088 req/s (+19 %), −19 % time per request | security choice of `Core\Database`; text protocol returns `FLOAT` columns formatted by MySQL instead of PHP: values shown could change |
| D8 lobby counts cached or kept as counters | lobby = 20 % of SQL time at 10×5000 | counts would lag behind (behaviour change) |
