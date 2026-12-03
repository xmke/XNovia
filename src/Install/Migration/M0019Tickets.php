<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Support tickets and reports sent by the players (Admin\Tickets): a ticket and the messages
 * exchanged with the staff.
 */
final class M0019Tickets implements Migration
{
    public function id(): string
    {
        return '0019_tickets';
    }

    public function description(): string
    {
        return 'Support tickets and reports of the players (tickets, ticket_messages)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}tickets` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `category` VARCHAR(12) NOT NULL,
                `subject` VARCHAR(120) NOT NULL DEFAULT '',
                `reported_user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(10) NOT NULL DEFAULT 'open',
                `created_at` INT UNSIGNED NOT NULL,
                `updated_at` INT UNSIGNED NOT NULL,
                KEY `ticket_status` (`universe_id`, `status`, `updated_at`),
                KEY `ticket_player` (`universe_id`, `user_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}ticket_messages` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `ticket_id` BIGINT UNSIGNED NOT NULL,
                `author_id` BIGINT UNSIGNED NOT NULL,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `from_staff` TINYINT NOT NULL DEFAULT 0,
                `body` TEXT NOT NULL,
                `created_at` INT UNSIGNED NOT NULL,
                KEY `ticket_message` (`universe_id`, `ticket_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
