# Installation

## 1. Get the code and its dependencies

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
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, TRIGGER, REFERENCES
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
2. **Database**: host, user, password, database name and table prefix (default `game_`). The
   installer checks the connection and writes `config/config.php`.
3. **Tables**: creates every table, the triggers, the foreign key and the default settings.
4. **Administrator**: name, email and password of the first account (staff level 3) and its home
   planet at 1:1:1.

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
