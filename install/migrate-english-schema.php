<?php


use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Install\EnglishSchema;
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    $config = \Xmke\Xnova\Core\Config::installation();
    $database = $config['global']['database'];
    $options = $database['options'];
    $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
    $plan = EnglishSchema::plan($connection, $database['table_prefix']);
    if (!in_array('--apply', $argv, true)) {
        echo $plan === [] ? "Nothing to rename.\n" : implode(";\n", array_map(static fn (array $step): string => $step[0] . ($step[1] === [] ? '' : ' -- ' . json_encode($step[1])), $plan)) . ";\n\nRun again with --apply to execute.\n";
        exit(0);
    }
    echo EnglishSchema::migrate($connection, $database['table_prefix']), " statements applied.\n";
}
