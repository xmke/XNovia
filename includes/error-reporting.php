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

function xnovia_fail(string $summary): void
{
    $reference = bin2hex(random_bytes(6));
    $request = PHP_SAPI === 'cli'
        ? 'cli ' . implode(' ', array_slice($_SERVER['argv'] ?? [], 0, 3))
        : ($_SERVER['REQUEST_METHOD'] ?? '?') . ' ' . preg_replace('/(csrf_token|token|code)=[^&]*/i', '$1=...', (string) ($_SERVER['REQUEST_URI'] ?? ''));
    xnovia_log("XNovia error [{$reference}] {$request}: {$summary}");
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Error [{$reference}], see the PHP error log.\n");
        return;
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error</title></head><body>'
        . '<p>An internal error occurred. Please try again later.</p>'
        . '<p><small>Reference: ' . $reference . '</small></p></body></html>';
}

set_exception_handler(static function (Throwable $exception): void {
    $trace = str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $exception->getTraceAsString());
    xnovia_fail(sprintf('%s: %s at %s:%d | %s', $exception::class, $exception->getMessage(),
        str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $exception->getFile()), $exception->getLine(), $trace));
    exit(1);
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        // PHP has already logged the fatal error itself; give the visitor the generic page.
        xnovia_fail('fatal error at ' . str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $error['file']) . ':' . $error['line']);
    }
});
