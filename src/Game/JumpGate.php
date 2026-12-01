<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

/**
 * Jump gate cooldown: one jump per hour divided by the gate level.
 */
final class JumpGate
{
    /**
     * Seconds left before the gate of $moon can be used again, and the same as text (" 12m 3s" or "").
     *
     * @param array<string, mixed> $moon planets row of the moon
     * @return array{string: string, value: int}
     */
    public static function nextJumpWait(array $moon, ?int $now = null): array
    {
        $now ??= time();
        $level = (int) ($moon[GameData::column(Element::ID_BUILDING_JUMP_GATE) ?? 'jump_gate'] ?? 0);
        $wait = 0;
        if ($level > 0) {
            $wait = max(0, (int) ceil((int) $moon['last_jump_time'] + 3600 / $level - $now));
        }
        return ['string' => $wait > 0 ? ' ' . Format::duration($wait) : '', 'value' => $wait];
    }
}
