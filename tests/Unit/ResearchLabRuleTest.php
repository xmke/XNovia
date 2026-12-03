<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Game\Queue\ResearchQueue;

final class ResearchLabRuleTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['game_config'] = ['BuildLabWhileRun' => '0'];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['game_config']);
    }

    public function testLabIsFoundAnywhereInTheBuildingQueue(): void
    {
        self::assertFalse(ResearchQueue::labInQueue(['b_building_id' => '0']));
        self::assertFalse(ResearchQueue::labInQueue(['b_building_id' => '1,1,60,1000,build']));
        self::assertTrue(ResearchQueue::labInQueue(['b_building_id' => '31,1,60,1000,build']));
        self::assertTrue(ResearchQueue::labInQueue(['b_building_id' => '1,1,60,1000,build;31,2,60,1060,build']));
        self::assertTrue(ResearchQueue::labInQueue(['b_building_id' => '31,1,60,1000,destroy']));
        self::assertFalse(ResearchQueue::labInQueue(['b_building_id' => '310,1,60,1000,build']));
    }

    public function testNoResearchWhileTheLabOfThePlanetIsInTheQueue(): void
    {
        self::assertTrue(ResearchQueue::labAvailable(['b_building_id' => '2,1,60,1000,build']));
        self::assertFalse(ResearchQueue::labAvailable(['b_building_id' => '2,1,60,1000,build;31,1,60,1060,build']));
    }

    public function testNoLabWorkWhileAResearchRuns(): void
    {
        self::assertTrue(ResearchQueue::canUpgradeLab(['b_tech_planet' => '0']));
        self::assertFalse(ResearchQueue::canUpgradeLab(['b_tech_planet' => '42']));
    }

    public function testTheSettingCanAllowBoth(): void
    {
        $GLOBALS['game_config']['BuildLabWhileRun'] = '1';
        self::assertTrue(ResearchQueue::canUpgradeLab(['b_tech_planet' => '42']));
        self::assertTrue(ResearchQueue::labAvailable(['b_building_id' => '31,1,60,1000,build']));
    }

    public function testTheRuleIsEnforcedOnTheServer(): void
    {
        $root = dirname(__DIR__, 2);
        self::assertStringContainsString('if ((int) $Element === 31 && !ResearchQueue::canUpgradeLab($CurrentUser)) {', (string) file_get_contents("{$root}/src/Game/Queue/BuildingQueue.php"));
        self::assertStringContainsString("if ( \$bContinue && \\Xmke\\Xnova\\Game\\TechTree::isAvailable(", (string) file_get_contents("{$root}/src/View/ConstructionPages.php"));
    }

    public function testCancelButtonDisappearsWhenTheResearchEnds(): void
    {
        $root = dirname(__DIR__, 2);
        $template = (string) file_get_contents("{$root}/templates/OpenGame/buildings_research_script.tpl");
        self::assertStringContainsString('<form id="brp-cancel"', $template);
        self::assertStringContainsString("{{continue}}</a>', 'brp-cancel');", $template);
        $script = (string) file_get_contents("{$root}/scripts/countdown.js");
        // Hidden as soon as 0:00:00 is shown, not one second later.
        self::assertMatchesRegularExpression('~if \(left <= 0\) \{\s*const hidden~', $script);
    }

    public function testBuildingCancelButtonDisappearsAtZero(): void
    {
        $root = dirname(__DIR__, 2);
        $view = (string) file_get_contents("{$root}/src/View/BuildingQueueView.php");
        self::assertStringContainsString("\$lang['DelFirstQueue'], 'blc-cancel')", $view);
        // Hidden as soon as 0:00:00 is shown, not one second later.
        self::assertMatchesRegularExpression("~if \\(left <= 0\\) \\{\\s*var cancel = document\\.getElementById\\('blc-cancel'\\);~", (string) file_get_contents("{$root}/templates/OpenGame/building_queue_script.tpl"));
        self::assertStringContainsString("\$lang['DelFirstQueue'], 'blc-cancel')", (string) file_get_contents("{$root}/src/Controller/OverviewController.php"));
        self::assertStringContainsString('<form class="xn-link-form" id="blc-cancel" action=', \Xmke\Xnova\View\BuildingQueueView::actionForm('cancel', 1, 'x', 'blc-cancel'));
        self::assertStringStartsWith('<form class="xn-link-form" action=', \Xmke\Xnova\View\BuildingQueueView::actionForm('remove', 2, 'x'));
    }
}
