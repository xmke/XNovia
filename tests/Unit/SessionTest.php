<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Security\Session;

final class SessionTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testActiveSessionsStaySignedIn(): void
    {
        $now = 1_000_000;
        $_SESSION = ['user_id' => 7, 'started_at' => $now - 3600, 'last_seen' => $now - 60];
        Session::expire($now);
        self::assertSame(7, $_SESSION['user_id']);
        self::assertSame($now, $_SESSION['last_seen']);
        self::assertSame($now - 3600, $_SESSION['started_at']);
    }

    public function testActivityIsRecordedOncePerTouchPeriod(): void
    {
        $now = 1_000_000;
        $session = ['user_id' => 7, 'started_at' => $now - 3600, 'last_seen' => $now - Session::TOUCH + 1];
        $_SESSION = $session;
        Session::expire($now);
        // Unchanged: the request does not write the session file.
        self::assertSame($session, $_SESSION);

        $_SESSION = [];
        Session::expire($now);
        self::assertSame(['started_at' => $now, 'last_seen' => $now], $_SESSION);
    }

    public function testIdleSessionsAreEmptied(): void
    {
        $now = 1_000_000;
        $_SESSION = ['user_id' => 7, 'csrf_token' => 'x', 'started_at' => $now - 7300, 'last_seen' => $now - Session::IDLE - 1];
        Session::expire($now);
        self::assertArrayNotHasKey('user_id', $_SESSION);
        self::assertArrayNotHasKey('csrf_token', $_SESSION);
        self::assertSame($now, $_SESSION['started_at']);
    }

    public function testSessionsEndAfterTheirAbsoluteLifetime(): void
    {
        $now = 1_000_000;
        $_SESSION = ['user_id' => 7, 'started_at' => $now - Session::ABSOLUTE - 1, 'last_seen' => $now - 10];
        Session::expire($now);
        self::assertArrayNotHasKey('user_id', $_SESSION);
    }

    public function testOnlyTheChangesOfTheRequestAreWritten(): void
    {
        // Another request saved 'other' and changed 'notice' while this one ran.
        $stored = ['account_id' => 1, 'notice' => 'theirs', 'other' => 'x', 'flash' => 1];
        $before = ['account_id' => 1, 'notice' => 'old', 'flash' => 1];
        $after = ['account_id' => 1, 'notice' => 'old', 'universe_id' => 3];
        self::assertSame(
            ['account_id' => 1, 'notice' => 'theirs', 'other' => 'x', 'universe_id' => 3],
            Session::merge($stored, $before, $after),
        );
        self::assertSame([], Session::merge($stored, $stored, []));
    }

    public function testCookieAndIdSettings(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Security/Session.php');
        foreach (["'use_strict_mode' => 1", "'use_only_cookies' => 1", "'use_trans_sid' => 0", "'cookie_httponly' => 1", "'cookie_samesite' => 'Lax'", "'cookie_secure' => self::https()"] as $setting) {
            self::assertStringContainsString($setting, $source);
        }
        $authentication = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Common/Authentication.php');
        self::assertStringContainsString('session_regenerate_id(true);', $authentication);
    }

    public function testSecureCookiesOverHttps(): void
    {
        $previous = $_SERVER['HTTPS'] ?? null;
        $_SERVER['HTTPS'] = 'on';
        self::assertTrue(Session::https());
        $_SERVER['HTTPS'] = 'off';
        self::assertFalse(Session::https());
        if ($previous === null) {
            unset($_SERVER['HTTPS']);
        } else {
            $_SERVER['HTTPS'] = $previous;
        }
    }
}
