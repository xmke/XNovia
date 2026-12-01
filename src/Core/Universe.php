<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

use LogicException;

/**
 * Universe of the request. Universes share the tables of the game: every game row carries a
 * universe_id and every statement on those tables filters on "{{universe}}", which
 * Database::query() replaces by the id set here (taken from the session by the front controller).
 *
 * Id 0 is not a universe: settings rows with universe_id 0 are the lobby settings.
 */
final class Universe
{
    private static ?int $current = null;

    public static function set(?int $id): void
    {
        if ($id !== null && $id < 1) {
            throw new LogicException('Invalid universe id.');
        }
        self::$current = $id;
    }

    public static function isSet(): bool
    {
        return self::$current !== null;
    }

    /** Id of the current universe; statements on game tables cannot run without one. */
    public static function id(): int
    {
        if (self::$current === null) {
            throw new LogicException('No universe selected for this request.');
        }
        return self::$current;
    }

    /**
     * Run $operation in another universe (lobby summaries, administration), then come back.
     *
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public static function within(int $id, callable $operation): mixed
    {
        $previous = self::$current;
        self::set($id);
        try {
            return $operation();
        } finally {
            self::$current = $previous;
        }
    }
}
