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
| `docker/entrypoint.sh` | Runs `install/cli.php` (install or upgrade the database, first administrator) then starts the server. |
| `docker/nginx.conf`, `docker/php.ini`, `docker/php-extensions.sh` | nginx site, PHP settings, PHP extensions. |

Requirements: Docker Engine 24+ with Compose v2.24+ (Docker Desktop on Windows/macOS).

## How the container installs the game

The web installer only answers requests from the server itself, which a browser outside the
container is not. The image therefore installs itself at every start with `php install/cli.php`:

1. writes `config/config.php` from the `XNOVIA_DB_*` variables;
2. waits for the database (`XNOVIA_DB_WAIT` seconds, 60 by default, 90 in `compose.yaml`);
3. creates the missing tables, indexes, triggers and settings, and applies the upgrade steps
   (nothing is changed when the schema is already current);
4. creates the administrator from `XNOVIA_ADMIN_*` when the universe has no account yet;
5. opens (`XNOVIA_OPEN_GAME=1`) or closes (`0`) the game when asked.

Set `XNOVIA_SKIP_INSTALL=1` to start the server without touching the database.

### Variables

| Variable | Default | Meaning |
|---|---|---|
| `XNOVIA_DB_HOST` | `db` | Database host (`db` for the bundled database). |
| `XNOVIA_DB_PORT` | `3306` | Database port. |
| `XNOVIA_DB_NAME`, `XNOVIA_DB_USER`, `XNOVIA_DB_PASSWORD` | `xnovia`, `xnovia`, required | Database and account. |
| `XNOVIA_DB_PREFIX` | `game_` | Table prefix. |
| `XNOVIA_ADMIN_NAME`, `XNOVIA_ADMIN_EMAIL`, `XNOVIA_ADMIN_PASSWORD` | | First administrator (required on an empty database). |
| `XNOVIA_ADMIN_PLANET` | `Homeworld` | Name of the administrator's planet. |
| `XNOVIA_OPEN_GAME` | empty | `1` opens the game, `0` closes it, empty leaves it alone. New universes start closed. |
| `XNOVIA_HTTP_PORT` | `8080` | Port published on the host (Compose). |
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
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, TRIGGER, REFERENCES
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
* `app` (PHP-FPM) runs only PHP, on port 9000 of the internal network; it is not published.

## 4. nginx + PHP-FPM + existing MySQL or MariaDB server

Same `.env` as in setup 2, without the profile:

```
docker compose -f compose.yaml -f compose.nginx.yaml up -d --build
```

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
| Clear the caches | `docker compose exec app sh -c 'rm -f /var/www/html/cache/*.cache /var/www/html/cache/config.json'` |
| Back up the bundled database (MySQL or MariaDB) | `docker compose exec db sh -c '$(command -v mariadb-dump \|\| command -v mysqldump) --single-transaction --triggers -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > xnovia.sql` |
| Restore it | `docker compose exec -T db sh -c '$(command -v mariadb \|\| command -v mysql) -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < xnovia.sql` |
| Update | `git pull`, then `docker compose ... up -d --build` (the entrypoint applies schema upgrades), then clear the caches. |
| Stop / remove | `docker compose down` (add `-v` to **delete** the database and cache volumes). |

Volumes: `db` holds the bundled database files, `cache` the template and settings cache (safe to
delete). The configuration file is rewritten from the environment at every start, so it needs no
volume.

## Notes

* **Mail**: the images have no mail transfer agent, so password recovery and email verification
  emails are not sent. Add one (for example an `msmtp` layer configured as `sendmail_path`) if
  you need them.
* **HTTPS**: terminate TLS in a reverse proxy (host web server, Traefik, Caddy...) as shown above.
* **Code changes**: OPcache does not check file timestamps in the images; rebuild the image (or
  restart the container) after changing PHP files. For development, use the PHP built-in server or
  XAMPP instead (see [development.md](development.md)).
* The images run PHP as `www-data`; only `cache/` and `config/` are writable.
