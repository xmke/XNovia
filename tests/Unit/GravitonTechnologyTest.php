<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\ElementCost;
use Xmke\Xnova\Game\TechTree;

/** Graviton technology: research lab 12, no resources, 300,000 x 3^L energy produced (not consumed). */
final class GravitonTechnologyTest extends TestCase
{
    private array $savedConfig = [];

    protected function setUp(): void
    {
        $this->savedConfig = is_array($GLOBALS['game_config'] ?? null) ? $GLOBALS['game_config'] : [];
        $GLOBALS['game_config'] = ['game_speed' => 2500];
    }

    protected function tearDown(): void
    {
        $GLOBALS['game_config'] = $this->savedConfig;
    }

    public function testRequiresResearchLabTwelve(): void
    {
        self::assertFalse(TechTree::isAvailable([], ['laboratory' => 11], Element::ID_RESEARCH_GRAVITON_TECHNOLOGY));
        self::assertTrue(TechTree::isAvailable([], ['laboratory' => 12], Element::ID_RESEARCH_GRAVITON_TECHNOLOGY));
    }

    public function testBuyableWithEnoughEnergyProducedAndNoResources(): void
    {
        $user = ['vacation_mode' => 0, 'graviton_tech' => 0];
        // Values as PDO returns them; the mines use more energy than is left: only the production counts.
        $planet = ['metal' => '0', 'crystal' => '0', 'deuterium' => '0', 'energy_max' => '300000', 'energy_used' => '-250000', 'laboratory' => '12'];
        self::assertTrue(ElementCost::isBuyable($user, $planet, Element::ID_RESEARCH_GRAVITON_TECHNOLOGY));

        $planet['energy_max'] = '299999.9';
        self::assertFalse(ElementCost::isBuyable($user, $planet, Element::ID_RESEARCH_GRAVITON_TECHNOLOGY));
    }

    public function testEnergyRequirementTriplesPerLevelAndIsNotPaid(): void
    {
        $user = ['vacation_mode' => 0, 'graviton_tech' => 1];
        $planet = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0, 'energy_max' => 899999];
        self::assertFalse(ElementCost::isBuyable($user, $planet, Element::ID_RESEARCH_GRAVITON_TECHNOLOGY));
        $planet['energy_max'] = 900000;
        self::assertTrue(ElementCost::isBuyable($user, $planet, Element::ID_RESEARCH_GRAVITON_TECHNOLOGY));

        $price = ElementCost::price($user, $planet, Element::ID_RESEARCH_GRAVITON_TECHNOLOGY);
        self::assertSame([0.0, 0.0, 0.0, 900000.0], [$price['metal'], $price['crystal'], $price['deuterium'], $price['energy_max']]);
    }
}
