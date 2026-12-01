<?php

declare(strict_types=1);

namespace Xmke\Xnova\Lobby;

use RuntimeException;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;

/**
 * The player an account gets when it joins a universe: users row and home planet.
 */
final class PlayerFactory
{
    /** In-game names: letters, digits, "_" and "-". */
    public const string NAME_PATTERN = '/\A[\p{L}\p{M}\p{N}_-]{3,20}\z/u';
    public const string PLANET_PATTERN = '/\A[\p{L}\p{M}\p{N} _-]{1,20}\z/u';

    public static function nameTaken(int $universe, string $name): bool
    {
        return Universe::within($universe, static fn (): bool => Database::fetchColumn(
            'SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND username = ? LIMIT 1', 'users', [$name]
        ) !== null);
    }

    /**
     * Create the player of $account in $universe, with its home planet; returns the player id.
     *
     * @param array<string, mixed> $account
     */
    public static function create(int $universe, array $account, string $name, string $planetName): int
    {
        global $game_config;

        // Planets get the production settings of their universe (PlanetFactory reads $game_config).
        $requestSettings = $game_config;
        $game_config = Config::forUniverse($universe);
        try {
            return Universe::within($universe, static function () use ($account, $name, $planetName, $game_config): int {
                return Database::transaction(static function () use ($account, $name, $planetName, $game_config): int {
                    Database::query(
                        'INSERT INTO {{table}} SET universe_id = {{universe}}, account_id = ?, username = ?, lang = ?,
                         authlevel = ?, user_lastip = ?, register_time = ?, id_planet = 0',
                        'users',
                        [$account['id'], $name, $account['lang'], (int) $account['lobby_admin'] === 1 ? LEVEL_ADMIN : LEVEL_PLAYER,
                            (string) ($_SERVER['REMOTE_ADDR'] ?? ''), time()]
                    );
                    $playerId = Database::lastInsertId();
                    [$galaxy, $system, $position] = self::homePosition($game_config);
                    PlanetFactory::createPlanet($galaxy, $system, $position, $playerId, $planetName, true);
                    $planetId = (int) Database::fetchColumn(
                        'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id_owner = ? LIMIT 1', 'planets', [$playerId]
                    );
                    Database::query(
                        'UPDATE {{table}} SET id_planet = ?, current_planet = ?, galaxy = ?, `system` = ?, planet = ?
                         WHERE universe_id = {{universe}} AND id = ?',
                        'users', [$planetId, $planetId, $galaxy, $system, $position, $playerId]
                    );
                    Database::query(
                        "UPDATE {{table}} SET config_value = config_value + 1 WHERE universe_id = {{universe}} AND config_name = 'users_amount'",
                        'config'
                    );
                    Language::load('reg');
                    $text = $GLOBALS['lang'];
                    Mailbox::send($playerId, 0, time(), 1, $text['sender_message_ig'], $text['subject_message_ig'], $text['text_message_ig']);
                    return $playerId;
                });
            });
        } finally {
            $game_config = $requestSettings;
        }
    }

    /**
     * Free home position: new players fill the systems three by three from the last position
     * given (settings LastAssigned*), on a random slot between 4 and 12.
     *
     * @param array<string, string> $settings settings of the universe
     * @return array{int, int, int}
     */
    private static function homePosition(array $settings): array
    {
        $galaxies = max(1, (int) $settings['max_galaxy']);
        $systems = max(1, (int) $settings['max_system']);
        $slots = max(1, (int) $settings['max_planet']);
        $galaxy = min(max(1, (int) $settings['LastAssignedGalaxyPos']), $galaxies);
        $system = min(max(1, (int) $settings['LastAssignedSystemPos']), $systems);
        $count = max(1, (int) $settings['LastAssignedPlanetPos']);
        for ($attempt = 0; $attempt < $galaxies * $systems * 3; $attempt++) {
            $position = random_int(min(4, $slots), min(12, $slots));
            [$candidate, $count] = [[$galaxy, $system, $position], $count + 1];
            if ($count > 3) {
                $count = 1;
                if (++$system > $systems) {
                    $system = 1;
                    $galaxy = $galaxy % $galaxies + 1;
                }
            }
            $taken = Database::fetchColumn(
                'SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ? LIMIT 1',
                'planets', $candidate
            );
            if ($taken === null) {
                foreach (['LastAssignedGalaxyPos' => $galaxy, 'LastAssignedSystemPos' => $system, 'LastAssignedPlanetPos' => $count] as $key => $value) {
                    Config::set($key, $value);
                }
                return $candidate;
            }
        }
        throw new RuntimeException('The universe is full.');
    }
}
