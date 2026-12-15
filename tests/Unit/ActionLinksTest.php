<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Construction actions stay POST forms with the CSRF token but look like the links of the skin.
 */
final class ActionLinksTest extends TestCase
{
    public function testOnlyAffordableActionsCanBeEnabledByTheResourceBar(): void
    {
        $data = ['allowed' => true, 'link_form' => true, 'ready' => false, 'cost' => '{"metal":8000}',
            'csrf_token' => 'example', 'BuildClickLabel' => 'Build', 'Rechercher' => 'Research'];
        foreach (['building_upgrade', 'buildings_research_row'] as $name) {
            $html = \Xmke\Xnova\View\Template::render($name, $data);
            self::assertStringContainsString('data-buy-cost="{&quot;metal&quot;:8000}" disabled', $html);
            self::assertStringContainsString('name="csrf_token" value="example"', $html);
            self::assertStringContainsString('#FF0000', $html);
            $html = \Xmke\Xnova\View\Template::render($name, ['ready' => true] + $data);
            self::assertStringNotContainsString(' disabled', $html);
            self::assertStringContainsString('#00FF00', $html);
            $html = \Xmke\Xnova\View\Template::render($name, ['allowed' => false, 'link_form' => false] + $data);
            self::assertStringNotContainsString('data-buy-cost', $html);
        }
    }

    public function testUnitRowsCanBecomeAffordableWithoutReloading(): void
    {
        foreach ([true, false] as $defense) {
            $data = ['id' => 204, 'defense' => $defense, 'ready' => false, 'max_label' => '0',
                'unit_cost' => '{"metal":100}', 'limit' => 4];
            $row = \Xmke\Xnova\View\Template::render('buildings_unit_row', ['buildable' => true] + $data);
            self::assertStringContainsString('data-buy-cost="{&quot;metal&quot;:100}"', $row);
            self::assertStringContainsString('data-unit-limit="4" disabled', $row);
            self::assertStringContainsString('max (0)', $row);
            self::assertSame(2, substr_count($row, ' disabled'));
            $full = \Xmke\Xnova\View\Template::render('buildings_unit_row', ['full' => 'Full'] + $data);
            self::assertStringNotContainsString('data-buy-cost', $full);
            self::assertStringContainsString('Full', $full);
        }
    }

    public function testConstructionButtonsAreDrawnAsLinks(): void
    {
        $root = dirname(__DIR__, 2);
        $templates = $root . '/templates/OpenGame/';
        $row = (string) file_get_contents($templates . 'building_upgrade.tpl');
        self::assertStringContainsString('<button class="xn-link" type="submit" name="cmd" value="insert"', $row);
        self::assertStringContainsString('<font color="#FF0000">{{BuildClickLabel}}</font>', $row);
        foreach (['buildings_research_script.tpl', 'info_buildings_destroy.tpl'] as $file) {
            self::assertStringContainsString('<button class="xn-link"', (string) file_get_contents($templates . $file), $file);
        }
        self::assertStringContainsString('<button class="xn-link" type="submit" name="cmd" value="search"', (string) file_get_contents($templates . 'buildings_research_row.tpl'));
        self::assertStringContainsString('<button class="xn-link"', \Xmke\Xnova\View\BuildingQueueView::actionForm('remove', 2, 'x'));

        $css = (string) file_get_contents($root . '/css/layout.css');
        self::assertMatchesRegularExpression('~button\.xn-link \{[^}]*border: 0;[^}]*font-weight: 700;[^}]*color: #e6ebfb;~s', $css);
        self::assertMatchesRegularExpression('~form\.xn-link-form \{\s*display: inline;~', $css);
    }
}
