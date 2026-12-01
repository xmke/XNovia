<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

/**
 * How far along the generated players are. Random draws one of the other profiles for each player.
 */
enum PlayerProfile: string
{
    case Veteran = 'veteran';
    case Casual = 'casual';
    case Newcomer = 'newcomer';
    case Random = 'random';

    /** Slider order on the admin page (index => profile). */
    public const SLIDER = [self::Veteran, self::Casual, self::Newcomer, self::Random];

    public static function fromSlider(int $position): self
    {
        return self::SLIDER[$position] ?? self::Random;
    }

    public function resolve(): self
    {
        return $this === self::Random ? [self::Veteran, self::Casual, self::Newcomer][random_int(0, 2)] : $this;
    }

    /**
     * Overall progress drawn for a player, 0 (fresh account) to 1 (top player).
     *
     * @return array{float, float}
     */
    public function progress(): array
    {
        return match ($this) {
            self::Veteran => [0.6, 1.0],
            self::Casual => [0.2, 0.55],
            self::Newcomer, self::Random => [0.0, 0.12],
        };
    }

    /** @return array{int, int} */
    public function planets(): array
    {
        return match ($this) {
            self::Veteran => [5, 9],
            self::Casual => [1, 4],
            self::Newcomer, self::Random => [1, 1],
        };
    }

    /**
     * Account age and time since the last visit, in days.
     *
     * @return array{age: array{int, int}, idle: array{int, int}}
     */
    public function activity(): array
    {
        return match ($this) {
            self::Veteran => ['age' => [365, 1500], 'idle' => [0, 1]],
            self::Casual => ['age' => [30, 365], 'idle' => [1, 14]],
            self::Newcomer, self::Random => ['age' => [0, 7], 'idle' => [0, 3]],
        };
    }
}
