<?php

declare(strict_types=1);

/**
 * Golden master set-up in each app container (after prepare.php): removes the fleets whose
 * outcome is random (attacks: combat rolls, moon chance) and gives the administrator a sign-in
 * token (/bench/data/golden-admin.token).
 */

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Kernel;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
chdir('/var/www/html');
require '/var/www/html/vendor/autoload.php';
Kernel::defineConstants();
require_once ROOT_PATH . 'includes/error-reporting.php';

Database::query('DELETE FROM {{table}} WHERE universe_id > 0 AND fleet_mission = 1', 'fleets');
$token = hash('sha256', 'bench-admin');
Database::query(
    "REPLACE INTO {{table}}auth_tokens (account_id, purpose, token_hash, password_version, expires_at)
     SELECT id, 'remember', ?, SHA2(password, 256), ? FROM {{table}}accounts WHERE username = 'benchadmin'",
    '', [hash('sha256', $token), time() + 86400 * 365]
);
file_put_contents('/bench/data/golden-admin.token', $token);
echo "[golden] random fleets removed, admin token ready\n";
