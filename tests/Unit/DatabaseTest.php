<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Core\Database;

final class DatabaseTest extends TestCase
{
    public function testPlainIdentifiersAreQuoted(): void
    {
        self::assertSame('`metal_mine`', Database::identifier('metal_mine'));
    }

    /** @return iterable<array{string}> */
    public static function injectedIdentifiers(): iterable
    {
        yield ['id`; DROP TABLE users; --'];
        yield ['id = 1 OR 1'];
        yield ['1id'];
        yield ['metal mine'];
        yield [''];
        yield [str_repeat('a', 65)];
    }

    #[DataProvider('injectedIdentifiers')]
    public function testOtherIdentifiersAreRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Database::identifier($name);
    }

    public function testPlaceholderLists(): void
    {
        self::assertSame('?, ?, ?', Database::placeholders(3));
        $this->expectException(\InvalidArgumentException::class);
        Database::placeholders(0);
    }

    public function testConnectionSettingsCannotInjectDsnParameters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Database::connect('localhost;unix_socket=/tmp/x', 'user', 'password', 'game');
    }

    public function testConnectionsRefuseSeveralStatementsPerCall(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Core/Database.php');
        self::assertStringContainsString('Pdo\Mysql::ATTR_MULTI_STATEMENTS => false', $source);
        self::assertStringContainsString('PDO::ATTR_EMULATE_PREPARES => false', $source);
    }
}
