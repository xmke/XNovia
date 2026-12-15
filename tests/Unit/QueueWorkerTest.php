<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The queues progress in the queue worker only: the pages change them (add, remove, cancel,
 * order) with guarded writes and never complete, start or deliver anything.
 */
final class QueueWorkerTest extends TestCase
{
    private static function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    public function testPagesNeverMakeTheQueuesProgress(): void
    {
        $progress = '~BuildingQueue::(process|complete|startNext)\(|ResearchQueue::complete\(|->updateQueue\(|Shipyard::progress\(~';
        $offenders = [];
        foreach (SourceScanTest::sources() as $path => $source) {
            $path = str_replace(chr(92), '/', $path);
            if ((str_contains($path, 'src/Controller/') || str_contains($path, 'src/View/') || str_contains($path, 'src/Game/Fleet/'))
                && preg_match($progress, $source)) {
                $offenders[] = $path;
            }
        }
        self::assertSame([], $offenders);
    }

    public function testBuildingQueueLoadsOwnerVacationMode(): void
    {
        self::assertMatchesRegularExpression(
            "~'buildings' => \\[[^\\]]*\\bu\\.vacation_mode\\b~",
            self::source('src/Game/Queue/QueueWorker.php')
        );
    }

    public function testPlayerActionsAreGuardedOnTheQueue(): void
    {
        $queue = self::source('src/Game/Queue/BuildingQueue.php');
        // Saved only on the queue read; a cancel refunds only a started (paid) entry.
        self::assertStringContainsString("AND COALESCE(`b_building_id`, \\'\\') = ? AND `b_building` = ?", $queue);
        self::assertStringContainsString("if (\$Element != false && (int) \$CurrentPlanet['b_building'] !== 0)", $queue);
        // Completion by difference, never below zero (demolition).
        self::assertStringContainsString('{$column} = GREATEST({$column} + ?, 0)', $queue);
        $pages = self::source('src/View/ConstructionPages.php');
        self::assertStringContainsString('BuildingQueue::savePlanet($CurrentPlanet, $before)', $pages);
        self::assertStringContainsString('$shipyard->saved', $pages);
    }

    public function testShipyardDeliversUnitsByDifference(): void
    {
        $shipyard = self::source('src/Game/Shipyard.php');
        self::assertStringContainsString('"{$quoted} = {$quoted} + ?, "', $shipyard);
        self::assertStringContainsString('b_hangar_id <=> ? AND b_hangar <=> ?', $shipyard);
    }

    public function testPagesNeverRunTheFleets(): void
    {
        $missions = '~FleetProcessor::processDue\(|MissionDispatcher|MissileImpacts::process\(|DueEvents::find\(~';
        $offenders = [];
        foreach (SourceScanTest::sources() as $path => $source) {
            $path = str_replace(chr(92), '/', $path);
            if ((str_contains($path, 'src/Controller/') || str_contains($path, 'src/View/') || str_contains($path, 'src/Http/'))
                && preg_match($missions, $source)) {
                $offenders[] = $path;
            }
        }
        self::assertSame([], $offenders);
        // The target of a combat is locked for the battle (queue worker deliveries).
        self::assertStringContainsString("`planet_type` = ? FOR UPDATE', ''", self::source('src/Game/Fleet/Mission/AttackMission.php'));
    }
}
