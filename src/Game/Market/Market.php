<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Market;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Features;

/**
 * Player market: a player offers an amount of one resource against an amount of another. The
 * offered resources leave the planet at publication (escrow) and come back if the offer is
 * cancelled; once accepted, each side's goods travel by a convoy that can be intercepted
 * (Market\Convoys).
 *
 * To keep the market from moving resources between accounts for free, the value of what is
 * offered must stay between half and twice the value of what is asked, at the merchant's rates
 * (1 crystal = 2 metal, 1 deuterium = 4 metal). Bounds, minimum amount and open offers are
 * settings of the universe (Game\Features, mkt_*); the values above are the defaults.
 */
final class Market
{
    public const array RESOURCES = ['metal', 'crystal', 'deuterium'];
    /** Value of each resource in metal (the merchant's rates). */
    public const array VALUE = ['metal' => 1, 'crystal' => 2, 'deuterium' => 4];
    public const int MAX_AMOUNT = 1000000000;

    public static function minAmount(): int
    {
        return Features::int('mkt_min_amount');
    }

    /** Open offers per player. */
    public static function maxOpen(): int
    {
        return Features::int('mkt_max_open');
    }

    /** Value of the offer against the value asked (1: the merchant's rates). */
    public static function ratio(string $offerResource, int $offerAmount, string $wantResource, int $wantAmount): float
    {
        return $offerAmount * self::VALUE[$offerResource] / max(1, $wantAmount * self::VALUE[$wantResource]);
    }

    /** Error code of an offer, '' when it is valid: resource, amount, ratio. */
    public static function validate(string $offerResource, int $offerAmount, string $wantResource, int $wantAmount): string
    {
        if (!in_array($offerResource, self::RESOURCES, true) || !in_array($wantResource, self::RESOURCES, true) || $offerResource === $wantResource) {
            return 'resource';
        }
        foreach ([$offerAmount, $wantAmount] as $amount) {
            if ($amount < self::minAmount() || $amount > self::MAX_AMOUNT) {
                return 'amount';
            }
        }
        $ratio = self::ratio($offerResource, $offerAmount, $wantResource, $wantAmount);
        return $ratio < Features::int('mkt_min_ratio') / 100 || $ratio > Features::int('mkt_max_ratio') / 100 ? 'ratio' : '';
    }

    /**
     * Publish an offer: the offered amount leaves the planet. '' or an error code: resource,
     * amount, ratio, max, funds.
     */
    public static function publish(int $userId, int $planetId, string $offerResource, int $offerAmount, string $wantResource, int $wantAmount, int $now): string
    {
        $error = self::validate($offerResource, $offerAmount, $wantResource, $wantAmount);
        if ($error !== '') {
            return $error;
        }
        return Database::transaction(static function () use ($userId, $planetId, $offerResource, $offerAmount, $wantResource, $wantAmount, $now): string {
            Database::query('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id = ? FOR UPDATE', 'users', [$userId]);
            $open = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM {{table}} WHERE universe_id = {{universe}} AND seller_id = ? AND status = 'open'",
                'market_offers', [$userId]
            );
            if ($open >= self::maxOpen()) {
                return 'max';
            }
            $column = Database::identifier($offerResource);
            $debited = Database::query(
                "UPDATE {{table}} SET {$column} = {$column} - ? WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 AND {$column} >= ?",
                'planets', [$offerAmount, $planetId, $userId, $offerAmount]
            )->rowCount() === 1;
            if (!$debited) {
                return 'funds';
            }
            Database::query(
                'INSERT INTO {{table}} (universe_id, seller_id, planet_id, offer_resource, offer_amount, want_resource, want_amount, created_at)
                 VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?)',
                'market_offers', [$userId, $planetId, $offerResource, $offerAmount, $wantResource, $wantAmount, $now]
            );
            return '';
        });
    }

    /** Cancel an open offer: the escrow goes back to its planet (or the home planet). */
    public static function cancel(int $userId, int $offerId, int $now): string
    {
        return Database::transaction(static function () use ($userId, $offerId, $now): string {
            $offer = Database::fetch(
                "SELECT planet_id, offer_amount, offer_resource
                     FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND seller_id = ? AND status = 'open' FOR UPDATE",
                'market_offers', [$offerId, $userId]
            );
            if ($offer === null) {
                return 'offer';
            }
            self::credit($userId, (int) $offer['planet_id'], [$offer['offer_resource'] => (int) $offer['offer_amount']]);
            Database::query(
                "UPDATE {{table}} SET status = 'cancelled', closed_at = ? WHERE universe_id = {{universe}} AND id = ?",
                'market_offers', [$now, $offerId]
            );
            return '';
        });
    }

    /**
     * Open offers of the other players, best rate first for the buyer (cheapest per unit).
     * @return list<array<string, mixed>>
     */
    public static function openOffers(int $userId, ?string $offerResource = null, int $limit = 50): array
    {
        $filter = $offerResource !== null && in_array($offerResource, self::RESOURCES, true) ? ' AND o.offer_resource = ?' : '';
        $parameters = $filter === '' ? [$userId] : [$userId, $offerResource];
        return Database::fetchAll(
            "SELECT o.id, o.offer_resource, o.offer_amount, o.want_resource, o.want_amount, o.created_at,
                 u.username AS seller_name, p.galaxy, p.system, p.planet
             FROM {{table}}market_offers AS o
             JOIN {{table}}users AS u ON u.id = o.seller_id AND u.universe_id = o.universe_id
             LEFT JOIN {{table}}planets AS p ON p.id = o.planet_id AND p.universe_id = o.universe_id
             WHERE o.universe_id = {{universe}} AND o.status = 'open' AND o.seller_id <> ?{$filter}
             ORDER BY o.offer_resource, o.want_amount / o.offer_amount, o.id
             LIMIT " . max(1, min(200, $limit)),
            '', $parameters
        );
    }

    /**
     * The player's offers, open first, then the 20 last closed.
     * @return list<array<string, mixed>>
     */
    public static function ownOffers(int $userId): array
    {
        return Database::fetchAll(
            "SELECT o.id, o.offer_resource, o.offer_amount, o.want_resource, o.want_amount, o.created_at, o.status,
                 p.galaxy, p.system, p.planet
                 FROM {{table}}market_offers AS o
             LEFT JOIN {{table}}planets AS p ON p.id = o.planet_id AND p.universe_id = o.universe_id
             WHERE o.universe_id = {{universe}} AND o.seller_id = ?
             ORDER BY o.status = 'open' DESC, o.id DESC LIMIT 25",
            '', [$userId]
        );
    }

    /**
     * Add resources to a planet of the player, or to his home planet if he no longer owns it.
     * @param array<string, int> $amounts
     */
    public static function credit(int $userId, int $planetId, array $amounts): void
    {
        $owned = Database::fetchColumn(
            'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0',
            'planets', [$planetId, $userId]
        );
        $target = $owned !== null ? (int) $owned
            : (int) Database::fetchColumn('SELECT id_planet FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$userId]);
        $sets = [];
        $values = [];
        foreach ($amounts as $resource => $amount) {
            if (in_array($resource, self::RESOURCES, true) && $amount > 0) {
                $column = Database::identifier($resource);
                $sets[] = "{$column} = {$column} + ?";
                $values[] = $amount;
            }
        }
        if ($sets !== [] && $target > 0) {
            Database::query('UPDATE {{table}} SET ' . implode(', ', $sets) . ' WHERE universe_id = {{universe}} AND id = ?', 'planets', [...$values, $target]);
        }
    }
}
