<?php

declare(strict_types=1);

namespace Xmke\Xnova\Http;

/**
 * Typed access to request input. Invalid or missing values yield the default.
 */
final class Request
{
    public static function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    public static function int(string $name, int $default = 0, string $source = 'any'): int
    {
        $value = filter_var(self::raw($name, $source), FILTER_VALIDATE_INT);
        return $value === false ? $default : $value;
    }

    public static function string(string $name, string $default = '', string $source = 'any'): string
    {
        $value = self::raw($name, $source);
        return is_string($value) ? $value : $default;
    }

    /**
     * One of the allowed values, or the default.
     *
     * @param list<string> $allowed
     */
    public static function choice(string $name, array $allowed, string $default, string $source = 'any'): string
    {
        $value = self::string($name, $default, $source);
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private static function raw(string $name, string $source): mixed
    {
        return match ($source) {
            'get' => $_GET[$name] ?? null,
            'post' => $_POST[$name] ?? null,
            default => $_POST[$name] ?? $_GET[$name] ?? null,
        };
    }

    /** Ends the request with this HTTP status. */
    public static function abort(int $status): never
    {
        http_response_code($status);
        exit;
    }

    /** Sends the browser to $url (303 See Other: after a form, the page is reloaded with GET). */
    public static function redirect(string $url): never
    {
        header('Location: ' . $url, true, 303);
        exit;
    }
}
