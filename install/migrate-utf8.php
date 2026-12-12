<?php


use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\DatabaseException;
use Xmke\Xnova\Install\Schema;
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../vendor/autoload.php';

if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Usage: php install/migrate-utf8.php [--apply]\n");
    exit(1);
}

try {
    $config = \Xmke\Xnova\Core\Config::installation()['global']['database'];
    $options = $config['options'];
    $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
    $plan = Schema::unicodeMigrationPlan($connection, $config['table_prefix']);
    foreach ($plan as $statement) {
        echo $statement, ";\n";
    }

    if ($plan === []) {
        echo "No XNova tables require conversion.\n";
    } elseif ($argc === 2) {
        Schema::applyUnicodeMigration($connection, $plan);
        echo count($plan), " XNova tables converted.\n";
    } else {
        echo "Preview only. Back up the database before running with --apply.\n";
    }
} catch (PDOException $exception) {
    $error = DatabaseException::fromPdo($exception);
    fwrite(STDERR, "Unicode migration failed (database error {$error->driverCode}, reference {$error->reference}): {$error->summary()}\n");
    exit(1);
}
