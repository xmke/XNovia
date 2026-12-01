<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use InvalidArgumentException;
use PDO;

/**
 * Ban list columns as long as the names and addresses they copy from the users table
 * (they used to be 11 and 20 characters long, and longer values made a ban fail).
 */
final class BannedSchema
{
    private const array LENGTHS = ['who' => 64, 'who2' => 64, 'author' => 64, 'email' => 64];

    public static function install(PDO $connection, string $prefix): void
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
        $lookup = $connection->prepare(
            'SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $lookup->execute([$prefix . 'banned']);
        $current = $lookup->fetchAll(PDO::FETCH_KEY_PAIR);
        $changes = [];
        foreach (self::LENGTHS as $column => $length) {
            if (isset($current[$column]) && (int) $current[$column] < $length) {
                $changes[] = "MODIFY `{$column}` VARCHAR({$length}) NOT NULL DEFAULT ''";
            }
        }
        if ($changes !== []) {
            $connection->exec("ALTER TABLE `{$prefix}banned` " . implode(', ', $changes));
        }
    }
}
