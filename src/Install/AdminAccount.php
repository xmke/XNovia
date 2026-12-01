<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use SensitiveParameter;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Core\Database;

/**
 * First administrator account of a new universe, with its home planet at 1:1:1.
 */
final class AdminAccount
{
    public static function exists(): bool
    {
        return Database::fetchColumn('SELECT 1 FROM {{table}} LIMIT 1', 'users') !== null;
    }

    public static function create(string $name, string $email, #[SensitiveParameter] string $password, string $planetName): void
    {
        $now = time();
        Database::transaction(static function () use ($name, $email, $password, $planetName, $now): void {
            Database::query(
                "INSERT INTO {{table}} SET `id` = 1, `username` = ?, `email` = ?, `authlevel` = 3, `id_planet` = 1,
                 `galaxy` = 1, `system` = 1, `planet` = 1, `current_planet` = 1, `register_time` = ?, `password` = ?",
                'users',
                [$name, $email, $now, Authentication::hash($password)]
            );
            Database::query(
                "INSERT INTO {{table}} SET `name` = ?, `id_owner` = 1, `galaxy` = 1, `system` = 1, `planet` = 1,
                 `last_update` = ?, `planet_type` = 1, `image` = 'normaltempplanet02', `diameter` = 12750,
                 `field_max` = 163, `temp_min` = 47, `temp_max` = 87,
                 `metal` = 500, `metal_perhour` = 0, `metal_max` = 1000000,
                 `crystal` = 500, `crystal_perhour` = 0, `crystal_max` = 1000000,
                 `deuterium` = 500, `deuterium_perhour` = 0, `deuterium_max` = 1000000",
                'planets',
                [$planetName, $now]
            );
            Database::query('INSERT INTO {{table}} SET `galaxy` = 1, `system` = 1, `planet` = 1, `id_planet` = 1', 'galaxy');
            Database::query(
                "UPDATE {{table}} SET `config_value` = '1'
                 WHERE `config_name` IN ('LastAssignedGalaxyPos', 'LastAssignedSystemPos', 'LastAssignedPlanetPos')",
                'config'
            );
            Database::query("UPDATE {{table}} SET `config_value` = `config_value` + 1 WHERE `config_name` = 'users_amount' LIMIT 1", 'config');
        });
        \Xmke\Xnova\Core\Config::forgetCache();
    }
}
