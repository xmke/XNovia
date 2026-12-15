<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\View\ShipyardQueueView;

final class ShipyardQueueViewTest extends TestCase
{
    private const ITEMS = [
        ['label' => 'Light fighter', 'qty' => 10, 'speed' => 60.0],
        ['label' => 'Rocket launcher', 'qty' => 5, 'speed' => 30.0],
    ];

    public function testRowsAtTheStart(): void
    {
        $state = ShipyardQueueView::rows(self::ITEMS, 0);
        self::assertSame([
            ['label' => 'Light fighter', 'left' => 10, 'next' => 60.0, 'end' => 600.0],
            ['label' => 'Rocket launcher', 'left' => 5, 'next' => null, 'end' => 750.0],
        ], $state['rows']);
        self::assertSame(750.0, $state['total']);
    }

    public function testRowsDuringTheFirstOrder(): void
    {
        // 150 s: 2 fighters built, the third one is half done.
        $state = ShipyardQueueView::rows(self::ITEMS, 150);
        self::assertSame(8, $state['rows'][0]['left']);
        self::assertSame(30.0, $state['rows'][0]['next']);
        self::assertSame(450.0, $state['rows'][0]['end']);
        self::assertSame(600.0, $state['total']);
    }

    public function testFinishedOrdersDisappear(): void
    {
        // 620 s: the fighters are done, the first launcher is two thirds done.
        $state = ShipyardQueueView::rows(self::ITEMS, 620);
        self::assertCount(1, $state['rows']);
        self::assertSame('Rocket launcher', $state['rows'][0]['label']);
        self::assertSame(5, $state['rows'][0]['left']);
        self::assertSame(10.0, $state['rows'][0]['next']);
        self::assertSame(130.0, $state['total']);
        self::assertSame([], ShipyardQueueView::rows(self::ITEMS, 10000)['rows']);
    }

    public function testTemplateKeepsTheQueueInATableUpdatedWithoutInlineHandlers(): void
    {
        $template = (string) file_get_contents(TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/buildings_script.tpl');
        self::assertStringContainsString('<table width="{{queue_width}}" id="xn-yard-queue">', $template);
        self::assertStringContainsString('<script nonce="{{csp_nonce}}">', $template);
        self::assertStringContainsString('var items = {{{data}}};', $template);
        self::assertStringNotContainsString('<select', $template);
    }

    public function testQueueRefreshCannotResubmitAnOrder(): void
    {
        $pages = (string) file_get_contents(dirname(__DIR__, 2) . '/src/View/ConstructionPages.php');
        foreach (['fleet', 'defense'] as $mode) {
            self::assertMatchesRegularExpression(
                "~self::order\\([^;]+\\);\\s*(?://[^\\n]*\\s*)?Request::redirect\\('index\\.php\\?page=buildings&mode=$mode'\\);~",
                $pages
            );
        }
    }

    public function testOwnedCountsFollowTheDeliveries(): void
    {
        $template = (string) file_get_contents(TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/buildings_script.tpl');
        self::assertStringContainsString("document.querySelectorAll('[data-unit-count]')", $template);
        self::assertStringContainsString('Number(count.dataset.base) + (built[count.dataset.unitCount] || 0)', $template);
        $pages = (string) file_get_contents(dirname(__DIR__, 2) . '/src/View/ConstructionPages.php');
        // Shipyard and defense pages: the count is always present (hidden at 0) with its starting value.
        self::assertSame(2, substr_count($pages, "Template::render('buildings_unit_row'"));
        $row = (string) file_get_contents(TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/buildings_unit_row.tpl');
        self::assertStringContainsString('<span data-unit-count="{{id}}" data-base="{{count}}"', $row);
        self::assertStringContainsString("'id' => (int) \$item['ship_id']", (string) file_get_contents(dirname(__DIR__, 2) . '/src/View/ShipyardQueueView.php'));
    }
}
