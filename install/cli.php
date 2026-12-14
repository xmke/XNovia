<?php

declare(strict_types=1);

/**
 * Unattended installation and upgrade (MySQL 8.0+ or MariaDB 10.6+), for containers and scripted deployments:
 *
 *   php install/cli.php            install or upgrade (pending migrations), first administrator
 *   php install/cli.php --status   versions and migrations; exit code 0 up to date, 2 migrations
 *                                  pending, 3 empty database
 *
 * Settings come from environment variables (a *_FILE variant reads the value from a file,
 * for Docker secrets):
 *   XNOVIA_DB_HOST, XNOVIA_DB_PORT (3306), XNOVIA_DB_NAME, XNOVIA_DB_USER, XNOVIA_DB_PASSWORD,
 *   XNOVIA_DB_PREFIX (game_)      when XNOVIA_DB_HOST is set, config/config.php is (re)written
 *                                 from them; otherwise the existing file is used.
 *   XNOVIA_DB_WAIT (60)           seconds to wait for the database server.
 *   XNOVIA_ADMIN_NAME, XNOVIA_ADMIN_EMAIL, XNOVIA_ADMIN_PASSWORD, XNOVIA_ADMIN_PLANET (Homeworld)
 *                                 first administrator, created only when the universe has no account.
 *   XNOVIA_OPEN_GAME              1 opens the game to players, 0 closes it; unset leaves it as is.
 *
 * Migrations already applied are skipped (Install\Migrator, database lock), so running the
 * script at every start is safe.
 */

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\DatabaseException;
use Xmke\Xnova\Install\AdminAccount;
use Xmke\Xnova\Install\ConfigFile;
use Xmke\Xnova\Install\DatabaseServer;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Version;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!extension_loaded('intl')) {
    fwrite(STDERR, "XNovia requires the PHP intl extension for ICU catalogs.\n");
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';
define('INSIDE', true);
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

$setting = static function (string $name, ?string $default = null): ?string {
    $file = getenv($name . '_FILE');
    if (is_string($file) && $file !== '') {
        $value = @file_get_contents($file);
        if ($value === false) {
            fwrite(STDERR, "Cannot read {$name}_FILE ({$file}).\n");
            exit(1);
        }
        return rtrim($value, "\r\n");
    }
    $value = getenv($name);
    return is_string($value) && $value !== '' ? $value : $default;
};
$say = static fn (string $message) => fwrite(STDOUT, '[xnovia] ' . $message . PHP_EOL);
$fail = static function (string $message): never {
    fwrite(STDERR, '[xnovia] ' . $message . PHP_EOL);
    exit(1);
};

$configPath = Config::path();
$host = $setting('XNOVIA_DB_HOST');
if ($host !== null) {
    $name = $setting('XNOVIA_DB_NAME') ?? $fail('XNOVIA_DB_NAME is required.');
    $user = $setting('XNOVIA_DB_USER') ?? $fail('XNOVIA_DB_USER is required.');
    $password = $setting('XNOVIA_DB_PASSWORD', '');
    $prefix = $setting('XNOVIA_DB_PREFIX', 'game_');
    $port = $setting('XNOVIA_DB_PORT', '3306');
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix) || !ctype_digit($port)) {
        $fail('XNOVIA_DB_PREFIX may only hold letters, digits and underscores, XNOVIA_DB_PORT only digits.');
    }
    if (!ConfigFile::write($configPath, $host . ':' . $port, $user, $password, $name, $prefix, replace: true)) {
        $fail("Cannot write {$configPath}.");
    }
    $say("Database settings written to {$configPath}.");
} elseif (!is_file($configPath) || filesize($configPath) === 0) {
    $fail('No configuration file: set XNOVIA_DB_HOST, XNOVIA_DB_NAME, XNOVIA_DB_USER and XNOVIA_DB_PASSWORD.');
}

$database = Config::installation()['global']['database'];
$options = $database['options'];
$deadline = time() + (int) $setting('XNOVIA_DB_WAIT', '60');
while (true) {
    try {
        $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
        break;
    } catch (PDOException $exception) {
        if (time() >= $deadline) {
            $error = DatabaseException::fromPdo($exception);
            $fail("Cannot connect to the database (error {$error->driverCode}, reference {$error->reference}).");
        }
        $say('Waiting for the database...');
        sleep(2);
    }
}

$server = DatabaseServer::detect($connection);
if (!$server->isSupported()) {
    $fail($server->label() . ' is not supported: the game needs ' . DatabaseServer::requirements() . ' or later.');
}
$say('Database server: ' . $server->label() . '.');

$migrator = new Migrator($connection, (string) $database['table_prefix']);
if (in_array('--status', $argv, true)) {
    $applied = $migrator->applied();
    $installed = $connection->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $installed->execute([$database['table_prefix'] . 'config']);
    if ($installed->fetchColumn() === false) {
        $say('Code version ' . Version::current() . ', no game installed in this database yet.');
        exit(3);
    }
    $say('Code version ' . Version::current() . ', database version ' . (Config::all()['game_version'] ?? 'unknown') . '.');
    foreach (Migrator::all() as $migration) {
        $say(sprintf('%-9s %s  %s', isset($applied[$migration->id()]) ? date('Y-m-d', $applied[$migration->id()]) : 'pending', $migration->id(), $migration->description()));
    }
    foreach (\Xmke\Xnova\Install\FilePermissions::problems(dirname(__DIR__)) as $problem) {
        $say('Permissions: ' . $problem);
    }
    exit($migrator->pending() === [] ? 0 : 2);
}

try {
    $applied = $migrator->migrate($say);
} catch (PDOException $exception) {
    $error = DatabaseException::fromPdo($exception);
    $code = $error->driverCode;
    $fail(match ($code) {
        1419 => 'Creating triggers needs log_bin_trust_function_creators=1 or the SUPER privilege.',
        1142, 1227 => 'The database account lacks a privilege (CREATE, CREATE VIEW, DROP, ALTER, INDEX, TRIGGER, REFERENCES...).',
        default => "Schema installation failed (database error {$code}).",
    } . " Reference {$error->reference}: {$error->summary()}");
} catch (RuntimeException $exception) {
    $fail($exception->getMessage());
}
$say($applied === []
    ? 'Database is up to date (version ' . Version::current() . ').'
    : count($applied) . ' migration(s) applied, database at version ' . Version::current() . '.');

if (!AdminAccount::exists()) {
    $adminName = $setting('XNOVIA_ADMIN_NAME');
    $adminEmail = $setting('XNOVIA_ADMIN_EMAIL');
    $adminPassword = $setting('XNOVIA_ADMIN_PASSWORD');
    if ($adminName === null || $adminEmail === null || $adminPassword === null) {
        $fail('The universe has no account yet: set XNOVIA_ADMIN_NAME, XNOVIA_ADMIN_EMAIL and XNOVIA_ADMIN_PASSWORD.');
    }
    AdminAccount::create($adminName, $adminEmail, $adminPassword, $setting('XNOVIA_ADMIN_PLANET', 'Homeworld'), $setting('XNOVIA_LANGUAGE', 'en'));
    $say("Administrator account \"{$adminName}\" created.");
}

$open = $setting('XNOVIA_OPEN_GAME');
if ($open === '0' || $open === '1') {
    Database::query(
        "UPDATE {{table}} SET config_value = ? WHERE universe_id = 1 AND config_name = 'game_disable'",
        'config',
        [$open === '1' ? '0' : '1']
    );
    Config::forgetCache();
    $say($open === '1' ? 'The game is open to players.' : 'The game is closed to players.');
}
