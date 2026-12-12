<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use PDO;

/**
 * Connection of the web installer: each schema statement run through exec() (CREATE, ALTER,
 * RENAME, DROP, INSERT) becomes a step of the progress, e.g. "Creating table game_users".
 * The migrations need no change to be shown.
 */
final class TracedConnection extends PDO
{
    private ?Progress $progress = null;

    public function trace(?Progress $progress): void
    {
        $this->progress = $progress;
    }

    public function exec(string $statement): int|false
    {
        $step = $this->progress !== null ? self::describe($statement) : null;
        if ($step === null) {
            return parent::exec($statement);
        }
        return $this->progress->step($step[0], ['object' => $step[1]], fn (): int|false => parent::exec($statement));
    }

    /**
     * Step key and object name of a statement: ['create_table', 'game_users'], or null.
     *
     * @return array{string, string}|null
     */
    public static function describe(string $statement): ?array
    {
        $statement = ltrim($statement);
        if (preg_match('/^(CREATE|ALTER|DROP|RENAME)\b[^(;]*?\b(TABLE|VIEW|TRIGGER|INDEX)\s+(?:IF\s+(?:NOT\s+)?EXISTS\s+)?`?(\w+)/i', $statement, $matches)) {
            return [strtolower($matches[1] . '_' . $matches[2]), $matches[3]];
        }
        if (preg_match('/^INSERT\s+(?:IGNORE\s+)?INTO\s+`?(\w+)/i', $statement, $matches)) {
            return ['insert_into', $matches[1]];
        }
        return null;
    }
}
