<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Install\Schema;

/**
 * Officers, settings and message counters out of users; ships and defenses out of planets
 * (migration 0026). The column lists of the code must match the game data and the schema.
 */
final class SplitTablesTest extends TestCase
{
    /** @return list<string> */
    private static function columnsOf(string $type): array
    {
        return array_map(static fn (int $element): string => (string) GameData::column($element), GameData::elementsOfType($type));
    }

    public function testUnitTablesHoldEveryShipAndDefense(): void
    {
        self::assertSame(self::columnsOf(Element::TYPE_SHIP), PlanetUnits::SHIPS);
        self::assertSame(self::columnsOf(Element::TYPE_DEFENSE), PlanetUnits::DEFENSES);
    }

    public function testPlayerTablesHoldEveryOfficerAndMessageCounter(): void
    {
        $officers = self::columnsOf(Element::TYPE_OFFICER);
        self::assertEqualsCanonicalizing([...$officers, 'rpg_points'], Player::RPG);

        global $messfields;
        require dirname(__DIR__, 2) . '/includes/vars.php';
        $counters = array_values(array_diff($messfields, ['new_message']));
        self::assertEqualsCanonicalizing($counters, Player::MNL);
        self::assertContains('new_message', $messfields);
    }

    public function testNewInstallationsCreateTheSplitSchema(): void
    {
        $definitions = Schema::definitions();
        $tables = [
            'users_rpg' => Player::RPG, 'users_settings' => Player::SETTINGS, 'users_mnl' => Player::MNL,
            'planets_ships' => PlanetUnits::SHIPS, 'planets_defense' => PlanetUnits::DEFENSES,
        ];
        foreach ($tables as $table => $columns) {
            $parent = str_starts_with($table, 'users') ? 'users' : 'planets';
            foreach ($columns as $column) {
                self::assertStringContainsString("`{$column}`", $definitions['tables'][$table], $table);
                self::assertStringNotContainsString("`{$column}`", $definitions['tables'][$parent], $parent);
            }
            self::assertStringContainsString('ON DELETE CASCADE', $definitions['foreignKeys'][$table][1]);
        }
        $triggers = implode("\n", $definitions['triggers']);
        self::assertStringContainsString('CREATE TRIGGER `player_rows_add` AFTER INSERT ON `{{table}}users`', $triggers);
        self::assertStringContainsString('CREATE TRIGGER `planet_units_add` AFTER INSERT ON `{{table}}planets`', $triggers);
        self::assertContains('0026_split_players_and_planets', array_map(static fn ($m): string => $m->id(), Migrator::all()));
    }

    public function testUpdatesJoinOnlyTheTablesTheyChange(): void
    {
        self::assertSame('{{table}}planets AS p', PlanetUnits::updateTarget(['metal', 'b_hangar_id']));
        self::assertSame(PlanetUnits::JOIN_SHIPS, PlanetUnits::updateTarget(['metal', 'light_fighter']));
        self::assertSame(PlanetUnits::JOIN_DEFENSE, PlanetUnits::updateTarget(['interplanetary_missile']));
        self::assertSame(PlanetUnits::JOIN, PlanetUnits::updateTarget(['cruiser', 'gauss_cannon']));
    }
}
