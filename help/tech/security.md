# Security

## Built-in protections

| Threat | Protection |
|---|---|
| SQL injection | Every query uses PDO prepared statements with bound parameters (`Core\Database`); identifiers are checked by `Database::identifier()`. |
| Cross-site scripting | Mustache escapes by default; PHP output goes through `View\Html::escape()`; player text (messages, alliance texts, notes) through `View\UserText`, which escapes before applying the allowed formatting. |
| Cross-site request forgery | Every POST is refused without the session token (`Security\Csrf::requirePost()` in the kernel); state-changing links (logout, phalanx, buddy requests, officers, alliance rank deletion) carry a token checked by `Csrf::requireToken()`. |
| Command injection | The application runs no external command. |
| Passwords | Argon2id (`password_hash`); legacy MD5 hashes are replaced at the next sign-in. |
| Session fixation and theft | Strict session mode, new session id at sign-in, `HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS. Remember-me tokens (30 days) are random, stored as SHA-256 hashes and invalidated by a password change. |
| Password guessing | At most 15 failed sign-ins per account and 100 per IP address within 15 minutes (`auth_attempts` table). |
| Clickjacking, MIME sniffing | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`. |
| Access to internal files | `.htaccess` (or the equivalent nginx rules) denies `config/`, `src/`, `includes/`, `templates/`, `language/`, `cache/`, `vendor/`, dot files. |
| Installer abuse | `install/` answers only requests from `127.0.0.1`/`::1`, only while the configuration file does not exist (except to finish creating the administrator), and checks its own CSRF token. |
| Staff privileges | Each administration page checks the staff level; staff cannot act on accounts of their level or above. |
| Banned accounts | Refused with HTTP 403 on every request; bans with an end date expire by themselves. |

## Deployment checklist

* HTTPS only, with HSTS at the web server.
* `.htaccess` active (Apache) or equivalent rules (nginx); check that
  `https://host/config/config.php`, `https://host/src/` and `https://host/composer.json` answer 403/404.
* `install/` not reachable from outside (the loopback check is a second barrier, not the only one;
  you can delete the directory after installation and restore it for upgrades).
* `display_errors = Off` (forced by the application) and an `error_log` outside the document root.
* Database account limited to the game database.
* `config/config.php` readable by PHP only (`chmod 640`, owner the deploy user, group the PHP user).
* `cache/` writable by PHP, not executable by the web server (it contains no PHP).
* Regular backups, tested restores.

## Reporting a vulnerability

Please report security problems privately to the maintainers rather than in a public issue.
