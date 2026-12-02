<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Admin\UserDeletion;
use Xmke\Xnova\Core\Database;

/**
 * Players who chose to leave the universe (options: delete_account) are deleted once their
 * delete_at time is reached. One request per hour does the check.
 */
final class PlayerCleanup
{
    public const int DELAY = 604800;
    private const int INTERVAL = 3600;

    public static function run(int $now): void
    {
        global $game_config;

        // Not due according to the settings of the request: no query (any claim clears the
        // settings cache, so the stored value is never older than this one).
        if ((int) ($game_config['players_cleaned_at'] ?? 0) > $now - self::INTERVAL) {
            return;
        }
        $claimed = Database::query(
            "UPDATE {{table}} SET config_value = ? WHERE universe_id = {{universe}} AND config_name = 'players_cleaned_at'
             AND CAST(config_value AS UNSIGNED) <= ?",
            'config', [(string) $now, $now - self::INTERVAL]
        )->rowCount() === 1;
        if (!$claimed) {
            if (Database::fetchColumn("SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND config_name = 'players_cleaned_at'", 'config') !== null) {
                return;
            }
            Database::query("INSERT IGNORE INTO {{table}} (universe_id, config_name, config_value) VALUES ({{universe}}, 'players_cleaned_at', ?)", 'config', [(string) $now]);
        }
        $leaving = Database::fetchAll(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND delete_account = 1 AND delete_at > 0 AND delete_at <= ? LIMIT 20',
            'users', [$now]
        );
        foreach ($leaving as $player) {
            UserDeletion::delete((int) $player['id']);
        }
    }
}
