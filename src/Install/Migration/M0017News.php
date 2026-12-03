<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * News banner of the game pages (Admin\Announcements): messages of the staff shown between two
 * dates. The scheduled maintenance is kept in the settings (maintenance_start, maintenance_end,
 * maintenance_reason).
 */
final class M0017News implements Migration
{
    public function id(): string
    {
        return '0017_news';
    }

    public function description(): string
    {
        return 'News banner of the game pages (news)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}news` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `title` VARCHAR(120) NOT NULL DEFAULT '',
                `body` TEXT NULL,
                `level` VARCHAR(10) NOT NULL DEFAULT 'info',
                `starts_at` INT UNSIGNED NOT NULL,
                `ends_at` INT UNSIGNED NOT NULL,
                `created_by` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL,
                KEY `news_time` (`universe_id`, `ends_at`, `starts_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
