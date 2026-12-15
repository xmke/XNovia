# Requirements

## Server

| Component | Version / setting |
|---|---|
| Operating system | Linux or Windows |
| PHP | 8.5.13 or a later 8.5 patch release (`composer.json` requires `~8.5.13`) |
| PHP extensions | `pdo`, `pdo_mysql`, `mbstring`, `json`, `bcmath`, `gd` (banner image), `intl` (ICU translations) |
| Password hashing | PHP built with Argon2id support (`password_hash(..., PASSWORD_ARGON2ID)`) |
| Database | MySQL 8.0+ or MariaDB 10.6+ (tested: MySQL 8.0, 8.4; MariaDB 10.6, 11.4), `utf8mb4` |
| Web server | Apache 2.4 with `mod_rewrite`, or nginx with PHP-FPM |
| Composer | 2.x, to install the PHP dependencies |
| Mail | A working `mail()` setup if password recovery must work |

Check the PHP side with:

```
php -v
php -m
php --ri intl
php -r "var_dump(defined('PASSWORD_ARGON2ID'));"
```

On Debian-based hosts, install the `php-intl` package for the PHP version used by the game.
On Windows/XAMPP, enable `extension=intl` in the active `php.ini`. Verify it for CLI and the web
SAPI, then restart Apache or PHP-FPM so web requests use the extension. The Apache and PHP-FPM
Docker images include it.

Linux workers use ReactPHP from composer.lock and Unix datagrams. Enable stream_socket_server
and stream_socket_client, and run PHP CLI and web requests with the same writable cache directory.

## Database account

The installer creates tables, triggers, foreign keys and the live resource view. The account
used by the game therefore needs, on its database: `SELECT`, `INSERT`, `UPDATE`, `DELETE`,
`CREATE`, `CREATE VIEW`, `SHOW VIEW` (backups), `ALTER`, `INDEX`, `DROP` (needed by `TRUNCATE` in the error log tool and by the web
installer to remove its tables when an installation fails), `TRIGGER` and `REFERENCES`.

When binary logging is enabled (the default on MySQL 8, optional on MariaDB), creating triggers
without the `SUPER` privilege requires `log_bin_trust_function_creators = 1` on the server.
Otherwise the installation stops with MySQL error 1419 and is rolled back. An administrator of the
server sets it with `SET GLOBAL log_bin_trust_function_creators = 1;` (until the next restart) and,
to keep it, `log_bin_trust_function_creators = 1` in the `[mysqld]` section of `my.cnf`/`my.ini`.

The installers check the server version and refuse older servers (MySQL 5.7, MariaDB 10.5 and
earlier). Differences between the two servers are described in
[database.md](database.md#mysql-and-mariadb).

## PHP dependencies

Installed by `composer install` in `vendor/`:

* `zordius/lightncandy` 1.2: template engine (Handlebars templates compiled to PHP);
* `phpunit/phpunit` (development only): unit tests.

`composer audit` must report no vulnerable or abandoned package; the release workflow checks it.

## Browser

Any current browser with JavaScript enabled. The client scripts are plain ES2017+ JavaScript
(`fetch`, `const`/`let`, arrow functions) without a build step or external library.

## Writable directories

| Path | Why |
|---|---|
| `cache/` | Compiled templates and language catalogs, the game settings cache (`config-<universe>.json`) and values computed from the game files (`compiled/`). |
| `config/` | Written once by the installer (`config/config.php`). Can be made read-only afterwards. |
