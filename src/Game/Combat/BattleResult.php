<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

/**
 * Outcome of a battle: survivors, losses (metal + crystal + deuterium), debris and rounds.
 */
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

    /** Moon creation chance in percent: 1 % per 100 000 debris, at most 20 %. */
    public function moonChance(): int
    {
        return (int) min(20, floor(($this->debrisMetal + $this->debrisCrystal) / 100000));
    }
}
