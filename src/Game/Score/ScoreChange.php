<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Score;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * Points earned or lost by a player, by category.
 *
 * A player's points are the resources (metal + crystal + deuterium) invested in what
 * they currently own: building and research levels, ships (including those in flight)
 * and defenses, divided by the "stat_settings" game setting. Each game event records
 * what it added or removed and applies the change to the player's statistics row.
 */
final class ScoreChange
{
    /** @var array<string, float> category => resources */
    private array $resources = [];

    /** @var array<string, int> category => levels or units */
    private array $counts = [];

    /** Resources needed for levels $from + 1 to $to of a building or research. */
    public static function levelRange(int $element, int $from, int $to): float
    {
        if ($to <= $from) {
            return 0.0;
        }
        $price = GameData::prices()[$element] ?? null;
        if ($price === null) {
            return 0.0;
        }
        $base = (float) ($price[Element::RESOURCE_METAL] + $price[Element::RESOURCE_CRYSTAL] + $price[Element::RESOURCE_DEUTERIUM]);
        $factor = (float) ($price['factor'] ?? 1);
        if (abs($factor - 1.0) < 1e-12) {
            return $base * ($to - $from);
        }
        // Level L costs base * factor^(L - 1): geometric series.
        return $base * ($factor ** $to - $factor ** $from) / ($factor - 1.0);
    }

    /** Resources needed for one ship or defense unit. */
    public static function unitPrice(int $element): float
    {
        $price = GameData::prices()[$element] ?? null;
        return $price === null ? 0.0 : (float) ($price[Element::RESOURCE_METAL] + $price[Element::RESOURCE_CRYSTAL] + $price[Element::RESOURCE_DEUTERIUM]);
    }

    /** A building or research going from level $from to level $to (lower when demolished). */
    public function levels(int $element, int $from, int $to): self
    {
        $category = ScoreCategory::of($element);
        if ($category === null || !$category->isLeveled() || $from === $to) {
            return $this;
        }
        $value = $to > $from ? self::levelRange($element, $from, $to) : -self::levelRange($element, $to, $from);
        return $this->add($category, $value, $to - $from);
    }

    /** Ships or defenses gained (positive count) or lost (negative count). */
    public function units(int $element, int|float|string $count): self
    {
        $count = (int) $count;
        $category = ScoreCategory::of($element);
        if ($category === null || $category->isLeveled() || $count === 0) {
            return $this;
        }
        return $this->add($category, self::unitPrice($element) * $count, $count);
    }

    /**
     * @param array<int, int|float|string> $units element => count
     */
    public function unitSet(array $units, int $sign = 1): self
    {
        foreach ($units as $element => $count) {
            $this->units((int) $element, $sign * (int) $count);
        }
        return $this;
    }

    /**
     * Units destroyed or consumed: what was there before minus what is left.
     *
     * @param array<int, int|float|string> $before element => count
     * @param array<int, int|float|string> $after element => count (missing types count as 0)
     */
    public function losses(array $before, array $after): self
    {
        foreach ($before as $element => $count) {
            $this->units((int) $element, (int) ($after[$element] ?? 0) - (int) $count);
        }
        return $this;
    }

    /**
     * Everything standing on a planet or moon: building levels, ships and defenses.
     *
     * @param array<string, mixed> $planet planets table row
     */
    public function planet(array $planet, int $sign = 1): self
    {
        foreach ([Element::TYPE_BUILDING, Element::TYPE_SHIP, Element::TYPE_DEFENSE] as $type) {
            foreach (GameData::elementsOfType($type) as $element) {
                $column = GameData::column($element);
                $amount = $column === null ? 0 : (int) ($planet[$column] ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                if ($type === Element::TYPE_BUILDING) {
                    $sign > 0 ? $this->levels($element, 0, $amount) : $this->levels($element, $amount, 0);
                } else {
                    $this->units($element, $sign * $amount);
                }
            }
        }
        return $this;
    }

    /**
     * Research levels of a player.
     *
     * @param array<string, mixed> $technologies users_tech row
     */
    public function research(array $technologies): self
    {
        foreach (GameData::elementsOfType(Element::TYPE_RESEARCH) as $element) {
            $column = GameData::column($element);
            $level = $column === null ? 0 : (int) ($technologies[$column] ?? 0);
            $this->levels($element, 0, $level);
        }
        return $this;
    }

    public function isEmpty(): bool
    {
        return $this->counts === [] && array_filter($this->resources, static fn (float $value): bool => $value != 0.0) === [];
    }

    /** Points of a category, for the current "stat_settings". */
    public function points(ScoreCategory $category): float
    {
        return ($this->resources[$category->value] ?? 0.0) / self::resourcesPerPoint();
    }

    public function count(ScoreCategory $category): int
    {
        return $this->counts[$category->value] ?? 0;
    }

    /** Points of all categories together. */
    public function totalPoints(): float
    {
        return array_sum(array_map($this->points(...), ScoreCategory::cases()));
    }

    /** Add the change to the player's statistics. */
    public function apply(int $userId): void
    {
        if ($userId <= 0 || $this->isEmpty()) {
            return;
        }
        $this->write($userId, true);
    }

    /** Replace the player's statistics with these values (full recalculation). */
    public function store(int $userId): void
    {
        $this->write($userId, false);
    }

    private function write(int $userId, bool $relative): void
    {
        $assignments = [];
        $parameters = [];
        $totalPoints = 0.0;
        $totalCount = 0;
        foreach (ScoreCategory::cases() as $category) {
            $points = $this->points($category);
            $count = $this->count($category);
            if ($relative && $points == 0.0 && $count === 0) {
                continue;
            }
            $assignments[] = self::assignment("{$category->value}_points", $relative);
            $assignments[] = self::assignment("{$category->value}_count", $relative);
            array_push($parameters, $points, $count);
            $totalPoints += $points;
            $totalCount += $count;
        }
        $assignments[] = self::assignment('total_points', $relative);
        $assignments[] = self::assignment('total_count', $relative);
        array_push($parameters, $totalPoints, $totalCount, $userId);

        Database::query(
            'UPDATE {{table}} SET ' . implode(', ', $assignments) . ' WHERE universe_id = {{universe}} AND id_owner = ? AND stat_type = 1',
            'statpoints',
            $parameters
        );
    }

    private static function assignment(string $column, bool $relative): string
    {
        // Clamped at 0: a race elsewhere in the game must not leave negative points behind.
        return $relative ? "`{$column}` = GREATEST(0, `{$column}` + ?)" : "`{$column}` = ?";
    }

    private function add(ScoreCategory $category, float $resources, int $count): self
    {
        $this->resources[$category->value] = ($this->resources[$category->value] ?? 0.0) + $resources;
        $this->counts[$category->value] = ($this->counts[$category->value] ?? 0) + $count;
        return $this;
    }

    private static function resourcesPerPoint(): float
    {
        return max(1.0, (float) ($GLOBALS['game_config']['stat_settings'] ?? 1000));
    }
}
