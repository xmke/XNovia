<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/**
 * Player records (users table rows).
 */
final class Player
{
    /**
     * The player row completed with its research levels (users_tech) when they are missing.
     *
     * @param array<string, mixed>|mixed $player
     * @return array<string, mixed>|mixed
     */
    public static function withTechnology(mixed $player): mixed
    {
        if (!is_array($player) || !isset($player['id']) || array_key_exists('spy_tech', $player)) {
            return $player;
        }
        return $player + (Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `uid` = ? LIMIT 1;', 'users_tech', [$player['id']]) ?? []);
    }
}
