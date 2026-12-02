<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Calendar of the events (Admin\GameEvents): production, fleet speed or construction speed
 * multiplied between two dates.
 */
final class M0018GameEvents implements Migration
{
    public function id(): string
    {
        return '0018_game_events';
    }

    public function description(): string
    {
        return 'Calendar of the events: production or speed bonuses between two dates (game_events)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}game_events` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `type` VARCHAR(12) NOT NULL,
                `factor` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
                `title` VARCHAR(120) NOT NULL DEFAULT '',
                `starts_at` INT UNSIGNED NOT NULL,
                `ends_at` INT UNSIGNED NOT NULL,
                `created_by` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL,
                KEY `game_events_time` (`universe_id`, `ends_at`, `starts_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
