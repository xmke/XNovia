<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Http\Controller;
use Xmke\Xnova\Http\Request;

/**
 * Receives the Content-Security-Policy violation reports of the browsers and writes them to the
 * PHP error log (one line each, at most 20 per session).
 */
final class CspReportController implements Controller
{
    private const MAX_BODY = 8192;
    private const MAX_PER_SESSION = 20;

    public function handle(): void
    {
        http_response_code(204);
        if (!Request::isPost()) {
            exit;
        }
        $count = (int) ($_SESSION['csp_reports'] ?? 0);
        if ($count >= self::MAX_PER_SESSION) {
            exit;
        }
        $_SESSION['csp_reports'] = $count + 1;

        $body = (string) file_get_contents('php://input', length: self::MAX_BODY);
        $report = json_decode($body, true, 4)['csp-report'] ?? null;
        if (!is_array($report)) {
            exit;
        }
        $field = static fn (string $name): string => substr(preg_replace('/[^\x20-\x7E]/', '?', (string) ($report[$name] ?? '')), 0, 200);
        xnovia_log(sprintf(
            'CSP violation: %s blocked %s on %s (%s:%s) sample "%s"',
            $field('effective-directive') ?: $field('violated-directive'),
            $field('blocked-uri'),
            preg_replace('/csrf_token=[^&]*/', 'csrf_token=...', $field('document-uri')),
            $field('source-file'),
            $field('line-number'),
            $field('script-sample')
        ));
        exit;
    }
}
