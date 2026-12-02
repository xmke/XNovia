<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Journal of the staff actions (Admin\StaffLog): who did what, to whom, when and from where.
 */
final class M0013StaffLog implements Migration
{
    public function id(): string
    {
        return '0013_staff_log';
    }

    public function description(): string
    {
        return 'Journal of the staff actions (staff_log)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}staff_log` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `staff_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `staff_name` VARCHAR(64) NOT NULL DEFAULT '',
                `action` VARCHAR(40) NOT NULL,
                `target_type` VARCHAR(20) NOT NULL DEFAULT '',
                `target_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `target_label` VARCHAR(128) NOT NULL DEFAULT '',
                `details` TEXT NULL,
                `ip` VARCHAR(45) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL,
                KEY `staff_log_time` (`universe_id`, `created_at`),
                KEY `staff_log_target` (`universe_id`, `target_type`, `target_id`),
                KEY `staff_log_staff` (`universe_id`, `staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
