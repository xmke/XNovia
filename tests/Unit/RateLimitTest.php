<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RateLimitTest extends TestCase
{
    /** @return iterable<array{string, string}> controller => bucket prefix that must be counted */
    public static function limitedActions(): iterable
    {
        yield ['LoginController', 'Authentication::allowLoginAttempt('];
        yield ['LostpasswordController', "'pwreset:address:'"];
        yield ['LostpasswordController', "'pwreset:account:'"];
        yield ['Lobby/AccountController', "'password-check:account:'"];
        yield ['Lobby/LobbyController', "'join:account:'"];
        yield ['RegController', "'register:address:'"];
        yield ['MessagesController', "'message:'"];
    }

    #[DataProvider('limitedActions')]
    public function testSensitiveActionsAreLimited(string $controller, string $bucket): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . "/src/Controller/{$controller}.php");
        self::assertStringContainsString($bucket, $source);
    }

    public function testSignInKeepsItsLimits(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Common/Authentication.php');
        self::assertMatchesRegularExpression("~'account:' \. mb_strtolower\(\\\$username, 'UTF-8'\) => 15~", $source);
        self::assertMatchesRegularExpression("~'address:' \. \\\$address => 100~", $source);
    }

    public function testRefusalsAnswer429InEveryLanguage(): void
    {
        $root = dirname(__DIR__, 2);
        self::assertStringContainsString('http_response_code(429)', (string) file_get_contents("{$root}/src/Security/RateLimit.php"));
        foreach (['en', 'fr', 'it'] as $language) {
            $lang = [];
            include "{$root}/language/{$language}/system.mo";
            self::assertNotEmpty($lang['sys_too_many_requests'] ?? null, $language);
            self::assertNotEmpty($lang['sys_too_many_requests_title'] ?? null, $language);
        }
    }
}
