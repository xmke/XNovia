<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xmke\Xnova\Core\BackgroundWorker;
use Xmke\Xnova\Game\Planet\ResourceWorker;
use Xmke\Xnova\Tests\Support\ScriptedPdo;

/**
 * The resource worker never waits for a planet another transaction holds (a battle, a page):
 * it locks its chunks with SKIP LOCKED and credits only what it locked; the held planets are
 * credited at the next tick. A lock conflict does not cost the worker its connection and lock.
 */
final class ResourceWorkerLocksTest extends TestCase
{
    protected function tearDown(): void
    {
        ScriptedPdo::reset();
    }

    public function testCreditAllSkipsHeldPlanetsInsteadOfWaiting(): void
    {
        $pdo = ScriptedPdo::install([
            '/MIN\(id\)/' => [['low' => '1', 'high' => '400']],
            '/SKIP LOCKED/' => [['id' => '3'], ['id' => '7']],
        ]);
        (new ResourceWorker())->creditAll(1000.0);

        $locks = $pdo->matching('/FOR UPDATE SKIP LOCKED/');
        self::assertCount(1, $locks);
        self::assertStringContainsString('ORDER BY id FOR UPDATE SKIP LOCKED', $locks[0]);
        $updates = $pdo->matching('/^UPDATE game_planets SET/');
        self::assertCount(1, $updates);
        // Only the planets locked are credited: no range update that would wait on a held row.
        self::assertStringContainsString('id IN (?, ?)', $updates[0]);
        self::assertStringNotContainsString('BETWEEN', $updates[0]);
        $update = array_values(array_filter($pdo->statements, static fn (array $s): bool => str_starts_with($s['sql'], 'UPDATE game_planets SET')))[0];
        self::assertSame([1000.0, 1000.0, 1000.0, 1000.0, 3, 7, 1000.0, 1000.0], array_values($update['parameters']));
    }

    public function testNothingLockedNothingWritten(): void
    {
        $pdo = ScriptedPdo::install(['/MIN\(id\)/' => [['low' => '1', 'high' => '1200']]]);
        (new ResourceWorker())->creditAll(1000.0);

        self::assertCount(3, $pdo->matching('/FOR UPDATE SKIP LOCKED/'));
        self::assertSame([], $pdo->matching('/^UPDATE /'));
    }

    public function testRefreshBeforeAPaymentWaitsForThePlanet(): void
    {
        $pdo = ScriptedPdo::install();
        (new ResourceWorker())->refreshPlanets([9, 4, 9], [], 1000.0);

        self::assertSame([], $pdo->matching('/SKIP LOCKED/'));
        $updates = $pdo->matching('/^UPDATE game_planets SET/');
        self::assertCount(1, $updates);
        self::assertStringContainsString('id IN (?, ?)', $updates[0]);
    }

    public function testHeldPlanetsKeepTheirMarkForTheNextTick(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Game/Planet/ResourceWorker.php');
        // Rates stored only for the planets locked without waiting, inside one short transaction.
        self::assertMatchesRegularExpression('/Database::transaction\(function \(\) use \(\$rows\): void \{\s*\$free = array_flip\(self::lockFree\(/', $source);
        self::assertStringContainsString('$this->rates($config, false, $ids, false);', $source);
    }

    public function testLockConflictsAreRecognised(): void
    {
        foreach ([1213 => true, 1205 => true, 2006 => false, 1062 => false] as $code => $conflict) {
            $driver = new PDOException('driver');
            $driver->errorInfo = ['HY000', $code, 'message'];
            $error = new RuntimeException('Database operation failed.', 0, $driver);
            self::assertSame($conflict, BackgroundWorker::isLockConflict($error), (string) $code);
        }
        self::assertFalse(BackgroundWorker::isLockConflict(new RuntimeException('other')));
    }

    public function testLockConflictKeepsTheWorkerLockAndConnection(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Core/BackgroundWorker.php');
        self::assertMatchesRegularExpression('/if \(!self::isLockConflict\(\$error\)\) \{\s*\$errors\+\+;\s*\$hasLock = false;/', $source);
    }
}
