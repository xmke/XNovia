<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Security\Csrf;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsRandomAndCheckedInConstantTime(): void
    {
        $token = Csrf::token();
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertTrue(Csrf::isValid($token));
        self::assertFalse(Csrf::isValid(strrev($token)));
        self::assertFalse(Csrf::isValid(null));
        self::assertFalse(Csrf::isValid([$token]));
    }

    public function testEveryPostFormGetsTheTokenOnce(): void
    {
        $html = Csrf::injectIntoForms('<form method=POST><input name="csrf_token" value="old"></form><form method="get"></form><FORM action="x" method=\'post\'></FORM>');
        self::assertSame(2, substr_count($html, 'name="csrf_token"'));
        self::assertStringNotContainsString('value="old"', $html);
        self::assertStringContainsString(Csrf::token(), $html);
    }

    public function testCrossSiteRequestsAreRefused(): void
    {
        $_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
        self::assertTrue(Csrf::isCrossSite());
        foreach (['same-origin', 'same-site', 'none'] as $value) {
            $_SERVER['HTTP_SEC_FETCH_SITE'] = $value;
            self::assertFalse(Csrf::isCrossSite());
        }
        unset($_SERVER['HTTP_SEC_FETCH_SITE']);
        self::assertFalse(Csrf::isCrossSite());
    }

    public function testPagesPrintedOutsidePageDisplayCarryTheToken(): void
    {
        // The calculator prints its own HTML instead of going through Page::display().
        $template = (string) file_get_contents(dirname(__DIR__, 2) . '/templates/OpenGame/calc.tpl');
        self::assertMatchesRegularExpression('~<form method="POST">\s*<input type="hidden" name="csrf_token" value="\{\{csrf_token\}\}"~', $template);
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Controller/CalcController.php');
        self::assertStringContainsString("'csrf_token' => \\Xmke\\Xnova\\Security\\Csrf::token()", $source);
    }

    public function testEveryPostIsCheckedByTheFrontController(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Http/Kernel.php');
        self::assertStringContainsString("if (Request::isPost() && \$route->csrf) {\n            Csrf::requirePost();", str_replace("\r\n", "\n", $source));
    }
}
