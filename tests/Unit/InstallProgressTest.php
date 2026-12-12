<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xmke\Xnova\Install\Progress;
use Xmke\Xnova\Install\TracedConnection;

final class InstallProgressTest extends TestCase
{
    public function testStatementsAreDescribed(): void
    {
        self::assertSame(['create_table', 'game_users'], TracedConnection::describe("\n CREATE TABLE IF NOT EXISTS `game_users` (`id` INT)"));
        self::assertSame(['alter_table', 'game_planets'], TracedConnection::describe('ALTER TABLE `game_planets` ADD INDEX `a` (`b`)'));
        self::assertSame(['create_trigger', 'game_users_ai'], TracedConnection::describe('CREATE DEFINER=CURRENT_USER TRIGGER `game_users_ai` AFTER INSERT ON x'));
        self::assertSame(['drop_view', 'game_v'], TracedConnection::describe('DROP VIEW IF EXISTS `game_v`'));
        self::assertSame(['rename_table', 'old'], TracedConnection::describe('RENAME TABLE `old` TO `new`'));
        self::assertSame(['insert_into', 'game_config'], TracedConnection::describe('INSERT INTO `game_config` VALUES (1)'));
        self::assertNull(TracedConnection::describe('SET FOREIGN_KEY_CHECKS = 0'));
        self::assertNull(TracedConnection::describe('UPDATE `game_config` SET a = 1'));
    }

    public function testStepsReportTheirResultOnceEvenWhenNested(): void
    {
        $events = [];
        $progress = new Progress(['outer' => 'Outer {detail}', 'inner' => 'Inner'], static function (array $event) use (&$events): void {
            $events[] = $event;
        });
        $progress->section('Heading');
        self::assertSame(3, $progress->step('outer', ['detail' => 'x'], static fn (): int => $progress->step('inner', [], static fn (): int => 3)));
        $progress->step('hidden', [], static fn (): null => null);
        try {
            $progress->step('inner', [], static fn () => throw new RuntimeException('no'));
            self::fail('The exception must be rethrown.');
        } catch (RuntimeException) {
        }

        self::assertSame([
            ['type' => 'section', 'text' => 'Heading'],
            ['type' => 'step', 'text' => 'Outer x'],
            ['type' => 'result', 'ok' => true],
            ['type' => 'step', 'text' => 'Inner'],
            ['type' => 'result', 'ok' => false],
        ], $events);
    }
}
