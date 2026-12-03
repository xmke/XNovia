<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;

/**
 * Graduated sanctions (Admin\Sanctions): warnings, muted messaging and bans, with a preset
 * reason, the author, the end and the lifting.
 */
final class M0014Sanctions implements Migration
{
    public function id(): string
    {
        return '0014_sanctions';
    }

    public function description(): string
    {
        return 'Graduated sanctions: warnings, muted messaging, bans (sanctions)';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $connection->exec(
            "CREATE TABLE IF NOT EXISTS `{$prefix}sanctions` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `universe_id` INT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `type` VARCHAR(10) NOT NULL,
                `reason_code` VARCHAR(20) NOT NULL DEFAULT '',
                `reason` VARCHAR(255) NOT NULL DEFAULT '',
                `staff_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `staff_name` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL,
                `expires_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `lifted_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `lifted_by` VARCHAR(64) NOT NULL DEFAULT '',
                KEY `sanction_player` (`universe_id`, `user_id`, `type`),
                KEY `sanction_time` (`universe_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
}
