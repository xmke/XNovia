<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

/**
 * Shots fired by one side during a round, their total damage and the part
 * absorbed by the enemy shields.
 */
final readonly class FireStatistics
{
    public function __construct(
        public int $shots,
        public float $damage,
        public float $absorbed,
    ) {
    }
}
