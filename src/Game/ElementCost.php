<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;
use PDO;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Game\VacationMode;

/**
 * Prices and construction times of buildings, research, ships and defenses.
 */
final class ElementCost
{
    /** Resources an element can cost, in display order. */
    public const RESOURCES = [
        Element::RESOURCE_METAL,
        Element::RESOURCE_CRYSTAL,
        Element::RESOURCE_DEUTERIUM,
        'energy_max',
    ];

    /**
     * Current level of $element: the planet's building or the player's research.
     */
    public static function level(?array $user, ?array $planet, int $element): int
    {
        $column = GameData::column($element);
        if ($column === null) {
            return 0;
        }
        if (isset($planet[$column])) {
            return (int) $planet[$column];
        }
        return (int) ($user[$column] ?? 0);
    }

    /**
     * Price of the next level ($incremental) or of one unit; demolishing costs half.
     *
     * @return array{metal: float, crystal: float, deuterium: float, energy_max: float}
     */
    public static function cost(?array $user, ?array $planet, int $element, bool $incremental = true, bool $forDestroy = false): array
    {
        $price = GameData::prices()[$element] ?? [];
        $factor = $incremental ? ((float) ($price[Element::RESOURCE_MULTIPLIER] ?? 1)) ** self::level($user, $planet, $element) : 1.0;

        $cost = [];
        foreach (self::RESOURCES as $resource) {
            $amount = floor((float) ($price[$resource] ?? 0) * $factor);
            $cost[$resource] = $forDestroy ? floor($amount / 2) : $amount;
        }
        return $cost;
    }

    /**
     * What the player pays: cost() with the sale of the universe on metal, crystal and deuterium
     * (Sales). Demolitions are not on sale. $discount: a discount already paid (refunds).
     *
     * cost() stays the value of the element (points, experience).
     *
     * @return array{metal: float, crystal: float, deuterium: float, energy_max: float}
     */
    public static function price(?array $user, ?array $planet, int $element, bool $incremental = true, bool $forDestroy = false, ?int $discount = null): array
    {
        $cost = self::cost($user, $planet, $element, $incremental, $forDestroy);
        $discount = $forDestroy ? 0 : ($discount ?? Sales::discount($element));
        foreach ([Element::RESOURCE_METAL, Element::RESOURCE_CRYSTAL, Element::RESOURCE_DEUTERIUM] as $resource) {
            $cost[$resource] = Sales::apply($cost[$resource], $discount);
        }
        return $cost;
    }

    /**
     * Whether the planet holds enough resources to pay price() (exact arithmetic for very high levels).
     */
    public static function isBuyable(array $user, array $planet, int $element, bool $incremental = true, bool $forDestroy = false): bool
    {
        $discount = $forDestroy ? 0 : Sales::discount($element);
        if (VacationMode::isActive($user)) {
            return false;
        }
        $price = GameData::prices()[$element] ?? [];
        $level = self::level($user, $planet, $element);
        foreach (self::RESOURCES as $resource) {
            $base = (string) ($price[$resource] ?? 0);
            if (bccomp($base, '0') === 0) {
                continue;
            }
            $cost = $incremental
                ? bcmul($base, bcpow((string) $price[Element::RESOURCE_MULTIPLIER], (string) $level, 10), 0)
                : $base;
            if ($forDestroy) {
                $cost = bcdiv($cost, '2', 0);
            }
            if ($resource !== 'energy_max') {
                $cost = Sales::applyExact($cost, $discount);
            }
            if (bccomp($cost, number_format((float) ($planet[$resource] ?? 0), 0, '.', '')) > 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Construction time in seconds of the next level, or of $level when given.
     */
    public static function buildTime(array $user, array $planet, int $element, ?int $level = null): int
    {
        $price = GameData::prices()[$element] ?? [];
        $speed = (float) (Config::all()['game_speed'] ?? 2500);
        $costLevel = $level === null ? self::level($user, $planet, $element) : $level - 1;
        $factor = ((float) ($price[Element::RESOURCE_MULTIPLIER] ?? 1)) ** $costLevel;
        $levelCost = floor((float) ($price[Element::RESOURCE_METAL] ?? 0) * $factor) + floor((float) ($price[Element::RESOURCE_CRYSTAL] ?? 0) * $factor);
        $unitCost = (float) ($price[Element::RESOURCE_METAL] ?? 0) + (float) ($price[Element::RESOURCE_CRYSTAL] ?? 0);
        $nanites = 0.5 ** self::planetLevel($planet, Element::ID_BUILDING_NANITE_FACTORY);

        if (GameData::isOfType($element, Element::TYPE_BUILDING)) {
            $hours = ($levelCost / $speed) * (1 / (self::planetLevel($planet, Element::ID_BUILDING_ROBOTIC_FACTORY) + 1)) * $nanites;
            $bonus = 1 - (int) ($user['rpg_constructor'] ?? 0) * 0.1;
        } elseif (GameData::isOfType($element, Element::TYPE_RESEARCH)) {
            // OGame: (metal + crystal) / (1000 * (1 + lab)) hours at speed 1 (game_speed 2500).
            $hours = ($levelCost / ($speed * 0.4)) / (self::researchLabLevel($user, $planet) + 1);
            $bonus = 1 - (int) ($user['rpg_scientist'] ?? 0) * 0.1;
        } elseif (GameData::isOfType($element, Element::TYPE_DEFENSE)) {
            $hours = ($unitCost / $speed) * (1 / (self::planetLevel($planet, Element::ID_BUILDING_SHIPYARD) + 1)) * $nanites;
            $bonus = 1 - (int) ($user['rpg_defender'] ?? 0) * 0.375;
        } elseif (GameData::isOfType($element, Element::TYPE_SHIP)) {
            $hours = ($unitCost / $speed) * (1 / (self::planetLevel($planet, Element::ID_BUILDING_SHIPYARD) + 1)) * $nanites;
            $bonus = 1 - (int) ($user['rpg_technocrat'] ?? 0) * 0.05;
        } else {
            return 1;
        }
        return max(1, (int) floor(($hours * 60 * 60) * $bonus));
    }

    /**
     * Effective laboratory level: the current lab plus, with the intergalactic
     * research network, the best labs of as many other colonies as its level.
     */
    public static function researchLabLevel(array $user, array $planet): int
    {
        $labLevel = self::planetLevel($planet, Element::ID_BUILDING_RESEARCH_LAB);
        $network = (int) ($user[GameData::column(Element::ID_RESEARCH_INTERGALACTIC_RESEARCH_NETWORK)] ?? 0);
        if ($network < 1 || !isset($user['id'], $planet['id'])) {
            return $labLevel;
        }
        $column = Database::identifier((string) GameData::column(Element::ID_BUILDING_RESEARCH_LAB));
        $labs = Database::query(
            "SELECT {$column} FROM {{table}} WHERE universe_id = {{universe}} AND id_owner = ? AND id <> ? ORDER BY {$column} DESC LIMIT ?;",
            'planets',
            [$user['id'], $planet['id'], $network],
        );
        return $labLevel + array_sum(array_map('intval', $labs->fetchAll(PDO::FETCH_COLUMN)));
    }

    private static function planetLevel(array $planet, int $element): int
    {
        return (int) ($planet[GameData::column($element)] ?? 0);
    }
}
