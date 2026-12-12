# Database

MySQL 8.0+ or MariaDB 10.6+, `utf8mb4` / `utf8mb4_unicode_ci`, InnoDB. Every table name starts with the prefix
chosen at installation (`game_` by default). In queries, `{{table}}` stands for the prefixed name
of the table passed to `Database::query($sql, '<table>', $parameters)`.

New installations get their structure from `includes/databaseinfos.php` plus the upgrade classes of
`src/Install` (`AuthenticationSchema`, `PointsSchema`, `BannedSchema`, `QueryIndexes`), all run by
`Install\Schema::install()`.

## Tables

| Table | Content |
|---|---|
| `accounts` | Lobby accounts: sign-in name, password hash, email and verified email, language, lobby administrator flag, lobby ban (`banned`, `banned_until`, `ban_reason`). |
| `universes` | Universes of the lobby: name, creation and opening dates, registration open, archive date. Their settings are `config` rows with their `universe_id`. |
| `users` | Players: one per account (`account_id`) and universe; name in the universe, staff level of the universe, current planet, vacation mode, ban flag, officer experience (`xp_miner`, `xp_raid`, `lvl_miner`, `lvl_raid`), unread messages in total (`new_message`), alliance and rank. |
| `users_tech` | One row per player (`uid`): the research levels. Created and deleted by triggers on `users`. |
| `users_rpg` | One row per player (`player_id`): officers (`rpg_*`) and dark matter (`rpg_points`). |
| `users_settings` | One row per player (`player_id`): account settings of the options page (`planet_sort`, `planet_sort_order`, `spy_probe_count`, `settings_*`). |
| `users_mnl` | One row per player (`player_id`): unread messages per type (`mnl_*`); their total stays in `users.new_message`. |
| `planets` | Planets **and** moon bodies (`planet_type` 1 = planet, 3 = moon): owner, coordinates, size, temperatures, resources, production levels, building levels, building queue (`b_building_id`), shipyard queue (`b_hangar_id`), jump gate cooldown. |
| `planets_ships` | One row per planet or moon (`planet_id`): its ships, one column per ship (solar satellites included). |
| `planets_defense` | One row per planet or moon (`planet_id`): its defenses and missiles, one column per element. |
| `moons` | Moon records shown in the galaxy (name, coordinates, diameter, temperatures, destroyed flag), linked to the planet row of type 3. |
| `galaxy` | One row per occupied position: planet id, moon id, debris field (`metal`, `crystal`). |
| `fleets` | Fleets in flight: owner, mission, ships (`fleet_array`), start and end coordinates, start/stay/end times, cargo, state (`fleet_mess` 0 outbound, 1 returning), grouped attack id. |
| `fleet_groups` | Grouped attacks (members, target, arrival time); called `acs` before migration `0002_english_table_names`. |
| `missile_attacks` | Interplanetary missiles in flight; called `iraks` before migration `0002_english_table_names`. |
| `messages` | Private messages and reports (type 0 espionage, 1 player, 2 alliance, 3 combat, 4 operations, 5 transport, 15 expedition, 97 staff, 99 construction queue). |
| `combat_reports` | Battle reports referenced by the combat messages. |
| `alliance` | Alliances: tag, name, owner, texts, ranks (serialized array), applications setting, member count, points. |
| `buddy` | Buddy requests and buddies. |
| `notes` | Personal notes. |
| `stock_accounts` | Stock exchange accounts (`Game\StockExchange`), one per planet (`planet_id`, `owner_id`): active shares (`metal`, `crystal`, `deuterium`), shares bought since the last close (`*_pending`), dividends of the last payment (`last_*`). Created by migration `0006_stock_exchange`. |
| `statpoints` | Points and ranks per player (`stat_type` 1) and per alliance (`stat_type` 2), current and previous ranks by category. Created and deleted by triggers on `users`. |
| `announcements` | Trade announcements (announcements page). |
| `banned` | Ban history: player, reason, author, start, end, email. |
| `multi`, `declared` | Shared IP declarations. |
| `config` | Settings (key/value) by `universe_id`: 0 for the lobby settings shared by every universe (`Core\Config::LOBBY_SETTINGS`), the universe id for the others; cached in `cache/config-<universe>.json`, with the universes (lobby file), production events and news (`Core\Config::UNIVERSES`, `EVENTS`, `NEWS`). |
| `errors` | Legacy error records, viewable in *Administration → Errors*. |
| `auth_tokens` | Remember-me, password reset and email verification tokens (SHA-256 hashes). |
| `auth_attempts` | Sign-in throttling buckets. |
| `migrations` | Applied database migrations (id, date, game version). |

## Universes

Every game table (`Core\Database::UNIVERSE_TABLES`: every table above but `accounts`, `universes`,
`config`, `errors`, `auth_*`, `migrations` and the five tables split from `users` and `planets`) has a
`universe_id` column without default value.
Statements write `universe_id = {{universe}}`, which `Core\Database::query()` replaces by the
universe of the request (`Core\Universe`, chosen in the lobby and kept in the session). A statement
on a game table that does not name `universe_id` is refused before it reaches the database, and an
insert that forgets it fails (no default value), so a universe never reads or changes the rows of
another. Indexes on coordinates, times and names start with `universe_id`.

`users_rpg`, `users_settings`, `users_mnl`, `planets_ships` and `planets_defense` have no
`universe_id`: their key is the id of their player or planet. A statement reads or writes them
through `users` or `planets` joined and filtered on the universe, or by an id the request has
already read with the universe filter (current player, planet locked by the same transaction).

## Split rows

The officers, settings and message counters of a player, and the ships and defenses of a planet,
are kept out of `users` and `planets` (migration `0026_split_players_and_planets`): the frequent
writes of resources, queues and online time touch short rows, and pages that do not need units or
officers read none. The columns keep their names, so a joined row is the former row:

| Need | Statement (table argument `''`) |
|---|---|
| Current player (`Common\CurrentUser`) | `users AS u` + `users_tech AS t` + `Game\Player::JOIN` (`ur`, `us`): one query, primary key lookups; the messages page alone reads `users_mnl` |
| Another player with officers (combat, production) | `Game\Player::withOfficers($id)` (`users` + `users_rpg`) |
| Planets of the player (`Game\PlayerPlanets`) | `Game\Planet\PlanetUnits::JOIN`: `planets AS p` + `planets_ships AS ps` + `planets_defense AS pd` |
| Update of resources and units | `UPDATE ' . PlanetUnits::updateTarget($columns) . ' SET ...`: only the unit tables holding a column set |

The column names of the split tables appear in no other table, so unqualified columns (`id`,
`universe_id`, `metal`, `light_fighter`...) stay valid in these joins. A multi-table `UPDATE` takes
no `LIMIT` and its row count adds the rows changed in each table: test it with `> 0` or `=== 0`.

## Triggers and keys

On `users`:

| Trigger | Effect |
|---|---|
| `planets_rem_record` | Before a user is deleted, delete their planets. |
| `stats_add_record` / `stats_rem_record` | Create / delete the user's `statpoints` row. |
| `tech_add_record` / `tech_rem_record` | Create / delete the user's `users_tech` row. |
| `player_rows_add` | Create the user's `users_rpg`, `users_settings` and `users_mnl` rows. |

On `planets`:

| Trigger | Effect |
|---|---|
| `planet_units_add` | Create the planet's `planets_ships` and `planets_defense` rows. |

`users_tech.uid` references `users.id`. `users_rpg`, `users_settings` and `users_mnl.player_id`
reference `users.id`, `planets_ships` and `planets_defense.planet_id` reference `planets.id`, all
`ON DELETE CASCADE`: deleting a player or a planet deletes these rows.

Backups must include the triggers (`mysqldump --triggers` or `mariadb-dump --triggers`, the
default), otherwise new players and planets get no research, statistics, officers, settings, ships
or defenses row.

## Element columns

Each building (`planets`), research (`users_tech`), ship (`planets_ships`), defense
(`planets_defense`) and officer (`users_rpg`) is a column. `includes/data/fields-alias.php` maps the
element identifier to its column (`1` → `metal_mine`, `202` → `small_ship_cargo`, `401` →
`missile_launcher`...). Code reaches it with `Game\GameData::columns()` or the legacy `$resource`
array and builds dynamic SQL only through `Database::identifier()`.

## Indexes

`install/query-indexes.php` (also run by the installer) adds the indexes the pages rely on:
fleets by owner and mission, by target owner and by origin, planets by owner and by coordinates,
messages by owner and type or time, statistics by owner and by alliance, plus keys on buddies,
galaxy positions, missiles, moons, notes and users. Run it again after restoring an old dump.

Migrations 0007 to 0011 (`Install\Migration\IndexMigration`) add the indexes measured in
[PERFORMANCES.md](../../PERFORMANCES.md), each for a statement that runs on every request or on a
frequent page:

| Index | Columns | Statement it serves |
|---|---|---|
| `users.user_account` | `account_id` | `Lobby\Account::players()` (every lobby page), player count of *Accounts* |
| `users.user_population` | `universe_id, authlevel, onlinetime` | `Lobby\Universes::population()` (every lobby page), read from the index alone |
| `statpoints.stat_order_total`, `_fleet`, `_tech`, `_build`, `_defs` | `universe_id, stat_type, stat_code` + `total_points`, `fleet_points`, `tech_count`, `build_points`, `defs_points` (descending) + `id_owner` | statistics pages (players and alliances) and lobby ranking: `ORDER BY ... DESC, s.id_owner LIMIT n, 100` of one universe (ties listed by lowest `id_owner` first); they replace the global `TOTAL`, `FLEET`, `TECH`, `BUILDS`, `DEFS` (migration 0009, then 0011 with the tie order). MariaDB before 10.8 ignores the descending order and sorts the universe's rows, as before |
| `fleets.fleet_due_start` | `universe_id, fleet_mess, fleet_start_time` | `Game\DueEvents::find()` (every request), outbound fleets |
| `fleets.fleet_due_stay` | `universe_id, fleet_mess, fleet_mission, fleet_end_stay` | `Game\DueEvents::find()` (every request), expeditions |

## Migrations

Schema changes are versioned migrations applied by `Install\Migrator` and recorded in the
`migrations` table; see [versions.md](versions.md#database-migrations). The older standalone
scripts remain for special cases:

| Script | What it does |
|---|---|
| `install/migrate-utf8.php [--apply]` | Converts the tables to `utf8mb4` with the right source encoding per column. |
| `install/migrate-authentication.php` | Adds the token and throttling tables, widens the password column. |
| `install/migrate-english-schema.php [--apply]` | Renames the legacy French/German identifiers to English. |
| `install/query-indexes.php` | Adds the query indexes. |
| `install/cli.php` | Applies the pending migrations (the baseline covers all of the above except the Unicode conversion). |
| Installer *Upgrade* mode | Converts an old UGamela database, then applies the migrations. |

Every step reads the current schema first and only applies what is missing.

## MySQL and MariaDB

The game runs unchanged on both servers; the same schema, queries and installers are used.

| | MySQL | MariaDB |
|---|---|---|
| Supported | 8.0 and later | 10.6 and later |
| Tested | 8.0, 8.4 | 10.6, 11.4 |
| Why this minimum | window functions (`RANK() OVER`) and `RENAME COLUMN` | `RENAME COLUMN` (10.5) and window functions; 10.5 is no longer maintained |
| Binary logging | on by default: set `log_bin_trust_function_creators = 1` or install with a `SUPER` account | off by default; same setting when it is on |
| Command-line tools | `mysql`, `mysqldump`, `mysqladmin` | `mariadb`, `mariadb-dump`, `mariadb-admin` (the `mysql*` names are missing from recent Docker images) |
| Reserved words | `system` is reserved: the code always quotes it (`` `system` ``) | not reserved |

`Install\DatabaseServer` reads `SELECT VERSION()`, tells the product apart and is used by the web
installer and `install/cli.php` to refuse unsupported servers with a clear message. When writing
SQL, stay within what both servers accept:

* no JSON path operators (`->`, `->>`), `ANY_VALUE()`, `REGEXP_LIKE()`, `INSERT ... AS alias`
  (MySQL only), nor `RETURNING`, sequences or `ADD COLUMN IF NOT EXISTS` (MariaDB only): check
  `information_schema` instead, as the `src/Install` classes do;
* always name the collation `utf8mb4_unicode_ci`: MySQL's default `utf8mb4_0900_ai_ci` does not
  exist on MariaDB before 11.4.5, and MariaDB's `utf8mb4_uca1400_ai_ci` does not exist on MySQL;
* quote identifiers that are reserved on either server (`system`, `rank`, `groups`...).

## Moving a database to another server

A dump made on MySQL can be restored on MariaDB and the other way round:

1. Dump with the triggers: `mysqldump --single-transaction --triggers --no-tablespaces -u USER -p xnovia > xnovia.sql`.
2. Triggers keep the account that created them (`DEFINER=`xnovia`@`localhost``). If that account
   does not exist on the new server, restoring works but every account creation then fails with
   "The user specified as a definer does not exist". Either create the same account, or strip the
   definers before restoring:

   ```
   sed -E 's/DEFINER=`[^`]+`@`[^`]+`//g' xnovia.sql > xnovia-portable.sql
   ```

3. If the dump mentions `utf8mb4_0900_ai_ci` (a database created with MySQL's default collation)
   and the target is MariaDB older than 11.4.5, replace it: `sed -i 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g' xnovia-portable.sql`.
4. Restore, then run `php install/cli.php` (or the web installer's upgrade mode) and
   `php index.php page=admin/statbuilder`.
