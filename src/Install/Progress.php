<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use Closure;
use Throwable;

/**
 * Progress of an installation, step by step, for a live log such as "Creating table x....[OK]".
 *
 * Events are arrays sent to the emitter: ['type' => 'section', 'text' => ...] for a heading,
 * ['type' => 'step', 'text' => ...] when a step starts, then ['type' => 'result', 'ok' => bool]
 * when it ends. Only the keys found in $labels are shown; a step started inside another step
 * runs without being shown, so every line gets exactly one result.
 */
final class Progress
{
    private int $depth = 0;

    /**
     * @param array<string, string> $labels key => sprintf format of the step, e.g. 'create_table' => 'Creating table %s'
     * @param Closure(array<string, mixed>): void $emit
     */
    public function __construct(
        private readonly array $labels,
        private readonly Closure $emit,
    ) {
    }

    /** A progress that shows nothing. */
    public static function silent(): self
    {
        return new self([], static function (array $event): void {
        });
    }

    /** Formatted label of $key, or null when it is not shown. */
    public function label(string $key, string ...$arguments): ?string
    {
        return isset($this->labels[$key]) ? vsprintf($this->labels[$key], $arguments) : null;
    }

    public function section(?string $text): void
    {
        if ($text !== null && $this->depth === 0) {
            ($this->emit)(['type' => 'section', 'text' => $text]);
        }
    }

    /**
     * Run $work as the step $key: its label before, then [OK] or [FAIL].
     *
     * @template T
     * @param list<string> $arguments
     * @param callable(): T $work
     * @return T
     */
    public function step(string $key, array $arguments, callable $work): mixed
    {
        $label = $this->depth === 0 ? $this->label($key, ...$arguments) : null;
        if ($label === null) {
            return $work();
        }
        ($this->emit)(['type' => 'step', 'text' => $label]);
        $this->depth++;
        try {
            $result = $work();
        } catch (Throwable $error) {
            $this->depth--;
            ($this->emit)(['type' => 'result', 'ok' => false]);
            throw $error;
        }
        $this->depth--;
        ($this->emit)(['type' => 'result', 'ok' => true]);
        return $result;
    }
}
