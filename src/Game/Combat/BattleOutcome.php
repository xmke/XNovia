<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

/**
 * Battle result; the values are the legacy codes stored and read by the missions.
 */
enum BattleOutcome: string
{
    case AttackerWins = 'a';
    case DefenderWins = 'w';
    case Draw = 'r';
}
