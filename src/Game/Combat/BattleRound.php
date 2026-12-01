<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

/**
 * State of both sides at the start of a round and, unless it is the final
 * snapshot, what each side fired during that round.
 */
final readonly class BattleRound
{
    /**
     * @param array<int, int> $attackerUnits type => count
     * @param array<int, int> $defenderUnits type => count
     */
    public function __construct(
        public array $attackerUnits,
        public array $defenderUnits,
        public ?FireStatistics $attackerFire = null,
        public ?FireStatistics $defenderFire = null,
    ) {
    }

    public function isFinal(): bool
    {
        return $this->attackerFire === null;
    }
}
