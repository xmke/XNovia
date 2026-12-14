# Hosting with Docker

The repository ships a `Dockerfile` and Compose files that run XNovia with **Apache** or
**nginx + PHP-FPM**, against a **bundled MySQL or MariaDB** container or an **existing MySQL/MariaDB**
server (MySQL 8.0+, MariaDB 10.6+).

| File | Role |
|---|---|
| `Dockerfile` | Three image targets: `apache` (default, PHP + Apache), `fpm` (PHP-FPM) and `nginx` (static files, passes PHP to `fpm`). |
| `compose.yaml` | The game (`app`, Apache) and an optional database (`db`, profile `db`): MySQL 8.4 by default, MariaDB with `XNOVIA_DB_IMAGE`. |
| `compose.nginx.yaml` | Override: `app` becomes PHP-FPM and a `web` nginx container serves the game. |
| `.env.example` | Settings to copy into `.env`. |
| `docker/entrypoint.sh` | Runs `install/cli.php` (install or upgrade the database, first administrator), starts cron and the background workers, then the server. |
| `docker/crontab` | BusyBox crond runs the stock exchange task every 5 minutes from `/etc/crontabs/root`. |
| `docker/nginx.conf`, `docker/php.ini`, `Dockerfile` | nginx site, PHP settings, PHP extensions. |

Requirements: Docker Engine 24+ with Compose v2.24+ (Docker Desktop on Windows/macOS).

## How the container installs the game

The web installer only answers requests from the server itself, which a browser outside the
container is not. The image therefore installs itself at every start. The entrypoint first checks the
folders PHP writes (`cache/`, `cache/templates/`, `cache/admin/`, `cache/language/`, `cache/compiled/`, `config/`): it creates the missing
ones and gives them to `www-data` (mode `u+rwX,g+rwX,o-rwx`), because a `cache` volume or bind mount keeps the
folders and owners of the image that created it (`compose.yaml` mounts a tmpfs instead). A container started with `--user` cannot repair
them: it only reports them in the logs. Then `php install/cli.php`:

1. empties the caches left by the previous image: templates compiled to PHP by LightnCandy
   (`cache/templates/*.php`), language catalogs compiled to PHP (`cache/language/`), values
   computed from the game files (`cache/compiled/`), settings and the minified templates of older
   versions (`cache/*.tpl.cache`), then compiles every template and catalog of the image again
   (`php install/build-cache.php`, as `www-data`), so that no request compiles anything. This runs at every start, so every
   update of the container starts with fresh caches. Then writes
   `config/config.php` from the `XNOVIA_DB_*` variables;
2. waits for the database (`XNOVIA_DB_WAIT` seconds, 60 by default, 90 in `compose.yaml`);
3. backs the database up into `XNOVIA_BACKUP_DIR` when migrations are pending, then applies them
   (see [versions.md](versions.md#database-migrations)); nothing is changed when the database is
   current;
4. creates the administrator from `XNOVIA_ADMIN_*` when the universe has no account yet;
5. opens (`XNOVIA_OPEN_GAME=1`) or closes (`0`) the game when asked.

Set `XNOVIA_SKIP_INSTALL=1` to start the server without touching the database.

Then the entrypoint starts **cron** (unless `XNOVIA_CRON=0`), which runs `docker/crontab`: every
5 minutes `install/stock-exchange.php --quiet` pays the stock exchange closes that are due, as
`www-data`. Its output goes to the container logs. Several game containers on one database may all
run it: a close is never paid twice.

It also starts the **background workers** (unless `XNOVIA_WORKER=0`), as `www-data`:
`install/resource-worker.php`, which maintains the rates used by the live SQL view, and
`install/queue-worker.php`, which completes the constructions, research and shipyard units, and
`install/fleet-worker.php`, which runs the fleet missions and missiles (the pages only read and
change them). Each one is restarted 5 seconds after it stops. Several game
containers on one database may all start them: one of each works, the others stand by. See
[maintenance.md](maintenance.md#resource-worker).
### Variables

| Variable | Default | Meaning |
|---|---|---|
| `XNOVIA_DB_HOST` | `db` | Database host (`db` for the bundled database). |
| `XNOVIA_DB_PORT` | `3306` | Database port. |
| `XNOVIA_DB_NAME`, `XNOVIA_DB_USER`, `XNOVIA_DB_PASSWORD` | `xnovia`, `xnovia`, required | Database and account. |
| `XNOVIA_DB_PREFIX` | `game_` | Table prefix. |
| `XNOVIA_ADMIN_NAME`, `XNOVIA_ADMIN_EMAIL`, `XNOVIA_ADMIN_PASSWORD` | | First administrator (required on an empty database). |
| `XNOVIA_ADMIN_PLANET` | `Homeworld` | Name of the administrator's planet. |
| `XNOVIA_LANGUAGE` | `en` | Server language, set with the first administrator: a folder of `language/` (`en`, `fr`, `it`). Visitors and new players get it by default. |
| `XNOVIA_OPEN_GAME` | empty | `1` opens the game, `0` closes it, empty leaves it alone. New universes start closed. |
| `XNOVIA_HTTP_PORT` | `8080` | Port published on the host (Compose). |
| `XNOVIA_IMAGE` | empty (images built from the folder, `xnovia`) | Published images to use instead: `maxkeb/xnovia`. |
| `XNOVIA_VERSION` | `latest` | Tag of the images: a version (`1.2.0`) or `latest`. |
| `XNOVIA_CRON` | `1` | `0` disables the scheduled tasks in the container (the closes are then paid by the players' pages). |
| `XNOVIA_WORKER` | `1` | `0` does not start the background workers in the container: run `install/resource-worker.php`, `install/queue-worker.php` and `install/fleet-worker.php` elsewhere, or the game no longer progresses. |
| `XNOVIA_BACKUP_DIR` | `/var/backups/xnovia` | Database backup taken at start when migrations are pending (volume `backups`); empty disables it. |
| `XNOVIA_DB_IMAGE` | `mysql:8.4` | Image of the bundled database: `mysql:8.4`, `mysql:8.0`, `mariadb:11.4`, `mariadb:10.11`, `mariadb:10.6`... |
| `XNOVIA_DB_ROOT_PASSWORD` | required with `--profile db` | Root password of the bundled database. |
| `TZ` | `UTC` | Time zone of PHP and the database. |

Every `XNOVIA_*` value can also be read from a file with the `_FILE` suffix
(`XNOVIA_DB_PASSWORD_FILE=/run/secrets/db_password`), for Docker secrets.

## 1. Apache + bundled MySQL or MariaDB

The simplest setup: two containers, data in Docker volumes.

```
cp .env.example .env          # edit the passwords, the administrator and TZ
                              # MariaDB: XNOVIA_DB_IMAGE=mariadb:11.4
docker compose --profile db up -d --build
docker compose logs -f app    # "[xnovia] Database schema is up to date."
```

Open `http://localhost:8080/`, sign in with the administrator, check the settings in the
administration panel and open the game (or set `XNOVIA_OPEN_GAME=1` and run
`docker compose --profile db up -d` again).

The bundled database runs with `--log-bin-trust-function-creators=1` so that the game account can
create its triggers while binary logging is on (MySQL default). Both images read the same
`MYSQL_*` variables, which `compose.yaml` fills from `.env`.

Choose the image **before the first start**: MySQL and MariaDB data directories are not
interchangeable, so changing `XNOVIA_DB_IMAGE` later on the same `db` volume fails. To switch, back
up the database, `docker compose --profile db down -v`, change the image, start again and restore
(see [database.md](database.md#moving-a-database-to-another-server)).

## 2. Apache + existing MySQL or MariaDB server

Prepare the database on your MySQL 8.0+ or MariaDB 10.6+ server (see
[installation.md](installation.md#2-create-the-database)):

```sql
CREATE DATABASE xnovia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'xnovia'@'%' IDENTIFIED BY '<password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, CREATE VIEW, SHOW VIEW, ALTER, INDEX, DROP, TRIGGER, REFERENCES
    ON xnovia.* TO 'xnovia'@'%';
```

If binary logging is on and the account has no `SUPER` privilege, also set
`log_bin_trust_function_creators = 1` on the server (needed once, to create the triggers).

In `.env`, point to the server and start **without** the `db` profile:

```
XNOVIA_DB_HOST=192.168.1.20          # or a DNS name
# XNOVIA_DB_HOST=host.docker.internal  for a server running on the Docker host
#   (on Linux add to the app service: extra_hosts: ["host.docker.internal:host-gateway"],
#    and make the server listen on an address the container can reach)
XNOVIA_DB_PORT=3306
XNOVIA_DB_NAME=xnovia
XNOVIA_DB_USER=xnovia
XNOVIA_DB_PASSWORD=<password>
```

```
docker compose up -d --build
```

An existing XNova/XNovia database is upgraded in place at the first start (renames to English
identifiers, authentication tables, points columns, indexes). **Back it up first.** Then rebuild
the points once:

```
docker compose exec -u www-data app php index.php page=admin/statbuilder
```

Without Compose:

```
docker build -t xnovia .
docker run -d --name xnovia -p 8080:80 \
  -e XNOVIA_DB_HOST=192.168.1.20 -e XNOVIA_DB_NAME=xnovia -e XNOVIA_DB_USER=xnovia \
  -e XNOVIA_DB_PASSWORD=<password> \
  -e XNOVIA_ADMIN_NAME=admin -e XNOVIA_ADMIN_EMAIL=admin@example.org -e XNOVIA_ADMIN_PASSWORD=<password> \
  -v xnovia-cache:/var/www/html/cache xnovia
```

## 3. nginx + PHP-FPM + bundled MySQL or MariaDB

```
docker compose -f compose.yaml -f compose.nginx.yaml --profile db up -d --build
```

* `web` (nginx) publishes `XNOVIA_HTTP_PORT`, serves images, styles and scripts, denies the
  internal directories and rewrites the former `name.php` addresses.
* `app` (PHP-FPM) runs only PHP. `compose.nginx.yaml` makes it listen on a unix socket in the
  `fpm-socket` volume shared with `web` (`XNOVIA_FPM_LISTEN`, `XNOVIA_FPM_SOCKET`); without them
  it listens on port 9000 of the internal network (`XNOVIA_FPM_HOST`), never published.
* `XNOVIA_FPM_WORKERS` (32) PHP-FPM workers are all started with the container (`pm = static`,
  `docker/php-fpm.conf`); `XNOVIA_APACHE_WORKERS` (150) caps the requests of the Apache image
  (`docker/apache.conf`). Each request holds one MySQL connection and ~10-20 MB of memory
  besides the shared OPcache: size them on the RAM and on `--max-connections`.

## 4. nginx + PHP-FPM + existing MySQL or MariaDB server

Same `.env` as in setup 2, without the profile:

```
docker compose -f compose.yaml -f compose.nginx.yaml up -d --build
```

## Fresh installation tests

Run the release checks from the repository root with Bash, curl and Docker Compose.
Each command builds local images and installs the game on an empty database.

```bash
bash tests/fresh-install.sh apache  # Apache and MySQL 8.4
bash tests/fresh-install.sh nginx   # nginx, PHP-FPM and MariaDB 11.4
```

Each run uses its own Compose project and a random loopback port. It checks the login form,
migration status, all three worker sockets and heartbeats, live resource calculations and
scheduled events. The script removes its temporary containers and volumes on exit.

## Using the published images

Release images are on Docker Hub (`maxkeb/xnovia`, see [versions.md](versions.md#releases-and-docker-hub)).
To use them instead of building, set in `.env`:

```
XNOVIA_IMAGE=maxkeb/xnovia
XNOVIA_VERSION=latest        # or a version: 1.2.0
```

and start with `docker compose --profile db up -d` (no `--build`). The nginx setup uses the
`-fpm` and `-nginx` tags of the same version.

## Updating

The Apache and PHP-FPM images use Alpine 3.25 packages, including the MariaDB backup client.
They keep UID and GID 33 for existing volumes. Custom PHP settings go in `/etc/php85/conf.d/`.
Both images install PHP `intl` with the full ICU data set and check the extension at startup
before database migrations. Rebuild custom PHP images or install `intl` in the base image
before switching to this release. The JSON catalogs are read from the application image.
The nginx image continues to serve static assets only.

Switch to the new image to migrate the application’s localization. This change has no database
migration. Saved language codes and previously rendered messages stay in the database. Keep
the existing volumes for the update. For a rollback of the localization change, switch back to
the previous complete image. Follow the normal database rollback procedure if your upgrade also
applied schema migrations.

Updating a container replaces the game code (new image) and updates the database (the new
container backs it up and applies the pending migrations at start). Run from the project folder:

```
docker/update.sh                       # newest published version, or git pull + rebuild
docker/update.sh 1.2.0                 # a given published version (written to .env)
docker/update.sh latest -f compose.yaml -f compose.nginx.yaml --profile db
```

The script (POSIX shell: Linux, macOS, Git Bash on Windows):

1. with `XNOVIA_IMAGE` set, pulls the images of `XNOVIA_VERSION` (or the version given);
   otherwise runs `git pull --ff-only` and rebuilds the images from the folder;
2. recreates the containers (`docker compose up -d`), whose entrypoint empties the template and
   settings caches of the previous version;
3. waits until the game answers, stops with the logs if the container fails, then prints the
   versions and migrations (`php install/cli.php --status`);
4. checks again, in the running container, that PHP can write the cache and configuration folders
   (`xnovia-entrypoint --permissions`, which also repairs them) and fails otherwise.

Without the script:

```
docker compose pull --ignore-buildable && docker compose --profile db up -d    # published images
git pull && docker compose --profile db up -d --build                          # built images
```

Backups taken before migrations are in the `backups` volume:
`docker compose exec app ls /var/backups/xnovia`. To restore one, see
[Operations](#operations). If a migration fails, the container stops and the database stays
as the migration left it: restore the backup or fix the cause, then start again. Going back to an
older image after migrations is not supported without restoring the backup taken before them.

## Using the host's own Apache or nginx

To keep the web server already installed on the host (for TLS, other sites):

* **Reverse proxy to the Apache image**: publish the container on the loopback only
  (`XNOVIA_HTTP_PORT=127.0.0.1:8080`) and proxy to it.

  nginx:

  ```nginx
  location / {
      proxy_pass http://127.0.0.1:8080;
      proxy_set_header Host $host;
      proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
      proxy_set_header X-Forwarded-Proto $scheme;
  }
  ```

  Apache (`mod_proxy`, `mod_proxy_http`, `mod_headers`):

  ```apache
  ProxyPreserveHost On
  RequestHeader set X-Forwarded-Proto "https"
  ProxyPass        / http://127.0.0.1:8080/
  ProxyPassReverse / http://127.0.0.1:8080/
  ```

  Both images turn `X-Forwarded-Proto: https` into `HTTPS=on` for PHP, so the session cookie is
  marked `Secure`. Only expose the container through the proxy: anyone reaching it directly could
  send that header too.

* **Host nginx talking FastCGI to the fpm image**: publish port 9000 on the loopback
  (`ports: ["127.0.0.1:9000:9000"]` on `app`), and use the server block of
  [hosting.md](hosting.md#nginx--php-fpm) with `fastcgi_pass 127.0.0.1:9000;` and
  `SCRIPT_FILENAME /var/www/html/index.php`. The static files must then also be present on the
  host (a copy of the repository) since nginx serves them itself.

Without Docker at all, follow [hosting.md](hosting.md).

## Operations

| Task | Command |
|---|---|
| Logs (PHP errors included) | `docker compose logs -f app` |
| Shell in the game container | `docker compose exec -u www-data app sh` |
| Rebuild the points | `docker compose exec -u www-data app php index.php page=admin/statbuilder` |
| Clear the caches | `docker compose restart app` (the entrypoint empties and rebuilds them at every start; OPcache keeps the compiled files it holds until PHP restarts) |
| Check and repair the permissions | `docker compose exec app xnovia-entrypoint --permissions` (same folders as the Health page of the administration) |
| Back up the bundled database (MySQL or MariaDB) | `docker compose exec db sh -c '$(command -v mariadb-dump \|\| command -v mysqldump) --single-transaction --triggers -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > xnovia.sql` |
| Restore it | `docker compose exec -T db sh -c '$(command -v mariadb \|\| command -v mysql) -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < xnovia.sql` |
| Update | `docker/update.sh` (see [Updating](#updating)) |
| Versions and migrations | `docker compose exec -u www-data app php install/cli.php --status` |
| Pay the stock exchange closes now | `docker compose exec -u www-data app php install/stock-exchange.php` |
| Back up now | `docker compose exec -u www-data app php -d disable_functions= install/backup.php /var/backups/xnovia` (the images disable `proc_open` and the other command functions for PHP) |
| Stop / remove | `docker compose down` (add `-v` only for intentional permanent removal of the database and backups volumes). |

Volumes: `db` holds the bundled database files, `backups` the automatic backups. The configuration file is rewritten from the environment at every start, so it needs no
volume. `cache/` (compiled templates and catalogs, settings) and the PHP sessions
(`/var/lib/php/sessions`) are tmpfs mounts, in memory: both are rebuilt at every start (players
are signed in again by their remember-me cookie), and the disk only serves the database. Without
`compose.yaml` (`docker run`), add `--tmpfs /var/www/html/cache:uid=33,gid=33,mode=0770
--tmpfs /var/lib/php/sessions:mode=1733` for the same result; they are ordinary folders of the
container otherwise.

## Hard disks
The images are tuned so that a page reads nothing from the disk but the PHP session. Measured
with `strace` on the Apache image: about 27 file system calls per page against 200 to 340 before
(the rest is Apache's own lookup of `index.php`, the settings cache and the database host name):
* OPcache never checks the PHP files (`opcache.validate_timestamps=0`) and answers
  `is_file()`/`file_exists()` for the scripts it holds (`opcache.enable_file_override=1`);
  templates and catalogs are compiled to PHP files at start (`install/build-cache.php`), and the
  values computed from the game files (version of the scripts and styles, list of languages) are
  kept in `cache/compiled/` (`Common\CompiledFile`). Paths are resolved once per PHP process
  (`realpath_cache_ttl`).
* Composer's class map is authoritative: no file lookup to find a class.
* Apache reads `.htaccess` once at start as part of its configuration (`AllowOverride None`);
  nginx keeps the static files it opened (`open_file_cache`); both let browsers keep static files
  7 days.
* A session is written only by the requests that change it; the activity date is recorded once a
  minute (`Security\Session::TOUCH`), and never as a bare date update of the file.
* Container logs use the `local` driver (compressed, rotated) instead of `json-file`. Static
  files are not logged; nginx writes its log by blocks of 64 KiB; PHP-FPM does not log the
  requests nginx already logs.
* nginx keeps pages and request bodies in memory (`fastcgi_buffers`, `client_body_buffer_size`,
  a tmpfs on `/var/lib/nginx/tmp`) instead of temporary files, and serves styles and scripts
  compressed at build time (`gzip_static`). Scripts and styles requested with their version
  (`?v=`) are kept one year by browsers (`immutable`).
* The database is the remaining disk user. MySQL writes its log at every commit
  (`innodb_flush_log_at_trx_commit=1`): on a hard disk, `--innodb-flush-log-at-trx-commit=2
  --sync-binlog=0` in the `command` of the `db` service makes commits much faster, at the price
  of losing up to one second of transactions if the host crashes (not if only MySQL stops).
* The bundled database is tuned for the pages running beside the background workers (`command`
  of the `db` service, same options for MySQL and MariaDB): `READ COMMITTED` for every session
  (no gap locks: a page locking planets no longer blocks the resource worker's credits), row lock
  waits of 10 s instead of 50 (`XNOVIA_DB_LOCK_WAIT_TIMEOUT`), 500 connections instead of 151
  (`XNOVIA_DB_MAX_CONNECTIONS`), a 256 MB buffer pool (`XNOVIA_DB_BUFFER_POOL`, up to about half
  the memory of a host dedicated to the game), idle connections closed after 10 minutes (a
  worker's lock left over by a killed container is freed), no DNS lookup per connection, and every
  deadlock written to `docker compose logs db`. A stalled worker: `docker compose logs app`
  shows its errors or "standing by"; `SELECT * FROM sys.innodb_lock_waits` (MySQL) shows who
  holds the rows it waits for.

## Notes

* **Mail**: the images have no mail transfer agent, so password recovery and email verification
  emails are not sent. Add one (for example an `msmtp` layer configured as `sendmail_path`) if
  you need them.
* **HTTPS**: terminate TLS in a reverse proxy (host web server, Traefik, Caddy...) as shown above.
* **Code changes**: OPcache does not check file timestamps in the images; rebuild the image (or
  restart the container) after changing PHP files. For development, use the PHP built-in server or
  XAMPP instead (see [development.md](development.md)).
* The images run PHP as `www-data`; only `cache/` (with `cache/templates/`, `cache/admin/`, `cache/language/` and `cache/compiled/`) and
  `config/` are writable, checked and repaired at every start.

## Local realtime test (Linux containers)

Run from the repository root with Docker Desktop in Linux container mode. This project has its
own MySQL volume, a loopback-only Apache port and disposable credentials. Never deploy this
Compose file on a public server.

```powershell
docker compose -f compose.realtime.yaml up -d --build --wait
Get-Content tests/realtime.php -Raw | docker compose -f compose.realtime.yaml exec -T -u www-data app php
docker compose -f compose.realtime.yaml logs -f app
docker compose -f compose.realtime.yaml exec -u www-data app sh
```

Open http://127.0.0.1:18085/ and log in with the test account in compose.realtime.yaml.
The smoke test needs planet 1 idle. Each run completes one energy research level and consumes
one empty game event. On Linux pipe the script with `cat tests/realtime.php`.
Rebuild after editing PHP. Stop with `docker compose -f compose.realtime.yaml down` (keeps data).
