<?php

function installAuthenticationSchema(PDO $connection, string $prefix): void
{
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
        throw new InvalidArgumentException('Invalid database table prefix.');
    }

    $lookup = $connection->prepare(
        "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'password'"
    );
    $lookup->execute([$prefix . 'users']);
    $length = $lookup->fetchColumn();
    if ($length === false) {
        throw new RuntimeException('The users table is missing.');
    }
    if ((int) $length < 255) {
        $connection->exec("ALTER TABLE `{$prefix}users` MODIFY password VARCHAR(255) NOT NULL DEFAULT ''");
    }
    $emailColumn = $connection->prepare(
        "SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'verified_email'"
    );
    $emailColumn->execute([$prefix . 'users']);
    if ($emailColumn->fetchColumn() === false) {
        $connection->exec("ALTER TABLE `{$prefix}users`
            ADD verified_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
            ADD UNIQUE KEY unique_verified_email (verified_email)");
    }
    $connection->exec(
        "CREATE TABLE IF NOT EXISTS `{$prefix}auth_tokens` (
            user_id BIGINT UNSIGNED NOT NULL,
            purpose VARCHAR(8) CHARACTER SET ascii NOT NULL,
            token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            password_version CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            expires_at BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (user_id, purpose),
            UNIQUE KEY token_lookup (purpose, token_hash)
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $connection->exec(
        "CREATE TABLE IF NOT EXISTS `{$prefix}auth_attempts` (
            bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
            attempts SMALLINT UNSIGNED NOT NULL,
            expires_at BIGINT UNSIGNED NOT NULL,
            KEY attempt_expiry (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/../db/mysql.php';
    try {
        $config = \Xmke\Xnova\Core\Config::installation();
        $database = $config['global']['database'];
        $options = $database['options'];
        $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
        installAuthenticationSchema($connection, $database['table_prefix']);
        echo "Authentication schema ready.\n";
    } catch (Throwable $exception) {
        fwrite(STDERR, "Authentication schema migration failed.\n");
        exit(1);
    }
}
