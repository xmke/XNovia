<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/**
 * Sales organised by the administrators of a universe: a discount (percent) on the purchase
 * price of each building, research, ship and defense, and on the merchant.
 *
 * Discounts are settings of the universe (config table): "sale_<element id>", "sale_merchant" and
 * "sale_all" (everything at once; an item gets the higher of its own and this one). They only
 * apply until "sale_ends_at" (timestamp set by the administrator): the sales end by themselves.
 */
final class Sales
{
    public const string MERCHANT = 'merchant';
    /** Discount on everything at once. */
    public const string ALL = 'all';
    /** Setting holding the end of the sales (timestamp, 0: no sale). */
    public const string ENDS_AT = 'sale_ends_at';
    /** Highest discount: nothing is ever free. */
    public const int MAX = 95;

    /** Element types that can be on sale, in the order of the administration page (missiles are defenses). */
    public const array TYPES = [Element::TYPE_BUILDING, Element::TYPE_RESEARCH, Element::TYPE_SHIP, Element::TYPE_DEFENSE];

    /**
     * Discount in percent to apply now on an element (id) or on the merchant (MERCHANT) in the
     * current universe: 0 once the end date has passed.
     */
    public static function discount(int|string $item, ?int $now = null): int
    {
        if (!self::isRunning($now)) {
            return 0;
        }
        return max(self::configured($item), self::configured(self::ALL));
    }

    /** Discount set for an item (or ALL), whatever the end date (administration page). */
    public static function configured(int|string $item): int
    {
        return self::clamp(self::settings()['sale_' . $item] ?? 0);
    }

    /** End of the sales (timestamp), 0 when none is set. */
    public static function endsAt(): int
    {
        return max(0, (int) (self::settings()[self::ENDS_AT] ?? 0));
    }

    /** Whether the end date of the sales is still to come. */
    public static function isRunning(?int $now = null): bool
    {
        return self::endsAt() > ($now ?? time());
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

    /** Whether at least one discount applies now in the current universe. */
    public static function anyActive(?int $now = null): bool
    {
        if (!self::isRunning($now)) {
            return false;
        }
        foreach (self::settings() as $name => $value) {
            if ($name !== self::ENDS_AT && str_starts_with((string) $name, 'sale_') && self::clamp($value) > 0) {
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
