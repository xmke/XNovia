<?php

// Errors are logged, never shown: a page that fails answers with a generic message and a
// reference that matches the line written to the PHP error log.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('html_errors', '0');
ini_set('log_errors', '1');
// Stack traces without argument values (passwords, tokens).
ini_set('zend.exception_ignore_args', '1');
error_reporting(E_ALL);

/**
 * One log line: control characters (log forging with \r\n) are escaped, length is bounded.
 */
function xnovia_log(string $message): void
{
    $message = preg_replace_callback('/[\x00-\x1F\x7F]/', static fn (array $c): string => sprintf('\\x%02X', ord($c[0])), $message);
    error_log(substr((string) $message, 0, 8000));
}

/**
 * Log an error under a reference and give the visitor a generic page with that reference.
 * $details (SQL error, see Core\DatabaseException) are shown on the command line, and on the
 * page only to administrators in SQL debug mode (XNOVIA_SQL_DEBUG or the debug setting).
 *
 * @param list<string> $details
 */
function xnovia_fail(string $summary, ?string $reference = null, array $details = []): void
{
    $reference ??= bin2hex(random_bytes(6));
    $request = PHP_SAPI === 'cli'
        ? 'cli ' . implode(' ', array_slice($_SERVER['argv'] ?? [], 0, 3))
        : ($_SERVER['REQUEST_METHOD'] ?? '?') . ' ' . preg_replace('/(csrf_token|token|code)=[^&]*/i', '$1=...', (string) ($_SERVER['REQUEST_URI'] ?? ''));
    xnovia_log("XNovia error [{$reference}] {$request}: {$summary}");
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Error [{$reference}], see the PHP error log.
" . implode('', array_map(static fn (string $line): string => "  {$line}
", $details)));
        return;
    }
    $page = xnovia_error_page($reference, xnovia_error_details_allowed() ? $details : []);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: ' . ($page === null ? 'text/plain' : 'text/html') . '; charset=UTF-8');
        header('Cache-Control: no-store');
    }
    echo $page ?? "An internal error occurred. Please try again later.
Reference: {$reference}
";
}

/**
 * The error page (template error_page), or null when the templates cannot be used.
 * @param list<string> $details
 */
function xnovia_error_page(string $reference, array $details): ?string
{
    if (!defined('TEMPLATE_DIR') || !class_exists(\Xmke\Xnova\View\Template::class)) {
        return null;
    }
    try {
        return \Xmke\Xnova\View\Template::render('error_page', ['reference' => $reference, 'details' => $details]);
    } catch (Throwable) {
        return null;
    }
}

/** Administrator (of the universe or of the lobby) with the SQL debug mode on. */
function xnovia_error_details_allowed(): bool
{
    if (!class_exists(\Xmke\Xnova\Core\Database::class, false) || !\Xmke\Xnova\Core\Database::queryLogEnabled()) {
        return false;
    }
    return (defined('LEVEL_ADMIN') && (int) ($GLOBALS['user']['authlevel'] ?? 0) === LEVEL_ADMIN)
        || (class_exists(\Xmke\Xnova\Lobby\Account::class, false) && \Xmke\Xnova\Lobby\Account::isLobbyAdmin());
}

set_exception_handler(static function (Throwable $exception): void {
    $trace = str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $exception->getTraceAsString());
    // An SQL error was logged with its codes and statement: the page shows that reference.
    $database = class_exists(\Xmke\Xnova\Core\DatabaseException::class) ? \Xmke\Xnova\Core\DatabaseException::find($exception) : null;
    xnovia_fail(sprintf('%s: %s at %s:%d | %s', $exception::class, $exception->getMessage(),
        str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $exception->getFile()), $exception->getLine(), $trace),
        $database?->reference, $database?->details() ?? []);
    exit(1);
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        // PHP has already logged the fatal error itself; give the visitor the generic page.
        xnovia_fail('fatal error at ' . str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $error['file']) . ':' . $error['line']);
    }
});
