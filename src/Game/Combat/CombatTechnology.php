<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * Combat research of one side: +10 % per level of weapons, shielding and armour,
 * plus the admiral officer (+5 % per level on all three) and the attack bonus of the commander
 * leading the fleet (Game\Fleet\FleetCommanders).
 */
final readonly class CombatTechnology
{
    public function __construct(
        public int $weapons = 0,
        public int $shielding = 0,
        public int $armour = 0,
        public int $admiral = 0,
        public float $attackBonus = 0.0,
    ) {
    }

    /**
     * @param array<string, mixed> $research users_tech row
     * @param array<string, mixed> $player users row
     */
    public static function fromPlayer(array $research, array $player): self
    {
        $level = static fn (int $element): int => (int) ($research[GameData::column($element)] ?? 0);

        return new self(
            weapons: $level(Element::ID_RESEARCH_WEAPON_TECHNOLOGY),
            shielding: $level(Element::ID_RESEARCH_SHIELDING_TECHNOLOGY),
            armour: $level(Element::ID_RESEARCH_ARMOUR_TECHNOLOGY),
            admiral: (int) ($player['rpg_admiral'] ?? 0),
        );
    }

    public function attackFactor(): float
    {
        return 1 + 0.1 * $this->weapons + 0.05 * $this->admiral + $this->attackBonus;
    }

    /** The same research with the attack bonus of a fleet commander (fraction, 0.03 per point). */
    public function withAttackBonus(float $bonus): self
    {
        return new self($this->weapons, $this->shielding, $this->armour, $this->admiral, $bonus);
    }

    public function shieldFactor(): float
    {
        return 1 + 0.1 * $this->shielding + 0.05 * $this->admiral;
    }

    public function hullFactor(): float
    {
        return 1 + 0.1 * $this->armour + 0.05 * $this->admiral;
    }
}
