<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/** Static game tables (includes/data/*.php), each loaded once per request. */
final class GameData
{
    /** @var array<string, array> */
    private static array $tables = [];

    /** @return array<int, string> element id => database column */
    public static function columns(): array
    {
        return self::load('fields-alias');
    }

    public static function column(int $element): ?string
    {
        return self::columns()[$element] ?? null;
    }

    /** @return array<int, array> element id => price data */
    public static function prices(): array
    {
        return self::load('prices');
    }

    /** @return array<int, array<int, int>> element id => [required element id => level] */
    public static function requirements(): array
    {
        return self::load('requirements');
    }

    /** @return array<int, array> element id => shield, attack and rapid-fire data */
    public static function combat(): array
    {
        return self::load('combat');
    }

    /** @return array<int, array> element id => production formulas */
    public static function production(): array
    {
        return self::load('production');
    }

    /** @return array<string, array<int, int>> element type => element ids */
    public static function types(): array
    {
        return self::load('types');
    }

    /** @return array<int, int> */
    public static function elementsOfType(string $type): array
    {
        return self::types()[$type] ?? [];
    }

    public static function isOfType(int $element, string $type): bool
    {
        return in_array($element, self::elementsOfType($type), true);
    }

    /** SQL columns read by loops over the element catalogue. */
    public static function selectColumns(string ...$types): string
    {
        $columns = [];
        foreach ($types as $type) {
            foreach (self::elementsOfType($type) as $element) {
                $columns[] = Database::identifier((string) self::column($element));
            }
        }
        return implode(', ', $columns);
    }

    private static function load(string $name): array
    {
        if (!in_array($name, ['fields-alias', 'prices', 'requirements', 'combat', 'production', 'types'], true)) {
            throw new \InvalidArgumentException('Unknown game data table.');
        }
        return self::$tables[$name] ??= require dirname(__DIR__, 2) . '/includes/data/' . $name . '.php';
    }
}
