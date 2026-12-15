# Versions, migrations and releases

## Version number

The game version is the `VERSION` file at the root of the project (`MAJOR.MINOR.PATCH`), read by
`Xmke\Xnova\Version::current()`. It is shown by `php install/cli.php --status`, in
*Administration → Database migrations*, in the Docker image labels and at container start.

| Part | Increment when |
|---|---|
| MAJOR | an update needs manual work (configuration change, incompatible data) |
| MINOR | new features, usually with database migrations |
| PATCH | fixes |

You normally do not edit `VERSION` yourself: the release workflow increments it (see below).

## Database migrations

Each change of the database (new column, new table, data conversion) is a **migration**: a class in
`src/Install/Migration` applied once per database by `Xmke\Xnova\Install\Migrator`.

* Applied migrations are listed in the `migrations` table (id, date, game version).
* After migrating, the id of the newest migration and the code version are stored in the settings
  (`schema_version`, `game_version`).
* On every request the front controller compares `schema_version` with the newest migration of the
  code (no extra query, the settings are cached). If the database is behind, players get a
  "game being updated" page (HTTP 503) and administrators are sent to the migrations page.
* `Migrator::migrate()` takes a database lock (`GET_LOCK`), so two containers or two
  administrators cannot migrate at the same time.

`0001_baseline` brings any database to the schema of version 1.0.0: it creates what is missing
and applies the upgrade steps that existed before migrations (English identifiers, authentication
tables, points and ban list columns). It is safe on new, current and old databases.

`0002_english_table_names` renames `acs` to `fleet_groups` and `iraks` to `missile_attacks`
(`Install\TableRenames`, also run by the installation before tables are created, so new and old
databases never get both). When both tables exist, an empty new one is dropped and the old one
renamed; if both hold rows, the migration stops and asks to merge them by hand.

`0003_resource_floor` sets negative metal, crystal and deuterium back to 0 (planets and moons,
debris fields, fleet cargo) and adds `BEFORE INSERT/UPDATE` triggers that raise any negative value
to 0 (`Install\ResourceFloor`); the game code also stops every debit at zero.

### Applying migrations

| Where | How |
|---|---|
| Command line | `php install/cli.php` (status only: `php install/cli.php --status`, exit code 0 up to date, 2 pending, 3 empty database) |
| Browser | *Administration → Database migrations* (administrators), button *Apply the pending migrations* |
| Docker | automatic at container start, after a backup (see [docker.md](docker.md#updating)) |
| New installation | the web installer and `install/cli.php` apply every migration |

Back up the database before applying migrations outside Docker (`php install/backup.php`, see
[maintenance.md](maintenance.md#backups)).

### Writing a migration

1. Create `src/Install/Migration/M0003AddSomething.php`:

   ```php
   <?php

   declare(strict_types=1);

   namespace Xmke\Xnova\Install\Migration;

   use PDO;

   final class M0003AddSomething implements Migration
   {
       public function id(): string
       {
           return '0003_add_something';
       }

       public function description(): string
       {
           return 'Add the something column to users';
       }

       public function up(PDO $connection, string $prefix): void
       {
           $exists = $connection->prepare(
               "SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'something'"
           );
           $exists->execute([$prefix . 'users']);
           if ($exists->fetchColumn() === false) {
               $connection->exec("ALTER TABLE `{$prefix}users` ADD COLUMN `something` INT NOT NULL DEFAULT 0");
           }
       }
   }
   ```

2. Import it in `src/Install/Migrator.php` and append it to `Migrator::all()` (ids must stay in
   order and never be renamed or removed once released).
3. Leave `includes/databaseinfos.php` as it is: new installations run every migration, so the
   change reaches them through the migration.
4. Rules:
   * MySQL and MariaDB commit each `ALTER`/`CREATE` on its own: a failed migration is not rolled
     back. Check `information_schema` before each change so that running it again finishes the job.
   * Write SQL that both MySQL 8.0+ and MariaDB 10.6+ accept (see
     [database.md](database.md#mysql-and-mariadb)).
   * Keep long data conversions in batches; the game is closed to players while migrating.
   * A migration that changes points must keep them equal to a full rebuild
     (`php index.php page=admin/statbuilder`).

## Releases and Docker Hub

`.github/workflows/docker-publish.yml` publishes a release at every push to `main` (files other than
`help/`, Markdown and the licence), or when started by hand from the *Actions* tab with the part of
the version to increment (patch by default, minor or major):

1. checks PHP syntax, audits Composer dependencies and runs PHPUnit;
2. increments `VERSION` (never below the newest `vX.Y.Z` tag);
3. tests fresh installations with [both web stacks](docker.md#fresh-installation-tests) before logging in to Docker Hub;
4. builds the three images for `linux/amd64` and `linux/arm64` and pushes them to Docker Hub:

   | Image | Tags |
   |---|---|
   | Apache (default) | `maxkeb/xnovia:X.Y.Z`, `maxkeb/xnovia:X.Y`, `maxkeb/xnovia:latest` |
   | PHP-FPM | `maxkeb/xnovia:X.Y.Z-fpm`, `maxkeb/xnovia:latest-fpm` |
   | nginx | `maxkeb/xnovia:X.Y.Z-nginx`, `maxkeb/xnovia:latest-nginx` |

5. commits `VERSION` ("Release X.Y.Z [skip release]"), tags it `vX.Y.Z` and creates the GitHub
   release with generated notes.

Nothing is committed or tagged when a build fails.

### Setting it up

In the GitHub repository settings (*Secrets and variables → Actions*):

| Name | Kind | Value |
|---|---|---|
| `DOCKERHUB_USERNAME` | secret | Docker Hub account (`maxkeb`) |
| `DOCKERHUB_TOKEN` | secret | Docker Hub access token with *Read & Write* permission (Account settings → Personal access tokens) |
| `DOCKERHUB_REPOSITORY` | variable, optional | image name, default `maxkeb/xnovia` |
| `RELEASE_TOKEN` | secret, optional | token allowed to push to `main` when the branch is protected (the default token cannot bypass protection rules) |

Under *Settings → Actions → General → Workflow permissions*, allow read and write permissions.

## Updating to the lobby (migration 0004_lobby)

Migration `0004_lobby` turns the installation into universe 1 of the lobby: every player gets a
lobby account with the same id, name, password and email (a later duplicate name gets `-<id>`
appended), administrators (staff level 3) become lobby administrators, and every game table gets
`universe_id = 1`. The sign-in pages read the new tables, so apply it with `php install/cli.php`
(the Docker images do it at start) rather than from the administration page. Back up first: the
migration moves the password and email columns out of `users`.

## Split players and planets (migration 0026_split_players_and_planets)

Migration `0026_split_players_and_planets` moves the officers (`rpg_*`), account settings and
unread message counters (`mnl_*`) out of `users` into `users_rpg`, `users_settings` and
`users_mnl`, and the ships and defenses out of `planets` into `planets_ships` and
`planets_defense` (see [database.md](database.md#split-rows)). It copies every row, adds the
foreign keys and the triggers `player_rows_add` and `planet_units_add`, then drops the moved
columns: back up first, and apply it with the game closed (`php install/cli.php`). On a large
universe the column drops rebuild `users` and `planets`.

## Updating an installation

| Installation | Steps |
|---|---|
| Docker, published images | `docker/update.sh` (newest) or `docker/update.sh X.Y.Z`; see [docker.md](docker.md#updating) |
| Docker, images built from the code | `docker/update.sh` (git pull, rebuild, restart) |
| Classic server | back up, close the game, `git pull`, `composer install --no-dev`, `php install/cli.php`, clear `cache/`, reopen; see [maintenance.md](maintenance.md#updating-the-code) |
