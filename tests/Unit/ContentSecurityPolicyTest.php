<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Http\Routes;
use Xmke\Xnova\Security\ContentSecurityPolicy;
use Xmke\Xnova\View\Template;

final class ContentSecurityPolicyTest extends TestCase
{
    public function testNonceIsRandomAndStableForTheResponse(): void
    {
        $nonce = ContentSecurityPolicy::nonce();
        self::assertMatchesRegularExpression('~^[A-Za-z0-9+/]{24}$~', $nonce);
        self::assertSame($nonce, ContentSecurityPolicy::nonce());
        self::assertSame($nonce, Template::engine()->render('{{csp_nonce}}'));
    }

    public function testPolicyAllowsOnlyOwnAndNoncedScripts(): void
    {
        $policy = ContentSecurityPolicy::policy();
        self::assertStringContainsString("script-src 'self' 'nonce-" . ContentSecurityPolicy::nonce() . "'", $policy);
        self::assertStringContainsString("script-src-attr 'none'", $policy);
        self::assertStringContainsString("object-src 'none'", $policy);
        self::assertStringContainsString("base-uri 'self'", $policy);
        self::assertStringContainsString("frame-ancestors 'self'", $policy);
        self::assertStringContainsString('report-uri ' . ContentSecurityPolicy::REPORT_URI, $policy);
        self::assertStringNotContainsString("'unsafe-eval'", $policy);
        self::assertDoesNotMatchRegularExpression("~script-src[^;]*'unsafe-inline'~", $policy);
    }

    public function testPolicyIsEnforced(): void
    {
        putenv('XNOVIA_CSP');
        self::assertSame('Content-Security-Policy', ContentSecurityPolicy::headerName());
        putenv('XNOVIA_CSP=report-only');
        self::assertSame('Content-Security-Policy-Report-Only', ContentSecurityPolicy::headerName());
        putenv('XNOVIA_CSP');
    }

    public function testReportEndpointIsPublicAndTakesBrowserPosts(): void
    {
        $route = Routes::find('csp_report');
        self::assertNotNull($route);
        self::assertFalse($route->csrf);
        foreach (Routes::all() as $name => $other) {
            if ($name !== 'csp_report') {
                self::assertTrue($other->csrf, "{$name} must check the CSRF token");
            }
        }
    }

    public function testEveryEntryPointSendsThePolicy(): void
    {
        $root = dirname(__DIR__, 2);
        self::assertStringContainsString('ContentSecurityPolicy::send()', (string) file_get_contents("{$root}/src/Http/Kernel.php"));
        self::assertStringContainsString('ContentSecurityPolicy::send()', (string) file_get_contents("{$root}/install/index.php"));
        self::assertStringContainsString('Content-Security-Policy', (string) file_get_contents("{$root}/.htaccess"));
        self::assertStringContainsString('Content-Security-Policy', (string) file_get_contents("{$root}/docker/nginx.conf"));
    }
}
