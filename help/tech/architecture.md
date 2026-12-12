# Architecture

XNovia is a classic server-rendered PHP application: no JavaScript framework, no API layer, one
MySQL or MariaDB database. Every request goes through a single entry point.

## Request life cycle

```
browser ──► index.php ──► Http\Kernel::run()
                              │
                              ├─ Routes::find(?page=…)          404 when the page is unknown
                              ├─ sendHeaders()                  nosniff, SAMEORIGIN, same-origin referrer
                              ├─ boot(route)
                              │    ├─ session, constants, config/config.php (installer when missing)
                              │    ├─ Csrf::requirePost()       every POST must carry the session token
                              │    ├─ Config::all()             game settings (cached in cache/config-<universe>.json)
                              │    ├─ Migrator::isPending()     database older than the code: 503 page
                              │    ├─ Lobby\Account             signed-in lobby account, lobby ban
                              │    ├─ Universe of the session   Core\Universe, its settings, CurrentUser::check() (player, ban)
                              │    ├─ DueEvents → FleetProcessor / MissileImpacts   fleets and missiles that arrived
                              │    ├─ Scoreboard::refreshRanks() ranks every few minutes
                              │    └─ PlanetSelection           current planet / moon, resource update
                              └─ new <Controller>()->handle()   builds the page with LightnCandy
```

* `index.php` is the only PHP script reachable at the root. A page is `index.php?page=<name>`;
  administration pages are `index.php?page=admin/<name>`.
* `Xmke\Xnova\Http\Routes` lists every page with a `Route`:
  * `controller`: class implementing `Http\Controller::handle(): void`;
  * `identity`: `Identity::Required` (player of the universe of the session: visitors go to the
    login page, accounts without a universe to the lobby), `Account` (lobby pages: signed-in
    account, no universe), `Optional` or `None`;
  * `lobbyAdmin`: lobby administration (accounts flagged `lobby_admin`);
  * `admin`: administration layout, access restricted to staff levels;
  * `light`: skip fleet processing and planet loading (logout, small tools);
  * `loginPage`: sign-in layout without the side menu;
  * `cli`: the page may also run as `php index.php page=<name>` (used by `admin/statbuilder`).
* Addresses of the former one-script-per-page layout (`overview.php`, `admin/userlist.php`) are
  rewritten to `index.php?page=…` by `.htaccess`, so old bookmarks keep working.

## Resources: background worker

The resources are produced by one long-running process, `install/resource-worker.php`
(`Game\Planet\ResourceWorker`), not by the pages: a page, the resource bar
(`index.php?page=resources_json`) and the fleets only read them.

* The worker stores the production of each planet (per hour, energy, storage, and per second in
  `metal_rate`, `crystal_rate`, `deuterium_rate`), computed by `Game\Planet\ResourceUpdate::production()`.
  Whatever changes it (a level, a production setting, satellites, an officer, the energy
  technology, the vacation mode, an administrator's edit) adds 1 to `planets.production_dirty`
  (`ResourceUpdate::INVALIDATE`, `invalidatePlanet()`, `invalidatePlayer()`); the worker computes
  those planets again at its next tick, and every planet every 5 minutes in case a change was
  not marked. A change of the production settings or a production event is seen at the next tick.
* At each tick (1 second) the worker adds the production since `produced_at` to the planets of
  the players seen in the last 15 minutes and to the targets of the fleets arriving within
  2 minutes; every planet is credited at least every 30 seconds. `last_update` stays the activity
  time shown in the galaxy.
* Concurrency: every credit and every debit is relative (`metal = metal + ?`, `metal = metal - ?`)
  and computed by the database from the row it locks, so nothing written by the game at the same
  moment is lost. Debits check the resources in the same statement (`WHERE metal >= ?`) and the
  state they change (queue, research), so a double click pays once. The worker runs in
  READ COMMITTED with short autocommit statements (a few hundred rows), retries deadlocks and
  lock wait timeouts, and opens a lost connection again. One worker works per database (MySQL
  lock `xnovia_resource_worker_<prefix>`); others wait as standbys.
* *Administration → Health* shows whether the worker runs and its last credit.

## Queues: background worker
The building, research and shipyard queues progress in a second long-running process,
`install/queue-worker.php` (`Game\Queue\QueueWorker`). The pages only change the queues: add,
remove or cancel a building level, start or cancel a research, order ships and defenses.

* Buildings: an entry added by the player waits until the worker pays it and starts it (or drops
  it with a message when it cannot be paid); once its end time has passed the worker completes it
  (`BuildingQueue::process()`): construction level + 1, demolition level - 1 (never below 0), used
  fields, moon base fields, points, mining experience, and the production marked for the resource
  worker. A cancelled entry is refunded only when it was started (paid).
* Research: completed once its end time has passed (`ResearchQueue::complete()`); the pages read
  the running research with `ResearchQueue::status()`.
* Shipyard: ships, defenses and missiles are delivered as soon as each unit is ready
  (`Shipyard::updateQueue()`, `save(false)`: no activity written for the player).
* Concurrency: one planet per transaction, its row locked while the worker processes it; every
  write is guarded on the queue state read (`b_building_id`/`b_building`, `b_tech_id`,
  `b_hangar_id`/`b_hangar`). A page whose save finds the queue changed reads the planet again and
  makes the action again (`BuildingQueue::savePlanet($planet, $before)`, `Shipyard::$saved`).
  Levels, fields, units, resources, experience and points move by difference, so fleets, the
  resource worker and the pages never overwrite each other. Before a construction is paid, the
  worker credits the planet's resources up to now with the resource worker's statements.
* Indexes of migration 0028 let it find the due planets in one range each per tick.

## Fleets: background worker
The fleet missions and the interplanetary missiles run in a third long-running process,
`install/fleet-worker.php` (`Game\Fleet\FleetWorker`). The pages only send, recall and order
fleets (flight times, fuel and cargo are checked and stored when the fleet leaves); the worker runs
each event when its time comes (`DueEvents::find()`, `FleetProcessor`, the mission classes in
`Game\Fleet\Mission`, `MissileImpacts`): combat, loot and debris, transport and deployment
deliveries, espionage reports, colonization, recycling, moon destruction, expeditions, market
convoys and interceptions, returns.

* Concurrency: one fleet or missile per transaction, its row locked and its due time checked again
  under the lock, so a recall at the same moment either turns the fleet back first or finds the
  mission done (the recall itself is guarded on `fleet_mess = 0`). The target of a combat is
  locked for the battle (planet, ships, defenses), so the queue worker delivers its units before
  or after it. Loot, deliveries, returns and debris move by difference. Before running the due
  events, the worker credits the resources of the planets they reach up to now (resource worker
  statements), so loot and reports see the resources of the moment.

## Game state is resolved on demand
Apart from the resources, the queues and the fleets (above), time-based events are processed when
someone loads a page (the optional cron job, `install/stock-exchange.php`, only pays the stock
exchange closes on time):

* points are updated with each game event (`Game\Score\ScoreChange`), ranks are recomputed every
  five minutes and a daily snapshot keeps the previous ranks (`Game\Score\Scoreboard`).

## Directory layout

| Path | Content |
|---|---|
| `index.php` | Front controller. |
| `src/` | PHP classes, PSR-4 namespace `Xmke\Xnova\` (Composer autoload). |
| `src/Http` | `Kernel`, `Routes`, `Route`, `Identity`, `Request`, `Controller` interface. |
| `src/Controller` | One controller per page; `src/Controller/Admin` for the administration. |
| `src/Core` | `Config` (installation settings, game settings cache) and `Database` (PDO wrapper). |
| `src/Common` | Authentication, current player, language loading, planet selection. |
| `src/Game` | Game rules: element data and costs, queues, planets, fleets and missions, combat, missiles, scores, vacation mode. |
| `src/View` | HTML helpers: page layout, templates, menus, countdowns, tooltips, galaxy view. |
| `src/Security` | `Csrf` tokens. |
| `src/Admin` | Administration services (user deletion, random players, flying fleet table). |
| `src/Install` | Schema creation, versioned migrations (`Migrator`, `Migration/`), server check, settings file, first administrator. |
| `src/Version.php`, `VERSION` | Version of the code. |
| `includes/constants.php` | Universe size, staff levels, storage and queue limits. |
| `includes/data/*.php` | Game data: prices, production formulas, requirements, combat values, element types, column names. |
| `includes/vars.php` | Builds the legacy globals (`$resource`, `$pricelist`, `$reslist`, `$requeriments`, `$CombatCaps`, `$ProdGrid`) from the data files. |
| `includes/databaseinfos.php` | `CREATE TABLE` statements and default settings used by the installer. |
| `install/` | Web installer (loopback only), `cli.php` (unattended install and migrations), `backup.php`, older migration scripts. |
| `templates/OpenGame` | Handlebars templates (`*.tpl`, compiled by LightnCandy), `admin/` for the administration. |
| `language/{en,fr,it}` | UTF-8 JSON catalogs with ICU MessageFormat strings. |
| `scripts/` | Browser scripts (vanilla JavaScript, no build step). |
| `css/`, `skins/`, `images/`, `emoticones/` | Styles and images; the skin in use is the folder named by `DEFAULT_SKINPATH` (`skins/epicblue/`, see [development.md](development.md#skin)). |
| `cache/` | Compiled templates and catalogs, settings cache, values computed from the game files (`cache/compiled/`); must be writable by the web server. |
| `config/config.php` | Database settings written by the installer (denied to web clients). |

## Main building blocks

### Data and rules

* `Game\GameData` loads the files of `includes/data` once (prices, production closures,
  requirements, combat capabilities, element types, database column of each element).
* `Game\Element` holds the element and resource identifiers (`TYPE_BUILDING`, `RESOURCE_METAL`...).
* `Game\ElementCost` computes the cost of the next level of an element, `Game\TechTree` checks
  requirements, `Game\PlanetFields` computes the usable fields.
* `Game\Fleet\Navigation` computes distances, durations, speeds and fuel.
* `Game\Combat\BattleEngine` resolves battles and `Game\Combat\CombatReport` renders the report.

See [../game/README.md](../game/README.md) for the rules these classes implement.

### Views

* Templates are Handlebars files read by `View\Template::get()`, minified (`View\HtmlMinifier`) and
  compiled once by LightnCandy to a PHP closure kept in `cache/templates` (file name = hash of the
  minified source and of the compilation settings); `cache/templates/<name>.v<version>.php` maps a
  template name to its minified source and closure, rebuilt when the source file is newer (only
  checked when OPcache checks timestamps). OPcache serves both, so a page neither reads nor compiles
  a template. Define `NO_TEMPLATE_CACHE` to bypass the cache for a page (used by the
  work-in-progress `galaxy2` page); a renderer is reused by every later render of the same request. Without a
  writable folder templates are compiled on each request. Templates read names from the current
  context only (no Mustache lookup through the enclosing contexts) and say what each block does
  (`{{#if}}`, `{{#each}}`, `{{#with}}`): see [development.md](development.md#templates).
  `View\TemplateRuntime` keeps PHP's truth (`"0"` is false) and does not escape existing entities again.
* `View\Page::display()` wraps the page body with the layout (top bar, left menu) and adds the CSRF
  token to every rendered `<form>`.
* The `{{asset_v}}` value (added to the data of every template) appends a version derived from the file modification time to
  scripts and style sheets, so browsers reload them after an update.
* `Common\Language::load('<domain>')` fills `$lang` from `language/<code>/<domain>.json`.
  English supplies missing keys, including entries in nested maps. `Language::strings()` loads
  catalogs for another locale in isolation. PHP `MessageFormatter` renders named arguments and
  plurals before template rendering. Catalogs are compiled to PHP in `cache/language/<code>/<domain>.php`
  (`Common\LanguageCache`, served by OPcache) and formatters are cached within each request or CLI run. See [Translations](development.md#translations).

### Legacy globals

Controllers still read the state prepared by the kernel from globals: `$user`, `$planetrow`,
`$lang`, `$game_config`, `$resource`, `$pricelist`, `$reslist`. New code should
receive what it needs as parameters; the globals are kept to avoid rewriting every page at once.

Files migrated from the legacy code base keep PHP's coercive typing (no `strict_types`) because
they rely on numeric strings coming from the database; each such file says so in its header.
New classes use `declare(strict_types=1)`.

### Browser scripts

| Script | Role |
|---|---|
| `scripts/tooltip.js` | Tooltips (`data-tooltip` attribute and the legacy `overlib()`/`nd()` calls). |
| `scripts/countdown.js` | `xnCountdown(id, seconds, doneHtml)` for queue and fleet timers. |
| `scripts/galaxy.js` | Galaxy actions (probes, missiles) with `fetch`, token read from `data-token`. |
| `scripts/fleets.js` | Fleet pages: ship selection, speed, duration and fuel preview. |
| `scripts/cntchar.js`, `win.js`, `time.js`, `leftmenu.js` | Character counter, pop-up windows, clock, menu. |
