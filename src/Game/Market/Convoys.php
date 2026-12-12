<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Market;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Mailbox;

/**
 * Convoys of the player market: when an offer is accepted, the Stellar Lanes Company sends two
 * real fleets of large cargos, owned by nobody (fleet_owner 0, mission CONVOY): the seller's
 * goods to the buyer's planet, the buyer's payment to the seller's planet. They fly at the speed
 * set for the universe (mkt_convoy_speed, full speed by default) without drive research; the buyer pays the deuterium of both. A convoy has no return
 * trip: its cargos are the Company's and leave once unloaded.
 */
final class Convoys
{
    public const int MISSION = 12;
    /** Large cargo. */
    public const int SHIP = 203;

    public static function ships(int $amount): int
    {
        $capacity = (int) (GameData::prices()[self::SHIP]['capacity'] ?? 25000);
        return max(1, (int) ceil($amount / max(1, $capacity)));
    }

    /**
     * Flight of a convoy between two planets.
     * @param array<string, mixed> $from planets row (galaxy, system, planet)
     * @param array<string, mixed> $to
     * @return array{duration: int, fuel: int, distance: int}
     */
    public static function flight(array $from, array $to, int $amount): array
    {
        $distance = Navigation::distance((int) $from['galaxy'], (int) $to['galaxy'], (int) $from['system'], (int) $to['system'], (int) $from['planet'], (int) $to['planet']);
        $factor = Navigation::speedFactor();
        $speed = Features::int('mkt_convoy_speed');
        $duration = Navigation::duration($speed, Navigation::shipSpeed(self::SHIP, []), $distance, $factor);
        $fuel = Navigation::consumption([self::SHIP => self::ships($amount)], $speed, $distance, []);
        return ['duration' => $duration, 'fuel' => $fuel, 'distance' => $distance];
    }

    /** Deuterium the buyer pays for both convoys of an offer delivered to $buyerPlanet. */
    public static function shipping(array $offer, array $sellerPlanet, array $buyerPlanet): int
    {
        return self::flight($sellerPlanet, $buyerPlanet, (int) $offer['offer_amount'])['fuel']
            + self::flight($buyerPlanet, $sellerPlanet, (int) $offer['want_amount'])['fuel'];
    }

    /** Planet the seller's goods leave from: the offer's planet, or his home planet if it is gone. */
    public static function sellerPlanet(array $offer): ?array
    {
        $planet = Database::fetch(
            'SELECT id, galaxy, `system`, planet, planet_type FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0',
            'planets', [(int) $offer['planet_id'], (int) $offer['seller_id']]
        );
        return $planet ?? Database::fetch(
            'SELECT p.id, p.galaxy, p.system, p.planet, p.planet_type
                 FROM {{table}}planets AS p JOIN {{table}}users AS u ON u.id_planet = p.id AND u.universe_id = p.universe_id
             WHERE p.universe_id = {{universe}} AND u.id = ?',
            '', [(int) $offer['seller_id']]
        );
    }

    /**
     * Accept an offer from the buyer's planet: the price and the shipping are debited, and the
     * two convoys leave. '' or an error code: offer, own, funds.
     */
    public static function accept(int $buyerId, int $buyerPlanetId, int $offerId, int $now): string
    {
        return Database::transaction(static function () use ($buyerId, $buyerPlanetId, $offerId, $now): string {
            $offer = Database::fetch(
                "SELECT seller_id, planet_id, offer_amount, offer_resource, want_amount, want_resource
                     FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND status = 'open' FOR UPDATE",
                'market_offers', [$offerId]
            );
            if ($offer === null) {
                return 'offer';
            }
            if ((int) $offer['seller_id'] === $buyerId) {
                return 'own';
            }
            $buyerPlanet = Database::fetch(
                'SELECT id, galaxy, `system`, planet, planet_type
                     FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 FOR UPDATE',
                'planets', [$buyerPlanetId, $buyerId]
            );
            $sellerPlanet = self::sellerPlanet($offer);
            if ($buyerPlanet === null || $sellerPlanet === null) {
                return 'offer';
            }
            $debits = ['metal' => 0, 'crystal' => 0, 'deuterium' => self::shipping($offer, $sellerPlanet, $buyerPlanet)];
            $debits[$offer['want_resource']] += (int) $offer['want_amount'];
            $paid = Database::query(
                'UPDATE {{table}} SET metal = metal - ?, crystal = crystal - ?, deuterium = deuterium - ?
                 WHERE universe_id = {{universe}} AND id = ? AND metal >= ? AND crystal >= ? AND deuterium >= ?',
                'planets', [...array_values($debits), $buyerPlanetId, ...array_values($debits)]
            )->rowCount() === 1;
            if (!$paid) {
                return 'funds';
            }
            Database::query(
                "UPDATE {{table}} SET status = 'accepted', buyer_id = ?, buyer_planet_id = ?, closed_at = ? WHERE universe_id = {{universe}} AND id = ?",
                'market_offers', [$buyerId, $buyerPlanetId, $now, $offerId]
            );
            $sellerId = (int) $offer['seller_id'];
            self::launch($offerId, $sellerPlanet, $buyerPlanet, $sellerId, $buyerId, $offer['offer_resource'], (int) $offer['offer_amount'], $now);
            self::launch($offerId, $buyerPlanet, $sellerPlanet, $buyerId, $sellerId, $offer['want_resource'], (int) $offer['want_amount'], $now);
            return '';
        });
    }

    /** Send one convoy; returns its fleet id. */
    public static function launch(int $offerId, array $from, array $to, int $senderId, int $recipientId, string $resource, int $amount, int $now): int
    {
        $ships = self::ships($amount);
        $arrival = $now + self::flight($from, $to, $amount)['duration'];
        $cargo = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0];
        $cargo[$resource] = $amount;
        Database::query(
            'INSERT INTO {{table}} (universe_id, fleet_owner, fleet_mission, fleet_amount, fleet_array,
             fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_start_type,
             fleet_end_galaxy, fleet_end_system, fleet_end_planet, fleet_end_type,
             fleet_start_time, fleet_end_time, fleet_end_stay, start_time,
             fleet_resource_metal, fleet_resource_crystal, fleet_resource_deuterium, fleet_target_owner)
             VALUES ({{universe}}, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)',
            'fleets', [self::MISSION, $ships, self::SHIP . ',' . $ships . ';',
                $from['galaxy'], $from['system'], $from['planet'], $from['planet_type'],
                $to['galaxy'], $to['system'], $to['planet'], $to['planet_type'],
                $arrival, $arrival, $now, ...array_values($cargo), $recipientId]
        );
        $fleetId = Database::lastInsertId();
        Database::query(
            'INSERT INTO {{table}} (universe_id, fleet_id, offer_id, sender_id, recipient_id, recipient_planet_id, resource, amount, departed_at, arrival_at)
             VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'market_convoys', [$fleetId, $offerId, $senderId, $recipientId, (int) $to['id'], $resource, $amount, $now, $arrival]
        );
        return $fleetId;
    }

    /**
     * A convoy reaches its destination: what it still carries goes to the recipient's planet (or
     * home planet), both sides get a message, the fleet leaves the game.
     * @param array<string, mixed> $fleet fleets row (locked)
     */
    public static function deliver(array $fleet): void
    {
        global $lang;
        $convoy = Database::fetch(
            "SELECT id, sender_id, recipient_id, recipient_planet_id, resource, amount
                 FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? AND status = 'transit' FOR UPDATE",
            'market_convoys', [(int) $fleet['fleet_id']]
        );
        if ($convoy === null) {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [(int) $fleet['fleet_id']]);
            return;
        }
        $resource = $convoy['resource'];
        // The fleets lying in wait fall on the convoy before it unloads.
        $fleet = Interception::resolve($fleet, $resource);
        Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [(int) $fleet['fleet_id']]);
        $amount = (int) floor((float) $fleet['fleet_resource_' . $resource]);
        $senderId = (int) $convoy['sender_id'];
        $recipientId = (int) $convoy['recipient_id'];
        $time = (int) $fleet['fleet_start_time'];
        Market::credit($recipientId, (int) $convoy['recipient_planet_id'], [$resource => $amount]);
        Database::query(
            "UPDATE {{table}} SET status = 'delivered', delivered = ? WHERE universe_id = {{universe}} AND id = ?",
            'market_convoys', [$amount, (int) $convoy['id']]
        );
        $moved = ['metal' => 0.0, 'crystal' => 0.0, 'deuterium' => 0.0];
        $moved[$resource] = (float) $amount;
        \Xmke\Xnova\Admin\MultiAccounts::recordTransfer($senderId, $recipientId, $moved['metal'], $moved['crystal'], $moved['deuterium'], $time);

        Language::load('market');
        $goods = Format::number($amount) . ' ' . ($lang[ucfirst($resource)] ?? $resource);
        $place = "{$fleet['fleet_end_galaxy']}:{$fleet['fleet_end_system']}:{$fleet['fleet_end_planet']}";
        $lost = (int) $convoy['amount'] - $amount;
        if ($amount <= 0) {
            $message = Language::format($lang['mkt_destroyed_message'], ['destination' => $place]);
            Mailbox::send($recipientId, 0, $time, 5, $lang['mkt_company'], $lang['mkt_destroyed_subject'], $message);
            Mailbox::send($senderId, 0, $time, 5, $lang['mkt_company'], $lang['mkt_destroyed_subject'], $message);
            return;
        }
        $note = $lost > 0 ? Language::format($lang['mkt_convoy_short'], ['units' => Format::number($lost)]) : '';
        Mailbox::send($recipientId, 0, $time, 5, $lang['mkt_company'], $lang['mkt_delivered_subject'], Language::format($lang['mkt_delivered_message'], [
            'goods' => $goods,
            'coordinates' => $place,
        ]) . $note);
        Mailbox::send($senderId, 0, $time, 5, $lang['mkt_company'], $lang['mkt_delivered_subject'], Language::format($lang['mkt_shipped_message'], [
            'goods' => $goods,
            'coordinates' => $place,
        ]) . $note);
    }

    /**
     * Convoys in flight, soonest arrival first; with $userId, only those it sends or receives.
     * @return list<array<string, mixed>>
     */
    public static function inTransit(?int $userId = null): array
    {
        $mine = $userId === null ? '' : ' AND (c.sender_id = ? OR c.recipient_id = ?)';
        return Database::fetchAll(
            "SELECT c.fleet_id, c.sender_id, c.recipient_id, c.resource, c.arrival_at, f.fleet_start_galaxy, f.fleet_start_system, f.fleet_start_planet, f.fleet_end_galaxy, f.fleet_end_system,
                    f.fleet_end_planet, f.fleet_amount, f.fleet_resource_metal, f.fleet_resource_crystal, f.fleet_resource_deuterium,
                    s.username AS sender_name, r.username AS recipient_name
             FROM {{table}}market_convoys AS c
             JOIN {{table}}fleets AS f ON f.fleet_id = c.fleet_id AND f.universe_id = c.universe_id
             LEFT JOIN {{table}}users AS s ON s.id = c.sender_id AND s.universe_id = c.universe_id
             LEFT JOIN {{table}}users AS r ON r.id = c.recipient_id AND r.universe_id = c.universe_id
             WHERE c.universe_id = {{universe}} AND c.status = 'transit'{$mine}
             ORDER BY c.arrival_at LIMIT 100",
            '', $userId === null ? [] : [$userId, $userId]
        );
    }
}
