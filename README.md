# Welcome to XNovia!

Hi! **XNovia** is an AI-boosted fork of the open source project **XNova**, itself a clone of the original space game, OGame.

XNova is an old project that is progressively being updated and rewritten. XNovia takes this legacy codebase and pushes it further: **maintenance, modernization and development are now accelerated and assisted by AI**, with the same goal — fixing bugs, optimizing the game and making it more reliable — but faster, more consistently, and with better coverage.

The project stays open, transparent and community-driven. AI is used here as a tool to support human maintainers, not to replace them: every change remains reviewed, tested and discussed. Contributions, reviews and comments are more than welcome :)

## What AI brings to XNovia

- **Faster bug triage and fixes** — issues are analyzed, reproduced and patched more quickly.
- **Continuous modernization** — legacy code is progressively refactored toward modern PHP and safer patterns.
- **Assisted documentation** — the codebase and its history are continuously documented so knowledge isn't lost.
- **Accelerated development** — new features (alliances, galaxy view, points system…) can be prototyped and iterated on faster.
- **Consistency and quality checks** — automated review support helps catch regressions, dead code and inconsistencies.
- **Human-in-the-loop** — AI-generated changes are supervised, reviewed and validated by maintainers before merge.

## Documentation
The [`help/`](help/README.md) folder documents the project:
- [`help/game/`](help/game/README.md): the rules of the game for players (resources, buildings, research, ships, fleets, combat, alliances, officers, statistics, account, every page, with the formulas used by the code).
- [`help/tech/`](help/tech/README.md): the application for administrators and developers ([architecture](help/tech/architecture.md), [requirements](help/tech/requirements.md), [installation](help/tech/installation.md), [hosting](help/tech/hosting.md), [maintenance](help/tech/maintenance.md), [development](help/tech/development.md), [security](help/tech/security.md), [database](help/tech/database.md)).

## Prerequisites

- A server running Linux or Windows
- PHP 8.5.13 or a later PHP 8.5 patch release (with `bcmath`, `gd`, `intl`, `mbstring` and `pdo_mysql` enabled)
- MySQL 8.0+ or MariaDB 10.6+ (both are supported and tested: MySQL 8.0 and 8.4, MariaDB 10.6 and 11.4)
- Apache2 or nginx webserver
... and that's all! See [help/tech/requirements.md](help/tech/requirements.md) for the details.

## Local development/setup

To setup a local development environment follow the next steps:

1. Create database and user and grant database access rights for the user. Remind the credentials as they are needed with for the game installation
2. Install dependencies using composer by running `composer install`
3. Run a local webserver from CLI: `php -S 127.0.0.1:8000 -t .`
4. Open a webbrowser and visit `127.0.0.1:8000`
5. Follow the game installation steps
6. Login and enjoy

Production hosting (Apache, nginx, HTTPS, backups) is described in [help/tech/hosting.md](help/tech/hosting.md) and [help/tech/maintenance.md](help/tech/maintenance.md).

## Docker
The `Dockerfile` and `compose.yaml` run the game with Apache or nginx + PHP-FPM, with a bundled MySQL or MariaDB, or an existing database server:

```
cp .env.example .env                          # set the passwords and the administrator
docker compose --profile db up -d --build     # game + MySQL 8.4 on http://localhost:8080/
# MariaDB instead: set XNOVIA_DB_IMAGE=mariadb:11.4 in .env before the first start
```

Published images: `maxkeb/xnovia` on Docker Hub (`XNOVIA_IMAGE=maxkeb/xnovia` in `.env`). Update a container, code and database, with `docker/update.sh`. See [help/tech/docker.md](help/tech/docker.md) for the other setups.

## Versions
The version is in `VERSION`; database changes are versioned migrations applied by `php install/cli.php`, the administration page *Database migrations* or the Docker containers at start. Every push to `main` publishes a release to Docker Hub with an incremented version. See [help/tech/versions.md](help/tech/versions.md).

## Code structure
- `index.php` is the only script at the root: every page is `index.php?page=<name>`. `Xmke\Xnova\Http\Kernel` prepares the request (settings, session, player, due fleets, current planet) and runs the controller listed in `Xmke\Xnova\Http\Routes`.
- `src/Controller` holds the page controllers, grouped by domain with one method per page (`src/Http/Routes.php` maps each page to its controller and method; `src/Controller/Admin` for the administration); the game logic lives in the other namespaces of `src/` (Game, View, Common, Admin, Install, Security).
- `templates/OpenGame` holds the templates (Handlebars, compiled to PHP by LightnCandy), `scripts` the browser scripts and `language` the texts (en, fr, it).
- The installation settings are stored in `config/config.php`, which is not reachable from the web.
- Addresses of the former one-script-per-page layout (`overview.php`, `admin/userlist.php`...) are redirected to the front controller by `.htaccess` (Apache `mod_rewrite`).

## Upgrade an existing database to Unicode

New installations create XNovia tables with `utf8mb4` and `utf8mb4_unicode_ci`.
For an existing installation, stop web requests and scheduled jobs, then back up the database including its triggers.
From the project root, run `php install/migrate-utf8.php` to preview the changes for the tables configured in `config/config.php` (or `config.php` at the root for older installations).
Run `php install/migrate-utf8.php --apply` to convert those tables, then run the preview again to verify that nothing remains.

For an existing installation, run `php install/migrate-authentication.php` before using the updated site. PHP must support Argon2id. Existing MD5 password hashes are upgraded after a successful sign-in. Existing sessions and legacy remember-me cookies require users to sign in again. Password recovery requires working PHP mail delivery and an email address verified in the account settings. Existing addresses are unverified until the account holder completes this step.

The database identifiers are now English (for example `urlaubs_modus` became `vacation_mode` and the `lunas` table became `moons`). For an existing installation, back up the database and run `php install/migrate-english-schema.php` to preview the renames, then `php install/migrate-english-schema.php --apply`. The web installer applies the same renames automatically.

After upgrading, run `php install/query-indexes.php` to add the indexes used by the per-page queries.

The installer's upgrade mode also converts the statistics columns (points updated with each game event) and lengthens the ban list columns. Points can be rebuilt from the game state with `php index.php page=admin/statbuilder`.

Game settings are cached in `cache/config-<universe>.json` (the web server must be able to write to `cache/`). The cache is cleared whenever the application changes a row of the config table; delete the files after editing the config table by hand.

For Apache deployment, enable the project's `.htaccess` rules (Options, FileInfo and AuthConfig) or apply the same rules to the virtual host. Run the PHP development server on loopback only. Deploy HTTPS for public hosting and keep the web installer inaccessible from the internet.

The conversion uses each column's declared source encoding and may widen `TEXT` columns to preserve capacity. Review any text that was already stored with corrupted characters separately.

## Project status

**UNSTABLE** — may contain bugs, may be slow... W.I.P!

XNovia is a work in progress, and AI assistance doesn't change that: it simply makes the iteration loop faster.

## Next project steps

- Rewrite of the Galaxy view
- Rewriting of alliances
- Rewrite of the management of points and their calculation
- Strengthening AI-assisted workflows (bug triage, refactoring pipelines, documentation)
- And many more!

## Used projects

- [LightnCandy](https://github.com/zordius/lightncandy) by [zordius](https://github.com/zordius)
- OGame [classic skin](https://github.com/Caffe1neAdd1ct/ogame-origin-epic-blue) hosted by [Caffe1neAdd1ct](https://github.com/Caffe1neAdd1ct/)

**Thank you guys !**
