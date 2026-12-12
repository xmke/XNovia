<?php

declare(strict_types=1);

namespace Xmke\Xnova\Core;

use PDOException;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * SQL error with what is needed to diagnose it: SQLSTATE, driver code (the MySQL error number,
 * also the exception code), driver message, statement (placeholders only: bound values are
 * never written) and the calling file and line. The PDOException stays the previous exception.
 *
 * It is logged once, when created, under a reference that the error page shows to the visitor:
 * the reference finds the log line.
 */
final class DatabaseException extends RuntimeException
{
    /** Longest statement written to the log. */
    private const int STATEMENT_LENGTH = 2000;

    private function __construct(
        public readonly string $reference,
        public readonly string $sqlState,
        public readonly int $driverCode,
        public readonly string $driverMessage,
        public readonly string $statement,
        public readonly string $parameterTypes,
        public readonly string $callerFile,
        public readonly int $callerLine,
        PDOException $previous,
    ) {
        parent::__construct(sprintf('Database operation failed [%s]: SQLSTATE[%s] error %d: %s',
            $reference, $sqlState, $driverCode, $driverMessage), $driverCode, $previous);
    }

    /**
     * Wrap and log a PDO error. $sql is the statement sent to the server, $parameters its bound
     * values: only their count and types are kept, and they are masked in the driver message.
     */
    public static function fromPdo(PDOException $error, string $sql = '', #[SensitiveParameter] array $parameters = []): self
    {
        [$sqlState, $driverCode, $driverMessage] = self::driverError($error);
        [$file, $line] = self::caller($error);
        $exception = new self(
            bin2hex(random_bytes(6)),
            $sqlState,
            $driverCode,
            self::mask($driverMessage, $parameters),
            substr(trim((string) preg_replace('/\s+/', ' ', $sql)), 0, self::STATEMENT_LENGTH),
            self::types($parameters),
            $file,
            $line,
            $error,
        );
        self::log('XNovia SQL error [' . $exception->reference . '] ' . $exception->summary());
        return $exception;
    }

    /** The SQL error in a chain of exceptions (a PDOException not yet wrapped is wrapped and logged). */
    public static function find(Throwable $error): ?self
    {
        $pdo = null;
        for ($cause = $error; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof self) {
                return $cause;
            }
            $pdo ??= $cause instanceof PDOException ? $cause : null;
        }
        return $pdo === null ? null : self::fromPdo($pdo);
    }

    /** One line: everything but the reference. */
    public function summary(): string
    {
        return implode(' | ', $this->details());
    }

    /**
     * Lines shown to administrators in debug mode.
     * @return list<string>
     */
    public function details(): array
    {
        $details = [
            "SQLSTATE[{$this->sqlState}] error {$this->driverCode}: {$this->driverMessage}",
            "at {$this->callerFile}:{$this->callerLine}",
        ];
        if ($this->statement !== '') {
            $details[] = 'statement: ' . $this->statement;
        }
        if ($this->parameterTypes !== '') {
            $details[] = 'parameters: ' . $this->parameterTypes;
        }
        return $details;
    }

    /** @return array{string, int, string} SQLSTATE, driver code, driver message */
    private static function driverError(PDOException $error): array
    {
        $info = $error->errorInfo;
        $message = $error->getMessage();
        // "SQLSTATE[HY000] [2002] Connection refused" (connection) or
        // "SQLSTATE[42S02]: Base table or view not found: 1146 Table 'x' doesn't exist".
        preg_match('/^SQLSTATE\[(\w+)\]:?\s*(?:\[(\d+)\]\s*)?(?:[^:]*:\s*(\d+)\s+)?(.*)$/s', $message, $parsed);
        $sqlState = (string) ($info[0] ?? $parsed[1] ?? '');
        if ($sqlState === '' && is_string($error->getCode())) {
            $sqlState = $error->getCode();
        }
        $driverCode = (int) ($info[1] ?? (($parsed[2] ?? '') !== '' ? $parsed[2] : ($parsed[3] ?? 0)));
        if ($driverCode === 0 && is_int($error->getCode())) {
            $driverCode = $error->getCode();
        }
        $driverMessage = (string) ($info[2] ?? ($parsed[4] ?? $message));
        return [$sqlState !== '' ? $sqlState : 'HY000', $driverCode, $driverMessage !== '' ? $driverMessage : $message];
    }

    /**
     * First frame outside the database layer, relative to the installation folder: from the
     * current stack when Database wraps the error, else from where the PDO call failed.
     * @return array{string, int}
     */
    private static function caller(Throwable $error): array
    {
        $layer = [__FILE__, __DIR__ . DIRECTORY_SEPARATOR . 'Database.php'];
        $stack = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $frames = ($stack[1]['file'] ?? '') === $layer[1]
            ? $stack
            : [['file' => $error->getFile(), 'line' => $error->getLine()], ...$error->getTrace()];
        $found = null;
        foreach ($frames as $frame) {
            if (isset($frame['file']) && !in_array($frame['file'], $layer, true)) {
                $found = $frame;
                break;
            }
        }
        $found ??= $frames[0];
        $root = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;
        $file = (string) ($found['file'] ?? '?');
        return [str_starts_with($file, $root) ? str_replace('\\', '/', substr($file, strlen($root))) : $file, (int) ($found['line'] ?? 0)];
    }

    /** Values quoted by the server (duplicate keys, conversions) and bound strings are masked. */
    private static function mask(string $message, #[SensitiveParameter] array $parameters): string
    {
        $message = (string) preg_replace("/\\b(entry|value:?) '(?:[^'\\\\]|\\\\.|'')*'/i", "$1 '...'", $message);
        foreach ($parameters as $value) {
            if (is_string($value) && strlen($value) >= 3) {
                $message = str_replace($value, '...', $message);
            }
        }
        return $message;
    }

    private static function types(#[SensitiveParameter] array $parameters): string
    {
        if ($parameters === []) {
            return '';
        }
        $types = array_map(static fn (mixed $value): string => get_debug_type($value), $parameters);
        return count($parameters) . ' (' . implode(', ', $types) . ')';
    }

    /** One line in the PHP error log (installer scripts may run without includes/error-reporting.php). */
    private static function log(string $message): void
    {
        if (function_exists('xnovia_log')) {
            xnovia_log($message);
            return;
        }
        error_log(substr((string) preg_replace('/[\x00-\x1F\x7F]/', ' ', $message), 0, 8000));
    }
}
