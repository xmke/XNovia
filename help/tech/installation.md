# Installation

## 1. Get the code and its dependencies

Enable PHP `intl` for the CLI and web server before installing the Composer dependencies.
See [Requirements](requirements.md#server).

```
git clone <repository> xnovia
cd xnovia
composer install --no-dev
```

## 2. Create the database

The same statements work on MySQL 8.0+ and MariaDB 10.6+ (`mysql` or `mariadb` client):

```sql
CREATE DATABASE xnovia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'xnovia'@'localhost' IDENTIFIED BY '<a strong password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, CREATE VIEW, SHOW VIEW, ALTER, INDEX, DROP, TRIGGER, REFERENCES
    ON xnovia.* TO 'xnovia'@'localhost';
```

## 3. Run the web installer

The installer at `install/` only answers requests coming from the server itself (`127.0.0.1` or
`::1`) and only while `config/config.php` does not exist. On a remote server, open it through an
SSH tunnel, for example `ssh -L 8080:localhost:80 server`, then browse `http://localhost:8080/install/`.

For a local setup, either use the bundled server:

```
composer serve          # php -S 127.0.0.1:8000 -t .
```

and browse `http://127.0.0.1:8000/`, or place the project in the document root of Apache
(XAMPP: `htdocs/xnovia`). The front controller redirects to `install/` while the configuration
file is missing.

The installer steps:

1. **Introduction**: choose *Install* for a new universe, or *Upgrade* (`mode=goto`) to bring an
   existing database up to date.
2. **Installation form**: host, user, password, database name and table prefix (default `game_`),
   then the name, email and password of the first account (staff level 3) and the name of its home
   planet at 1:1:1.
3. **Installation**: one request creates every table, the triggers, the foreign key and the
   default settings, then the administrator account, and writes `config/config.php` last. The form
   shows each step live in a log (`Creating table game_users ....[OK]`), including the rollback
   when a step fails; without JavaScript, the result comes as one page at the end. Behind a proxy,
   keep the response unbuffered (the installer sends `X-Accel-Buffering: no` for nginx).

The installation is all or nothing. MySQL and MariaDB commit every `CREATE` at once, so a database
transaction cannot cover it; instead the installer (`Install\Installation`):

* refuses a prefix that already has tables in the database (choose another prefix or empty the
  database), so everything it finds afterwards is its own;
* on any error, drops the tables it created (their triggers go with them) and removes
  `config/config.php`, then shows the error. Fix the cause and submit the form again: there is
  nothing to clean up by hand.

The most common error is *binary logging is enabled* (MySQL error 1419): see
[requirements.md](requirements.md) for `log_bin_trust_function_creators`.

## 4. Open the game

New universes start **closed** (`game_disable = 1`): staff can sign in, players see the closing
reason. Sign in with the administrator account, open *Administration → Settings*, review the
settings (see [maintenance.md](maintenance.md#game-settings)) and untick the closing option.

## Unattended installation

`php install/cli.php` installs or upgrades the database without the web installer, from the
`XNOVIA_DB_*` and `XNOVIA_ADMIN_*` environment variables (see [docker.md](docker.md#variables)).
The Docker images run it at every start; it can also be used in deployment scripts.

## Upgrading an existing XNova database

For an XNovia installation, updating is described in [versions.md](versions.md#updating-an-installation).
The steps below are for databases of the original XNova.

Back up first (structure, data **and triggers**), stop the web traffic, then from the project root:

| Step | Command |
|---|---|
| Unicode tables | `php install/migrate-utf8.php` (preview), then `--apply` |
| Argon2id passwords and remember-me tokens | `php install/migrate-authentication.php` |
| English identifiers (`urlaubs_modus` → `vacation_mode`, `lunas` → `moons`...) | `php install/migrate-english-schema.php` (preview), then `--apply` |
| Indexes used by the page queries | `php install/query-indexes.php` |
| Points stored per event, longer ban columns | web installer, *Upgrade* mode |
| Rebuild every player's points | `php index.php page=admin/statbuilder` |

The web installer's upgrade mode runs the renames, the authentication, points and ban list
changes automatically. Existing MD5 passwords are rehashed at the next successful sign-in; every
player must sign in again once.
