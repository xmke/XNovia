<?php

declare(strict_types=1);

namespace Xmke\Xnova\Security;

/**
 * Content-Security-Policy of every page: scripts and style blocks only from the game itself or
 * carrying the nonce of the response. Violations are reported to index.php?page=csp_report.
 *
 * XNOVIA_CSP=report-only (environment) only reports violations, for themes or mods that still
 * use inline scripts.
 */
final class ContentSecurityPolicy
{
    public const REPORT_URI = 'index.php?page=csp_report';

    /** Report-Only while the inline scripts are being moved out (see help/tech/security.md). */
    private const ENFORCE = false;

    private static ?string $nonce = null;

    /** Nonce of this response, for <script nonce="..."> and <style nonce="..."> written by the game. */
    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(18));
    }

    public static function enforced(): bool
    {
        return self::ENFORCE && getenv('XNOVIA_CSP') !== 'report-only';
    }

    public static function headerName(): string
    {
        return self::enforced() ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
    }

    public static function policy(): string
    {
        $nonce = "'nonce-" . self::nonce() . "'";
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' {$nonce}",
            "script-src-attr 'none'",
            "style-src 'self' {$nonce}",
            "style-src-elem 'self' {$nonce}",
            // style="" attributes of the legacy templates: they cannot run code.
            "style-src-attr 'unsafe-inline'",
            // Alliance logos and [img] tags of alliance texts may come from other sites.
            "img-src 'self' data: https: http:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            'report-uri ' . self::REPORT_URI,
        ]);
    }

    public static function send(): void
    {
        if (!headers_sent()) {
            header(self::headerName() . ': ' . self::policy());
        }
    }
}
