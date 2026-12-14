# Security

## Built-in protections

| Threat | Protection |
|---|---|
| SQL injection | Every query uses PDO prepared statements with bound parameters (`Core\Database`); identifiers are checked by `Database::identifier()`; prepares are not emulated and a call cannot carry several statements. Tests refuse SQL built from request data and the old `mysql_*`/`mysqli` functions. |
| Cross-site scripting | Templates escape by default (`{{value}}`, LightnCandy); PHP output goes through `View\Html::escape()`; player text (messages, alliance texts, notes) through `View\UserText`, which escapes before applying the allowed formatting. |
| Cross-site request forgery | Every POST is refused without the session token (`Security\Csrf::requirePost()` in the kernel); state-changing links (logout, phalanx, buddy requests, officers, alliance rank deletion) carry a token checked by `Csrf::requireToken()`. Requests the browser marks `Sec-Fetch-Site: cross-site` are refused even with a token. |
| Command injection | The game runs no external command. Only `install/backup.php` (command line only) starts `mariadb-dump`/`mysqldump`, found in the PATH by PHP and given an argument list (no shell); the password goes through the environment. A test refuses `system`, `exec`, `shell_exec`, `passthru`, `popen` and backticks. |
| Object injection | Data that comes back from the browser (the fleet being sent, the calculator cookies) and cache files are JSON (`Common\JsonArray`, limited size and depth). The older serialized columns written by the game itself (alliance ranks, shipyard queue) are read with `allowed_classes => false` (`Common\SerializedArray`), so no object is ever created. |
| Error disclosure | `includes/error-reporting.php` turns `display_errors` off whatever php.ini says; an uncaught exception or fatal error shows a generic page with a reference, and one line with the same reference goes to the PHP error log (`XNovia error [reference] METHOD /url: ...`, tokens masked, control characters escaped against log forging, no argument values in traces). |
| Passwords | Argon2id (`password_hash`); legacy MD5 hashes are replaced at the next sign-in. |
| Session fixation and theft | `Security\Session`: strict session mode, cookies only, new session id at sign-in, `HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS (also behind a TLS proxy setting `X-Forwarded-Proto`); a session ends after 2 hours without a request or 12 hours after sign-in (emptied, new id), and a password change ends the other sessions. Remember-me tokens (30 days) are random, stored as SHA-256 hashes and invalidated by a password change. |
| Password guessing, abuse | `Security\RateLimit` (`auth_attempts` table, hashed keys) answers HTTP 429 beyond: 15 sign-ins per account and 100 per address in 15 minutes; 20 password reset requests or codes per address in 15 minutes and 3 reset mails per account per hour; 10 current-password checks per account in 15 minutes (options); 20 registrations per address per hour; 30 private messages per player in 10 minutes. |
| Script injection (CSP) | Every PHP response sends a Content-Security-Policy (`Security\ContentSecurityPolicy`): scripts and style blocks only from the game or carrying the per-response nonce (`{{csp_nonce}}` in templates, `ContentSecurityPolicy::nonce()` in PHP), no inline event handlers, no plugins, forms and frames limited to the game. `style=""` attributes stay allowed (`style-src-attr 'unsafe-inline'`): they cannot run code, and style blocks need the nonce like scripts. Static files get `default-src 'none'`. Violations are blocked and logged by `index.php?page=csp_report` (`CSP violation:` lines in the PHP error log). Event handlers are `data-click`/`data-change`/... attributes run by `scripts/actions.js`, tooltips `data-tooltip-html`. A theme or mod that still needs inline scripts can switch the policy to reports only while it is fixed: `SetEnv XNOVIA_CSP report-only` (Apache) or `env[XNOVIA_CSP] = report-only` (PHP-FPM pool). |
| Clickjacking, MIME sniffing | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`. |
| Access to internal files | `.htaccess` (or the equivalent nginx rules) denies `config/`, `src/`, `includes/`, `templates/`, `language/`, `cache/`, `vendor/`, `backups/`, `logs/`, `tests/`, `docker/`, `help/`, every path segment starting with a dot (`.env`, `.git`, `.github`; `.well-known` stays open), and `VERSION`, `Dockerfile`, `compose*.yaml`, `phpunit.xml*`, `*.md`, `*.sql`, `*.gz`, `*.log`, `*.bak`, `*.ini`, `*.sh`, backup copies ending in `~`. |
| Installer abuse | `install/` answers only requests from `127.0.0.1`/`::1`, only while the configuration file does not exist, and checks its own CSRF token. |
| Staff privileges | The front controller answers 404 to anyone but staff on every `admin/` page (`Kernel::isStaff()`), and each page checks the staff level it needs; staff cannot act on accounts of their level or above. |
| Banned accounts | Refused with HTTP 403 on every request; bans with an end date expire by themselves. |

## Keeping PHP patched
Security fixes of the PHP engine ship as patch releases of each branch. The game requires PHP 8.5
(`~8.5.13` in `composer.json`; Composer refuses to start the game on an older release).

* **Docker**: images are built from `php:8.5-*`, whose tags always point to the newest 8.5 patch
  release; the release workflow pulls the base images again at every build (`pull: true`). Update
  the containers after each release ([docker.md](docker.md#updating)).
* **Classic server**: install PHP from a source that publishes security updates (distribution
  packages, the `ondrej/php` or Remi repositories, windows.php.net) and apply them promptly. Check
  the version with `php -v` and the [PHP security advisories](https://www.php.net/ChangeLog-8.php).
* **Windows (XAMPP)**: run PHP as an Apache module or PHP-FPM, never as CGI reachable from the web.
  PHP-CGI on Windows was exposed to unauthenticated remote code execution (CVE-2024-4577, argument
  injection); remove any `ScriptAlias /php-cgi/` or `Action application/x-httpd-php` rule pointing
  at `php-cgi.exe`.

## Deployment checklist

* HTTPS only, with HSTS at the web server.
* `.htaccess` active (Apache) or equivalent rules (nginx); check that
  `https://host/config/config.php`, `https://host/src/` and `https://host/composer.json` answer 403/404.
* `install/` not reachable from outside (the loopback check is a second barrier, not the only one;
  you can delete the directory after installation and restore it for upgrades).
* `display_errors = Off` (forced by the application) and an `error_log` outside the document root.
* PHP settings of the web server (the Docker images use `docker/php.ini`): `expose_php = Off`,
  `allow_url_include = Off`, `allow_url_fopen = Off`, `zend.assertions = -1` and
  `disable_functions = exec,passthru,shell_exec,system,proc_open,proc_nice,popen,pcntl_exec,pcntl_fork,dl,show_source,highlight_file,fsockopen,pfsockopen,curl_exec,curl_multi_exec,ftp_connect,ftp_ssl_connect,putenv`.
  The realtime workers need `stream_socket_client` and `stream_socket_server`. These APIs can also open network connections. Restrict egress at the container boundary.
  Put `disable_functions` in the php.ini of the web server only (Debian/Ubuntu:
  `/etc/php/8.5/apache2/php.ini` or `/etc/php/8.5/fpm/php.ini`, or `php_admin_value[disable_functions]`
  in the FPM pool), or start `install/backup.php` with `php -d disable_functions=`, since it runs
  `mysqldump` through `proc_open`. `eval` cannot be disabled; `create_function` and string
  assertions no longer exist in PHP 8.
* Database account limited to the game database.
* `config/config.php` readable by PHP only (`chmod 640`, owner the deploy user, group the PHP user).
* `cache/` writable by PHP, not executable by the web server (it contains no PHP).
* Code owned by another user than PHP (PHP may write only `cache/` and `config/`), no world-writable
  folder, files without execute bit. `php install/cli.php --status` lists the problems it finds
  (`Permissions: ...`); the Docker images are built that way (code `root:www-data` 755/644,
  `cache/` and `config/` 770, settings file 640).
* Regular backups, tested restores.

## Reporting a vulnerability

Please report security problems privately to the maintainers rather than in a public issue.
