<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;

/**
 * OGame battle simulation, unit by unit.
 *
 * Each round every unit fires at a random enemy unit; with rapid fire R against
 * the target's type it fires again at a new random target with probability
 * (R - 1) / R. Shields regenerate each round, a shot weaker than 1 % of the
 * target's shield bounces off, and a unit whose hull falls under 70 % explodes
 * with probability 1 - hull / initial hull. Destroyed units still fire and can
 * still be targeted until the round ends. At most 6 rounds; afterwards each
 * destroyed defense is repaired with a 70 % chance.
 *
 * Performance: intact units of a type are only counted. A unit gets its own
 * hull/shield entry the first time a shot gets through, so memory grows with
 * the number of damaged units, not the fleet size, and every shot costs O(log
 * types) — the cost of a battle is proportional to the number of shots.
 */
final class BattleEngine
{
    public const MAX_ROUNDS = 6;
    public const DEFENSE_REPAIR_RATE = 0.7;
    private const BOUNCE_RATIO = 0.01;
    private const EXPLOSION_THRESHOLD = 0.7;

    private readonly int $randMax;

    public function __construct(
        private readonly float $fleetDebrisRate = 0.3,
        private readonly float $defenseDebrisRate = 0.0,
        ?int $seed = null,
    ) {
        if ($seed !== null) {
            mt_srand($seed);
        }
        $this->randMax = mt_getrandmax();
    }

    /**
     * @param array<int, int> $attackerUnits type => count
     * @param array<int, int> $defenderUnits type => count (ships and defenses)
     */
    public function fight(array $attackerUnits, CombatTechnology $attackerTech, array $defenderUnits, CombatTechnology $defenderTech): BattleResult
    {
        $attacker = $this->deploy($attackerUnits, $attackerTech);
        $defender = $this->deploy($defenderUnits, $defenderTech);
        $attacker['rapidFire'] = $this->rapidFireThresholds($attacker['types'], $defender['types']);
        $defender['rapidFire'] = $this->rapidFireThresholds($defender['types'], $attacker['types']);

        $rounds = [];
        for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
            $attackerCounts = self::counts($attacker);
            $defenderCounts = self::counts($defender);
            if (array_sum($attackerCounts) === 0 || array_sum($defenderCounts) === 0) {
                break;
            }
            // Both sides fire simultaneously: the shooters are those alive at the start of the round.
            $attackerFire = $this->fire($attackerCounts, $attacker, $defender);
            $defenderFire = $this->fire($defenderCounts, $defender, $attacker);
            $rounds[] = new BattleRound(self::byType($attacker, $attackerCounts), self::byType($defender, $defenderCounts), $attackerFire, $defenderFire);
            self::endRound($attacker);
            self::endRound($defender);
        }

        $attackerLeft = self::byType($attacker, self::counts($attacker));
        $defenderLeft = self::byType($defender, self::counts($defender));
        $rounds[] = new BattleRound($attackerLeft, $defenderLeft);

        $outcome = match (true) {
            array_sum($defenderLeft) === 0 && array_sum($attackerLeft) > 0 => BattleOutcome::AttackerWins,
            array_sum($attackerLeft) === 0 && array_sum($defenderLeft) > 0 => BattleOutcome::DefenderWins,
            default => BattleOutcome::Draw,
        };

        $repaired = [];
        foreach ($defenderLeft as $type => $left) {
            $destroyed = $defenderUnits[$type] - $left;
            if ($destroyed > 0 && GameData::isOfType($type, Element::TYPE_DEFENSE)) {
                $repaired[$type] = $this->repairedCount($destroyed);
                $defenderLeft[$type] += $repaired[$type];
            }
        }

        [$attackerLosses, $attackerShipDebris] = self::losses($attackerUnits, $attackerLeft, $this->fleetDebrisRate, 0.0);
        [$defenderLosses, $defenderDebris] = self::losses($defenderUnits, $defenderLeft, $this->fleetDebrisRate, $this->defenseDebrisRate);

        return new BattleResult(
            $outcome,
            $rounds,
            $attackerLeft,
            $defenderLeft,
            $repaired,
            $attackerLosses,
            $defenderLosses,
            floor($attackerShipDebris[0] + $defenderDebris[0]),
            floor($attackerShipDebris[1] + $defenderDebris[1]),
            $attackerTech,
            $defenderTech,
        );
    }

    /**
     * Per type (indexed 0..n-1): base stats with technologies, intact count and damaged units.
     *
     * @param array<int, int> $units
     */
    private function deploy(array $units, CombatTechnology $tech): array
    {
        $prices = GameData::prices();
        $combat = GameData::combat();
        $side = ['types' => [], 'intact' => [], 'hull' => [], 'shield' => [], 'attack' => [], 'maxHull' => [], 'maxShield' => [], 'bounce' => [], 'explodeBelow' => [], 'hullScale' => []];
        foreach ($units as $type => $count) {
            $type = (int) $type;
            $count = (int) $count;
            if ($count <= 0 || !isset($combat[$type])) {
                continue;
            }
            $maxHull = ($prices[$type][Element::RESOURCE_METAL] + $prices[$type][Element::RESOURCE_CRYSTAL]) / 10 * $tech->hullFactor();
            $maxShield = $combat[$type][Element::ID_COMBAT_SHIELDS] * $tech->shieldFactor();
            $side['types'][] = $type;
            $side['intact'][] = $count;
            $side['hull'][] = [];
            $side['shield'][] = [];
            $side['attack'][] = $combat[$type][Element::ID_COMBAT_FIREPOWER] * $tech->attackFactor();
            $side['maxHull'][] = $maxHull;
            $side['maxShield'][] = $maxShield;
            $side['bounce'][] = $maxShield * self::BOUNCE_RATIO;
            $side['explodeBelow'][] = $maxHull * self::EXPLOSION_THRESHOLD;
            // hull * hullScale compared with mt_rand(): explodes with probability 1 - hull / maxHull.
            $side['hullScale'][] = $this->randMax / $maxHull;
        }
        return $side;
    }

    /**
     * mt_rand() thresholds: a shooter of index s fires again after hitting target index t
     * when mt_rand() < $thresholds[s][t].
     *
     * @param list<int> $shooters
     * @param list<int> $targets
     * @return array<int, array<int, int>>
     */
    private function rapidFireThresholds(array $shooters, array $targets): array
    {
        $combat = GameData::combat();
        $thresholds = [];
        foreach ($shooters as $s => $shooter) {
            $thresholds[$s] = [];
            foreach ($targets as $t => $target) {
                $rapidFire = (int) ($combat[$shooter][Element::ID_COMBAT_RAPID_FIRE][$target] ?? 1);
                if ($rapidFire > 1) {
                    $thresholds[$s][$t] = (int) round((1 - 1 / $rapidFire) * $this->randMax);
                }
            }
        }
        return $thresholds;
    }

    /**
     * Hot loop: every shooter alive at the start of the round fires, then keeps
     * firing while rapid fire triggers.
     *
     * @param list<int> $shooterCounts index => units alive at the start of the round
     */
    private function fire(array $shooterCounts, array $shooters, array &$target): FireStatistics
    {
        // Targets are drawn among the units alive at the start of the round: cumulative counts per type.
        $cumulative = [];
        $total = 0;
        foreach ($target['intact'] as $t => $intact) {
            $total += $intact + count($target['hull'][$t]);
            $cumulative[$t] = $total;
        }
        $lastType = count($cumulative) - 1;

        $intactCounts = &$target['intact'];
        $hulls = &$target['hull'];
        $shields = &$target['shield'];
        $maxHull = $target['maxHull'];
        $maxShield = $target['maxShield'];
        $bounce = $target['bounce'];
        $explodeBelow = $target['explodeBelow'];
        $hullScale = $target['hullScale'];
        $randMax = $this->randMax;

        $shots = 0;
        $damageDone = 0.0;
        $absorbed = 0.0;
        $lastIndex = $total - 1;

        foreach ($shooterCounts as $s => $count) {
            $damage = $shooters['attack'][$s];
            if ($count === 0 || $damage <= 0) {
                continue;
            }
            $rapidFire = $shooters['rapidFire'][$s];
            $shots += $count;
            for ($shooter = 0; $shooter < $count; $shooter++) {
                do {
                    // Pick a random unit, then its type by binary search on the cumulative counts.
                    $pick = mt_rand(0, $lastIndex);
                    $low = 0;
                    $high = $lastType;
                    while ($low < $high) {
                        $middle = ($low + $high) >> 1;
                        if ($cumulative[$middle] > $pick) {
                            $high = $middle;
                        } else {
                            $low = $middle + 1;
                        }
                    }
                    $t = $low;
                    $index = $low === 0 ? $pick : $pick - $cumulative[$low - 1];
                    $damageDone += $damage;

                    // Damaged units occupy indexes [0, damaged); the intact ones follow.
                    $damaged = count($hulls[$t]);
                    if ($index < $damaged) {
                        $hull = $hulls[$t][$index];
                        if ($hull <= 0) {
                            // Already destroyed this round: the shot is lost.
                            continue;
                        }
                        $shield = $shields[$t][$index];
                        if ($damage < $bounce[$t]) {
                            $absorbed += $damage;
                            continue;
                        }
                    } else {
                        if ($damage < $bounce[$t]) {
                            $absorbed += $damage;
                            continue;
                        }
                        // First hit on an intact unit: it gets its own entry at the end of the damaged list.
                        $index = $damaged;
                        $intactCounts[$t]--;
                        $hull = $maxHull[$t];
                        $shield = $maxShield[$t];
                    }

                    if ($damage <= $shield) {
                        $shield -= $damage;
                        $absorbed += $damage;
                    } else {
                        $absorbed += $shield;
                        $hull -= $damage - $shield;
                        $shield = 0.0;
                        if ($hull > 0 && $hull < $explodeBelow[$t] && mt_rand() > $hull * $hullScale[$t]) {
                            $hull = 0.0;
                        }
                    }
                    $hulls[$t][$index] = $hull;
                    $shields[$t][$index] = $shield;
                } while (isset($rapidFire[$t]) && mt_rand() < $rapidFire[$t] && ++$shots);
            }
        }
        return new FireStatistics($shots, $damageDone, $absorbed);
    }

    /**
     * Remove the destroyed units and regenerate the shields of the others.
     */
    private static function endRound(array &$side): void
    {
        foreach ($side['hull'] as $t => $hulls) {
            if ($hulls === []) {
                continue;
            }
            $alive = array_values(array_filter($hulls, static fn (float $hull): bool => $hull > 0));
            $side['hull'][$t] = $alive;
            $side['shield'][$t] = $alive === [] ? [] : array_fill(0, count($alive), $side['maxShield'][$t]);
        }
    }

    /** @return list<int> index => units alive */
    private static function counts(array $side): array
    {
        $counts = [];
        foreach ($side['intact'] as $t => $intact) {
            $alive = $intact;
            foreach ($side['hull'][$t] as $hull) {
                if ($hull > 0) {
                    $alive++;
                }
            }
            $counts[$t] = $alive;
        }
        return $counts;
    }

    /**
     * @param list<int> $counts
     * @return array<int, int> type => count
     */
    private static function byType(array $side, array $counts): array
    {
        return $side['types'] === [] ? [] : array_combine($side['types'], $counts);
    }

    /**
     * Each destroyed defense is repaired with a 70 % chance.
     */
    private function repairedCount(int $destroyed): int
    {
        if ($destroyed > 1000) {
            // Binomial distribution approximated by a normal one for large counts.
            $deviation = sqrt($destroyed * self::DEFENSE_REPAIR_RATE * (1 - self::DEFENSE_REPAIR_RATE));
            $gaussian = sqrt(-2 * log(max(1, mt_rand()) / $this->randMax)) * cos(2 * M_PI * mt_rand() / $this->randMax);
            return max(0, min($destroyed, (int) round($destroyed * self::DEFENSE_REPAIR_RATE + $deviation * $gaussian)));
        }
        $threshold = (int) (self::DEFENSE_REPAIR_RATE * $this->randMax);
        $repaired = 0;
        for ($i = 0; $i < $destroyed; $i++) {
            if (mt_rand() < $threshold) {
                $repaired++;
            }
        }
        return $repaired;
    }

    /**
     * Value of the lost units (metal + crystal + deuterium) and the debris they leave.
     *
     * @param array<int, int> $before
     * @param array<int, int> $after
     * @return array{float, array{float, float}}
     */
    private static function losses(array $before, array $after, float $shipDebrisRate, float $defenseDebrisRate): array
    {
        $prices = GameData::prices();
        $value = 0.0;
        $metal = 0.0;
        $crystal = 0.0;
        foreach ($after as $type => $left) {
            $lost = (int) $before[$type] - $left;
            if ($lost <= 0) {
                continue;
            }
            $price = $prices[$type];
            $value += $lost * ($price[Element::RESOURCE_METAL] + $price[Element::RESOURCE_CRYSTAL] + $price[Element::RESOURCE_DEUTERIUM]);
            $rate = GameData::isOfType($type, Element::TYPE_DEFENSE) ? $defenseDebrisRate : $shipDebrisRate;
            $metal += $lost * $price[Element::RESOURCE_METAL] * $rate;
            $crystal += $lost * $price[Element::RESOURCE_CRYSTAL] * $rate;
        }
        return [$value, [$metal, $crystal]];
    }
}
