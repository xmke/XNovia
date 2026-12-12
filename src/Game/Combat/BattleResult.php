<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

/** Outcome of a battle: survivors, losses (metal + crystal + deuterium), debris and rounds. */
final readonly class BattleResult
{
    /**
     * @param list<BattleRound> $rounds
     * @param array<int, int> $attackerSurvivors type => count, every type that fought
     * @param array<int, int> $defenderSurvivors type => count after defense repairs, every type that fought
     * @param array<int, int> $repairedDefenses type => count
     */
    public function __construct(
        public BattleOutcome $outcome,
        public array $rounds,
        public array $attackerSurvivors,
        public array $defenderSurvivors,
        public array $repairedDefenses,
        public float $attackerLosses,
        public float $defenderLosses,
        public float $debrisMetal,
        public float $debrisCrystal,
        public CombatTechnology $attackerTechnology,
        public CombatTechnology $defenderTechnology,
    ) {
    }

    public function lostContact(): bool
    {
        // The last entry is the final snapshot, not another firing round.
        return count($this->rounds) === 2 && array_sum($this->attackerSurvivors) === 0;
    }

    /** @return array{metal: int, crystal: int, deuterium_amount: int} */
    public function loot(int $capacity, int $metal, int $crystal, int $deuterium): array
    {
        $loot = ['metal' => 0, 'crystal' => 0, 'deuterium_amount' => 0];
        if ($this->outcome !== BattleOutcome::AttackerWins || $capacity <= 0) {
            return $loot;
        }

        $limits = [
            'metal' => intdiv(max(0, $metal), 2),
            'crystal' => intdiv(max(0, $crystal), 2),
            'deuterium_amount' => intdiv(max(0, $deuterium), 2),
        ];
        // Split the hold, then reuse space left by scarce resources.
        foreach (['metal' => 3, 'crystal' => 2, 'deuterium_amount' => 1] as $key => $share) {
            $loot[$key] = min($limits[$key], intdiv($capacity, $share));
            $capacity -= $loot[$key];
        }
        foreach ($limits as $key => $limit) {
            $extra = min($capacity, $limit - $loot[$key]);
            $loot[$key] += $extra;
            $capacity -= $extra;
        }
        return $loot;
    }

    /** Moon creation chance in percent: 1 % per 100 000 debris, at most 20 %. */
    public function moonChance(): int
    {
        return (int) min(20, floor(($this->debrisMetal + $this->debrisCrystal) / 100000));
    }
}
