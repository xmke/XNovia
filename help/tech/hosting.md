# Hosting

This page covers a classic installation on a server. To run the game in containers, see
[docker.md](docker.md).

## What must be reachable

Only these paths are meant for browsers:

* `index.php` (every page);
* `css/`, `scripts/`, `skins/`, `images/`, `emoticones/`, `favicon.ico`, `robots.txt`;
* `install/` from the server itself during installation.

Everything else (`config/`, `src/`, `includes/`, `templates/`, `language/`, `cache/`,
`vendor/`, `.git/`, `composer.*`, `README.md`, `LICENCE`) must be denied.

## Apache

The repository ships a `.htaccess` that:

* disables directory listings, SSI and CGI;
* answers 404 for the internal directories listed above;
* denies dot files, `config.php`, `composer.json/lock`, `README.md` and `LICENCE`;
* rewrites the former addresses `name.php` and `admin/name.php` to `index.php?page=name`.

Allow it in the virtual host (`AllowOverride Options FileInfo AuthConfig`) and enable
`mod_rewrite`, or copy the same rules into the virtual host:

```apache
<VirtualHost *:443>
    ServerName game.example.org
    DocumentRoot /var/www/xnovia
    <Directory /var/www/xnovia>
        AllowOverride Options FileInfo AuthConfig
        Require all granted
    </Directory>
    # TLS settings...
</VirtualHost>
```

## nginx + PHP-FPM

nginx ignores `.htaccess`; translate the rules:

```nginx
server {
    listen 443 ssl;
    server_name game.example.org;
    root /var/www/xnovia;
    index index.php;

    location ~* ^/(\.git|cache|config|db|includes|language|src|templates|vendor)(/|$) { return 404; }
    location ~* (^|/)\.|(^|/)(composer\.(json|lock)|readme\.md|licence|config\.php)$  { deny all; }
    location ^~ /install/ { allow 127.0.0.1; allow ::1; deny all;
                            location ~ \.php$ { include fastcgi_params;
                                                fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
                                                fastcgi_pass unix:/run/php/php8.5-fpm.sock; } }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }
    # former one-script-per-page addresses (overview.php, admin/userlist.php...)
    location ~ \.php$ {
        rewrite ^/(admin/)?([A-Za-z_-]+)\.php$ /index.php?page=$1$2 last;
        return 404;
    }
}
```

The exact `location = /index.php` wins over the regular expression locations, so `index.php`
itself is never rewritten.

## PHP settings

| Setting | Recommended value |
|---|---|
| `error_log` | A file writable by PHP: `includes/error-reporting.php` turns `display_errors` off and logs every error |
| `session.use_strict_mode` | set by the application |
| `memory_limit` | 128M is enough; the statistics rebuild of a large universe may need 256M |
| `max_execution_time` | 30 s for web requests; the CLI has no limit |
| `opcache.enable` | `1` |
| `opcache.validate_timestamps` | `0` in production: no file is checked at each request (hard disks especially); then run `php install/build-cache.php` and restart PHP after every update |
| `opcache.enable_file_override` | `1` with `validate_timestamps=0`: `is_file()` of a compiled template or catalog is answered from memory |
| `realpath_cache_ttl` | `600` or more |
| `session.save_path` | On a hard disk, a tmpfs folder (`/dev/shm/xnovia-sessions`, created at boot with mode `1733`): sessions are then kept in memory |

On a hard disk, see also the measurements and settings of the Docker images in
[docker.md](docker.md#hard-disks): the same settings apply to any server.

## HTTPS and cookies

Serve the game over HTTPS. The session cookie is `HttpOnly`, `SameSite=Lax` and becomes `Secure`
automatically when the request comes over HTTPS. Behind a reverse proxy that terminates TLS, pass
`HTTPS=on` to PHP (for example `fastcgi_param HTTPS on;` or `SetEnvIf X-Forwarded-Proto https HTTPS=on`),
otherwise the cookie is not marked `Secure`.

## Mail

Password recovery and email verification use PHP's `mail()`. Configure `sendmail_path` (Linux) or
`SMTP`/`smtp_port` (Windows), or a local relay such as msmtp or Postfix.

## Background workers (required)
Production rates are maintained by `install/resource-worker.php`, the queues (buildings, research,
shipyard) progress in `install/queue-worker.php` and the fleets fly in `install/fleet-worker.php`.
All three must run all the time, as the web server account (see [maintenance.md](maintenance.md#resource-worker)). Without them rates become stale, queues stall and fleets stop. With systemd, for example `/etc/systemd/system/xnovia-worker.service`
(and the same with `queue-worker.php` and `fleet-worker.php` in `xnovia-queue-worker.service` and `xnovia-fleet-worker.service`):
```
[Unit]
Description=XNovia resource worker
After=mysql.service

[Service]
User=www-data
WorkingDirectory=/var/www/xnovia
ExecStart=/usr/bin/php install/resource-worker.php --quiet
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

then `systemctl enable --now xnovia-worker xnovia-queue-worker xnovia-fleet-worker`. The Docker images start them themselves.

## Scheduled tasks

None is required. Optional:
* stock exchange closes on time even when nobody plays (otherwise the first page loaded after
  the close pays it): `php /var/www/xnovia/install/stock-exchange.php --quiet` every 5 minutes,
  as the web server account, e.g. `*/5 * * * * www-data php /var/www/xnovia/install/stock-exchange.php --quiet`
  in `/etc/cron.d/xnovia` (see [stock exchange](../game/stock-exchange.md)). The Docker images run it themselves;
* rebuild the points from scratch after manual database edits:
  `php /var/www/xnovia/index.php page=admin/statbuilder`;
* a nightly database backup (see [maintenance.md](maintenance.md#backups)).

## Scaling notes

* The fleets that are due are run by the fleet worker, inside a transaction with row locks; any
  number of web servers can share the same database.
* One resource worker, one queue worker and one fleet worker work per database, whatever the
  number of web servers: the others started stand by (MySQL lock) and take over when one stops.
* `cache/` holds per-server files (template cache, templates compiled by LightnCandy in `cache/templates`,
  language catalogs compiled to PHP in `cache/language`, settings cache); each web server can keep its own copy. The settings cache is only rebuilt when
  the application changes the config table, the universes, the events or the news: after changing
  them by hand in the database, delete `cache/config-*.json` on every server.
* Templates and translation catalogs are compiled to PHP in `cache/templates/` and
  `cache/language/` (served by OPcache) by `php install/build-cache.php`, or by the first request
  that needs one. With `opcache.validate_timestamps=0`, run that script (or *Administration → Clear
  the template cache*) after every update and restart PHP, otherwise the old texts, templates and
  script versions (`cache/compiled/`) stay in use. During a rolling deploy, each instance needs the matching PHP code, catalogs, templates
  and browser scripts from its own release. Keep `language/` private on all nodes.
* Each request opens its own connection to the database server. When the database is reached over
  TCP (another host or container), every closed connection keeps a local port for about 60 seconds
  (`TIME_WAIT`): with Linux's default range (32768–60999) a web server runs out of ports beyond
  about 470 requests per second, and connecting fails with *Cannot assign requested address*.
  Widen the range and let outgoing connections reuse those ports
  (`/etc/sysctl.d/90-xnovia.conf`, then `sysctl --system`):
  ```
  net.ipv4.ip_local_port_range = 1024 65535
  net.ipv4.tcp_tw_reuse = 1
  ```
  `compose.yaml` sets both on the game container. A database on the same host reached through its
  Unix socket (`localhost` as host name) uses no port at all.
* Measured capacity of one web server and one database: see [PERFORMANCES.md](../../PERFORMANCES.md).
