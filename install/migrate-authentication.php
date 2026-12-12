<?php


use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\DatabaseException;
use Xmke\Xnova\Install\AuthenticationSchema;
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    try {
        $config = \Xmke\Xnova\Core\Config::installation();
        $database = $config['global']['database'];
        $options = $database['options'];
        $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
        AuthenticationSchema::install($connection, $database['table_prefix']);
        echo "Authentication schema ready.\n";
    } catch (Throwable $exception) {
        $error = DatabaseException::find($exception);
        fwrite(STDERR, 'Authentication schema migration failed' . ($error === null
            ? ': ' . $exception::class . ': ' . $exception->getMessage()
            : " (database error {$error->driverCode}, reference {$error->reference}): {$error->summary()}") . ".\n");
        exit(1);
    }
}
