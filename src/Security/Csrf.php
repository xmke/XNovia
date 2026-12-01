<?php

declare(strict_types=1);

namespace Xmke\Xnova\Security;

use Xmke\Xnova\Http\Request;

/**
 * Synchronizer token pattern: one random token per session, required by every
 * state-changing request.
 */
final class Csrf
{
    private const FIELD = 'csrf_token';

    public static function token(): string
    {
        return $_SESSION[self::FIELD] ??= bin2hex(random_bytes(32));
    }

    public static function isValid(mixed $token): bool
    {
        return is_string($token) && hash_equals(self::token(), $token);
    }

    /**
     * Stop with 405/403 unless this is a POST carrying a valid token.
     */
    public static function requirePost(): void
    {
        if (!Request::isPost()) {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (self::isCrossSite() || !self::isValid($_POST[self::FIELD] ?? null)) {
            http_response_code(403);
            exit;
        }
    }

    /**
     * Browsers mark requests sent by another site (Sec-Fetch-Site, which pages cannot set):
     * refused even with a token, as a second barrier.
     */
    public static function isCrossSite(): bool
    {
        return ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site';
    }

    /**
     * Stop with 403 unless a valid token comes with the form (POST) or the link (GET).
     */
    public static function requireToken(): void
    {
        if (self::isCrossSite() || !self::isValid($_POST[self::FIELD] ?? $_GET[self::FIELD] ?? null)) {
            http_response_code(403);
            exit;
        }
    }

    /**
     * Query string fragment for state-changing links.
     */
    public static function query(): string
    {
        return self::FIELD . '=' . rawurlencode(self::token());
    }

    /**
     * Add the token to every POST form of a rendered page (exactly once per form).
     */
    public static function injectIntoForms(string $html): string
    {
        $field = '<input type="hidden" name="' . self::FIELD . '" value="' . htmlspecialchars(self::token()) . '">';
        return preg_replace_callback(
            '~<form\b[^>]*\bmethod\s*=\s*["\']?post\b[^>]*>~i',
            static fn (array $match): string => $match[0] . $field,
            preg_replace('~<input\b[^>]*\bname\s*=\s*["\']?' . self::FIELD . '\b[^>]*>~i', '', $html)
        );
    }
}
