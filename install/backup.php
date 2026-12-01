<?php

declare(strict_types=1);

/**
 * Database backup (structure, data, triggers) to a gzip file:
 *
 *   php install/backup.php [directory]        default directory: backups/ at the project root
 *
 * Uses mariadb-dump or mysqldump (whichever is installed; both work with MySQL and MariaDB)
 * with the settings of config/config.php. Prints the path of the file written.
 * The Docker images run it before applying migrations when XNOVIA_BACKUP_DIR is set.
 */

use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Install\Executable;
use Xmke\Xnova\Version;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';

$directory = rtrim($argv[1] ?? dirname(__DIR__) . '/backups', '/\\');
if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
    fwrite(STDERR, "Cannot create {$directory}.\n");
    exit(1);
}

if (!function_exists('proc_open')) {
    fwrite(STDERR, "proc_open is disabled (disable_functions): run php -d disable_functions= install/backup.php\n");
    exit(1);
}

$dump = null;
foreach (['mariadb-dump', 'mysqldump'] as $candidate) {
    $path = Executable::find($candidate);
    if ($path !== null) {
        $dump = $path;
        break;
    }
}
if ($dump === null) {
    fwrite(STDERR, "Neither mariadb-dump nor mysqldump is installed.\n");
    exit(1);
}

$database = Config::installation()['global']['database'];
$options = $database['options'];
$host = $options['hostname'];
$port = '3306';
if (preg_match('/^(.+):(\d+)$/D', $host, $matches) && !str_contains($matches[1], ':')) {
    [$host, $port] = [$matches[1], $matches[2]];
}

$settings = Config::all();
$file = sprintf(
    '%s/xnovia-%s-%s.sql.gz',
    $directory,
    preg_replace('/[^0-9.]/', '', (string) ($settings['game_version'] ?? '')) ?: 'unversioned',
    date('Ymd-His')
);

$command = [$dump, '--host=' . $host, '--port=' . $port, '--user=' . $options['username'],
    '--single-transaction', '--triggers', '--routines', '--no-tablespaces', '--default-character-set=utf8mb4'];
if (str_contains(basename($dump), 'mariadb')) {
    // MariaDB clients verify the server certificate by default; database servers on a private
    // network (Docker) usually have a self-signed one.
    $command[] = '--skip-ssl-verify-server-cert';
}
$command[] = $options['database'];

$output = gzopen($file, 'wb6');
if ($output === false) {
    fwrite(STDERR, "Cannot write {$file}.\n");
    exit(1);
}
// The password goes through the environment, never the command line.
$process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['MYSQL_PWD' => $options['password']] + getenv());
if (!is_resource($process)) {
    fwrite(STDERR, "Cannot run {$dump}.\n");
    exit(1);
}
while (!feof($pipes[1])) {
    gzwrite($output, (string) fread($pipes[1], 1 << 16));
}
$errors = stream_get_contents($pipes[2]);
gzclose($output);
$status = proc_close($process);
if ($status !== 0) {
    @unlink($file);
    fwrite(STDERR, "Backup failed ({$status}): " . trim((string) $errors) . "\n");
    exit(1);
}
chmod($file, 0640); // holds password hashes
echo $file, PHP_EOL;
