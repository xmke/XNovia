<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/**
 * Sales organised by the administrators of a universe: a discount (percent) on the purchase
 * price of each building, research, ship and defense, and on the merchant.
 *
 * Discounts are settings of the universe (config table): "sale_<element id>" and "sale_merchant".
 */
final class Sales
{
    public const string MERCHANT = 'merchant';
    /** Highest discount: nothing is ever free. */
    public const int MAX = 95;

    /** Element types that can be on sale, in the order of the administration page (missiles are defenses). */
    public const array TYPES = [Element::TYPE_BUILDING, Element::TYPE_RESEARCH, Element::TYPE_SHIP, Element::TYPE_DEFENSE];

    /** Discount in percent of an element (id) or of the merchant (MERCHANT) in the current universe. */
    public static function discount(int|string $item): int
    {
        return self::clamp(self::settings()['sale_' . $item] ?? 0);
    }

    /** Valid discount from a stored or typed value: whole percent between 0 and MAX, else 0. */
    public static function clamp(mixed $value): int
    {
        $percent = filter_var($value, FILTER_VALIDATE_INT);
        return $percent === false ? 0 : max(0, min(self::MAX, $percent));
    }

    /** Amount to pay with a discount (rounded down, as the prices). */
    public static function apply(float $amount, int $discount): float
    {
        return $discount > 0 ? floor($amount * (100 - $discount) / 100) : $amount;
    }

    /** Same as apply() on a whole number written as a string (very high levels, bcmath). */
    public static function applyExact(string $amount, int $discount): string
    {
        return $discount > 0 ? bcdiv(bcmul($amount, (string) (100 - $discount)), '100', 0) : $amount;
    }

    /** Whether at least one discount is set in the current universe. */
    public static function anyActive(): bool
    {
        foreach (self::settings() as $name => $value) {
            if (str_starts_with((string) $name, 'sale_') && self::clamp($value) > 0) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string, string> settings of the universe of the request (front controller) */
    private static function settings(): array
    {
        return is_array($GLOBALS['game_config'] ?? null) ? $GLOBALS['game_config'] : [];
    }
}
