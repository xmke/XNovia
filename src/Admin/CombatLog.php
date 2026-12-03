<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * Log of the attacks (combat_log): who attacked which planet, the outcome, the loot and the
 * ships lost on each side. Used to spot repeated raids (admin/anomalies) and to give back the
 * ships lost in a combat after a bug (admin/restore).
 */
final class CombatLog
{
    /**
     * @param array<string, mixed> $fleet          fleets table row of the attacking fleet
     * @param array<int, int>      $attackerBefore  ship id => count before the combat
     * @param array<int, int>      $attackerAfter   ship id => count after
     * @param array<int, int>      $defenderBefore  unit id => count before (ships and defenses)
     * @param array<int, int>      $defenderAfter   unit id => count after
     * @param array<string, float> $loot            'metal', 'crystal', 'deuterium_amount'
     */
    public static function record(array $fleet, int $planetId, int $defenderId, array $attackerBefore, array $attackerAfter, array $defenderBefore, array $defenderAfter, string $outcome, array $loot, string $reportId): void
    {
        Database::query(
            'INSERT INTO {{table}} (universe_id, fought_at, attacker_id, defender_id, planet_id, start_galaxy, start_system, start_planet, start_type,
                outcome, loot_metal, loot_crystal, loot_deuterium, attacker_lost, defender_lost, report_rid)
             VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'combat_log',
            [
                (int) $fleet['fleet_start_time'], (int) $fleet['fleet_owner'], $defenderId, $planetId,
                (int) $fleet['fleet_start_galaxy'], (int) $fleet['fleet_start_system'], (int) $fleet['fleet_start_planet'], (int) $fleet['fleet_start_type'],
                mb_substr($outcome, 0, 1), (float) ($loot['metal'] ?? 0), (float) ($loot['crystal'] ?? 0), (float) ($loot['deuterium_amount'] ?? $loot['deuterium'] ?? 0),
                json_encode(self::lost($attackerBefore, $attackerAfter)), json_encode(self::lost($defenderBefore, $defenderAfter)), mb_substr($reportId, 0, 32),
            ]
        );
    }

    /**
     * Ships destroyed (defenses are left out: most are repaired after the combat).
     *
     * @param array<int, int> $before
     * @param array<int, int> $after
     * @return array<int, int>
     */
    public static function lost(array $before, array $after): array
    {
        $lost = [];
        foreach ($before as $unit => $count) {
            $gone = (int) $count - (int) ($after[$unit] ?? 0);
            if ($gone > 0 && GameData::isOfType((int) $unit, Element::TYPE_SHIP)) {
                $lost[(int) $unit] = $gone;
            }
        }
        return $lost;
    }

    /** @return array<int, int> ship id => count, from a stored JSON column */
    public static function decode(?string $json): array
    {
        $data = json_decode((string) $json, true);
        return is_array($data) ? array_map('intval', $data) : [];
    }
}
