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
| `users` | Players: one per account (`account_id`) and universe; name in the universe, staff level of the universe, current planet, options, vacation mode, ban flag, officers (`rpg_*`), officer experience (`xp_miner`, `xp_raid`, `lvl_miner`, `lvl_raid`, `rpg_points`), alliance and rank. |
| `users_tech` | One row per player (`uid`): the research levels. Created and deleted by triggers on `users`. |
| `planets` | Planets **and** moon bodies (`planet_type` 1 = planet, 3 = moon): owner, coordinates, size, temperatures, resources, production levels, building levels, ships, defenses, building queue (`b_building_id`), shipyard queue (`b_hangar_id`), jump gate cooldown. |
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
| `config` | Settings (key/value) by `universe_id`: 0 for the lobby settings shared by every universe (`Core\Config::LOBBY_SETTINGS`), the universe id for the others; cached in `cache/config-<universe>.json`. |
| `errors` | Legacy error records, viewable in *Administration → Errors*. |
| `auth_tokens` | Remember-me, password reset and email verification tokens (SHA-256 hashes). |
| `auth_attempts` | Sign-in throttling buckets. |
| `migrations` | Applied database migrations (id, date, game version). |

## Universes

Every game table (`Core\Database::UNIVERSE_TABLES`: every table above but `accounts`, `universes`,
`config`, `errors`, `auth_*` and `migrations`) has a `universe_id` column without default value.
Statements write `universe_id = {{universe}}`, which `Core\Database::query()` replaces by the
universe of the request (`Core\Universe`, chosen in the lobby and kept in the session). A statement
on a game table that does not name `universe_id` is refused before it reaches the database, and an
insert that forgets it fails (no default value), so a universe never reads or changes the rows of
another. Indexes on coordinates, times and names start with `universe_id`.

## Triggers and keys

On `users`:

| Trigger | Effect |
|---|---|
| `planets_rem_record` | Before a user is deleted, delete their planets. |
| `stats_add_record` / `stats_rem_record` | Create / delete the user's `statpoints` row. |
| `tech_add_record` / `tech_rem_record` | Create / delete the user's `users_tech` row. |

`users_tech.uid` references `users.id`.

Backups must include the triggers (`mysqldump --triggers` or `mariadb-dump --triggers`, the
default), otherwise new players get no research or statistics row.

## Element columns

Each building, research, ship and defense is a column. `includes/data/fields-alias.php` maps the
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
