# Maintenance

## Administration panel

Staff accounts have an `authlevel` above 0 and see the administration menu
(`index.php?page=admin/panel`). Each page checks the minimum level itself:

| Level | Constant | Pages |
|---|---|---|
| 3 | `LEVEL_ADMIN` | settings, database migrations, variables, change password, mass message, random players, reset universe, errors, template cache |
| 2 | `LEVEL_OPERATOR` | user list, planet list, moon list, active planets, add resources, add moon, message list, declared shared IPs, unban |
| 1 | `LEVEL_MODERATOR` | overview, ban, multi-accounts, flying fleets, queue fixer, statistics rebuild |
| 0 | `LEVEL_PLAYER` | none |

A staff member can only act on accounts of a lower level. Change a level in *User list*, or in the
`users.authlevel` column.

## Game settings

*Administration → Settings* edits the `config` table. Values are cached in `cache/config-<universe>.json`;
the cache is cleared whenever the application writes to the table. It also holds the universes (lobby
file) and the production events and news of each universe, so that the pages read them without a
query; the administration clears it when it changes them. After editing these tables by hand
(`config`, `universes`, `game_events`, `news`), delete `cache/config-*.json`.

| Key | Default | Effect |
|---|---|---|
| `game_name` | XNova Legacies | Name shown in titles and messages. |
| `game_disable` / `close_reason` | 1 / text | Closes the game to players (staff can still play). |
| `game_speed` | 2500 | Build and research speed; 2500 is speed ×1, 5000 is ×2. |
| `fleet_speed` | 2500 | Fleet speed; same scale. |
| `resource_multiplier` | 1 | Production multiplier of metal, crystal and deuterium. |
| `energy_multiplier` | 1 | Energy production and consumption multiplier. |
| `metal_basic_income`, `crystal_basic_income`, `deuterium_basic_income`, `energy_basic_income` | 20, 10, 0, 0 | Free production of every planet, per hour. |
| `initial_fields` | 163 | Fields of a home planet; also scales colony sizes. |
| `fleet_debris_percentage` / `defense_debris_percentage` | 30 / 0 | Share of destroyed ships / defenses turned into debris. |
| `noobprotection`, `noobprotectiontime`, `noobprotectionmulti` | 1, 5000, 5 | Newbie protection on/off, points threshold (protected up to this many points), ratio. |
| `stat_settings` | 1000 | Resources per point. |
| `registration_captcha` | 0 | Captcha on the registration form. |
| `enable_marchand`, `enable_notes`, `enable_announces` | | Shows the merchant, notes and announcements pages. |
| `stock_enabled`, `stock_max_accounts` | 0, 3 | Stock exchange of the universe (see [../game/stock-exchange.md](../game/stock-exchange.md)) and the number of accounts per player (1 to `MAX_PLAYER_PLANETS`). Chosen in the lobby administration. |
| `stock_rate`, `stock_closed_at` | | Stock exchange: rate of the session in basis points (1 = 0.01 %) and time of the last close. Internal, do not edit. |
| `forum_url`, `link_enable` / `link_name` / `link_url` | | Links in the left menu. |
| `ban_duration` | | Default ban length proposed by the ban tool. |
| `debug` | 0 | Shows SQL statements and timings to administrators unless overridden by `XNOVIA_SQL_DEBUG`. |
| `stats_ranked_at`, `points_version`, `users_amount` | | Internal bookkeeping, do not edit. |

The full game rules that depend on these values are described in [../game/README.md](../game/README.md).

## Resource worker

The resources of the planets are produced by a background process, not by the pages:

```
php install/resource-worker.php
```

It runs until stopped (Ctrl+C, SIGTERM) and must always run (Docker: started by the container,
`XNOVIA_WORKER`; elsewhere: a systemd service, see [hosting.md](hosting.md#background-worker-required)).
Run it as the web server account: it reads and writes the settings cache. Options:

| Option | Default | Meaning |
|---|---|---|
| `--interval=<s>` | `1` | Seconds between two ticks: planets of the players seen in the last 15 minutes and targets of the fleets arriving soon. |
| `--idle-interval=<s>` | `30` | Every planet credited at least this often. |
| `--sweep=<s>` | `300` | Every production computed again this often (changes not marked). |
| `--universe=<id>` | all | One universe only. |
| `--once` | | One tick, then exit (exit code 2 when database migrations are pending). |
| `--quiet` | | Only start, stop, standby and errors. |
| `--max-runtime=<s>` | `0` | Exit after this time (for a supervisor that restarts it). |

Only one worker works per database: another one started waits as a standby. It waits as well while
database migrations are pending, and survives a database restart (it reconnects).
*Administration → Health* shows whether it runs and when it last credited the planets.

## Realtime scheduling

[Schémas et fonctionnement détaillé du temps réel](realtime-data.md)

On Linux the queue and fleet CLI processes use ReactPHP timers and Unix datagrams
(`cache/queue_worker.sock`, `cache/fleet_worker.sock`, mode 0600). Run the web process and
workers under the same account with the same local cache directory. Each worker binds after
taking its MySQL lock, processes overdue rows, then waits for the earliest deadline across
universes. Game times are in seconds. PHP writes wake the relevant process after commit.
Rollback discards notifications. Each wake reads current state, including cancellations.

A recovery pass runs at least every 30 seconds when idle. Direct SQL edits, a lost notification
or a separate container without the shared socket can therefore be delayed by up to 30 seconds
plus processing time. Use one application container for immediate notifications.
Windows retains interval polling. On Linux `--interval` applies only to the resource worker.
See [Docker test instructions](docker.md#local-realtime-test-linux-containers).

## Queue worker
The building, research and shipyard queues progress in a second background process:

```
php install/queue-worker.php
```

It completes the constructions and demolitions, pays and starts the next entries, completes the
research and delivers the ships, defenses and missiles. Same rules as the resource worker (run it
all the time, as the web server account; one per database, others stand by), and the options
`--universe`, `--once`, `--quiet` and `--max-runtime`. *Administration → Health*
shows whether it runs and the oldest construction or research it has not completed yet.

## Fleet worker
The fleet missions and the interplanetary missiles run in a third background process:

```
php install/fleet-worker.php
```

Same rules and options as the other workers. *Administration → Health* shows whether it runs and
the oldest fleet event that is due; the list of the late fleets follows.
## Stock exchange closes
Closes are paid by the first page loaded after the close time, or by the command line (all
universes, or one with `--universe=<id>`; `--quiet` prints only the closes paid):

```
php install/stock-exchange.php
```
Only closes that are due are paid, so running it again (or at the same time as players) never pays
twice. Run it as the web server account: it writes the settings cache. The Docker images run it
every 5 minutes (`docker/crontab`, `XNOVIA_CRON`). Exit code 2: database migrations pending.

## Statistics

Points are updated with every game event and ranks are recomputed every five minutes when pages
are loaded. If points look wrong (after a manual database edit, a restored backup or a rule change),
rebuild them from the game state:

```
php index.php page=admin/statbuilder
```

or use *Administration → Statistics* in the browser.

## Caches

| Cache | Clear it when | How |
|---|---|---|
| `cache/templates/` | A template was edited and the change does not show | Rebuilt automatically when the template is newer and OPcache checks timestamps; otherwise run `php install/build-cache.php` or use the template cache tool |
| `cache/config.json` | The `config` table was edited by hand | Delete the file |
| ICU translation catalogs | After a catalog edit | Reload the page or start a new CLI run. A running command uses its in-memory copy. |
| Browser cache of scripts and styles | Never needed | `{{asset_v}}` adds the file modification time to every URL |

## Backups

Back up the database **with its triggers** and the configuration file. The simplest way uses the
game's settings and writes a gzip file:

```
php install/backup.php /var/backups/xnovia     # default folder: backups/ (denied to web clients)
```

It needs `mariadb-dump` or `mysqldump` on the server (both work with MySQL and MariaDB). By hand:

```
mysqldump --single-transaction --triggers --routines -u xnovia -p xnovia > xnovia-$(date +%F).sql
# MariaDB 11+: the same options with mariadb-dump
cp config/config.php /backup/
```

Restore with `mysql -u xnovia -p xnovia < xnovia-DATE.sql` (or `mariadb`), then rebuild the points.
To restore on another server, read [database.md](database.md#moving-a-database-to-another-server) first.

## Updating the code

1. Back up the database and `config/` (`php install/backup.php`).
2. `git pull` (or extract the release), then `composer install --no-dev`.
3. Delete `cache/*.tpl.cache` and `cache/config.json`.
4. Apply the database migrations: `php install/cli.php`, or *Administration → Database migrations*.
   Until then players see a "game being updated" page. `php install/cli.php --status` lists the
   applied and pending migrations.

For the ICU transition, enable `intl` in the web and CLI PHP runtimes before switching the
release. Deploy code, catalogs, templates and scripts together. Carry local translation changes
from the old PHP arrays into the corresponding JSON catalogs, using named ICU arguments.
A clean release checkout removes tracked `.mo` files. For an in-place copy, archive your custom
translations and remove obsolete `.mo` files from the deployed tree once ported. Clear the
template cache when promoting or rolling back the release and reload PHP when OPcache
validates no timestamps. The database, stored language choices and existing messages require no
conversion for this change. To remove an installation, treat the app and its cache as
disposable and retain the database, backups and any custom JSON catalogs you want to restore.

Versions and migrations are explained in [versions.md](versions.md); Docker installations update
with `docker/update.sh` ([docker.md](docker.md#updating)).

## Common administration tasks

| Task | Where |
|---|---|
| Ban / unban a player | *Ban* / *Unban*. Bans with an end date are lifted automatically at the player's next request. |
| Give resources | *Add resources* (planet id and amounts). |
| Create a moon | *Add moon* (planet id, name, size). |
| Find multi-accounts | *Multi-accounts* lists accounts sharing an IP; *Declared IPs* lists players who declared a shared connection. |
| Fix a stuck building queue | *Queue fixer*. |
| See fleets in flight | *Flying fleets*. |
| Send a message to everybody | *Mass message*. |
| Fill a test universe | *Random players* (development only). |
| Start a new round | *Reset universe*: deletes every player, planet, fleet, message and alliance, keeps staff accounts. Back up first. |

## Logs

PHP errors are not shown to visitors (`includes/error-reporting.php`); they go to the PHP error log
(`error_log` in `php.ini`, `apache/logs/error.log` with XAMPP).
