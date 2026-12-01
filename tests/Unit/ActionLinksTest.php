<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Construction actions stay POST forms with the CSRF token but look like the links of the skin.
 */
final class ActionLinksTest extends TestCase
{
    public function testConstructionButtonsAreDrawnAsLinks(): void
    {
        $root = dirname(__DIR__, 2);
        $templates = $root . '/templates/OpenGame/';
        $row = (string) file_get_contents($templates . 'buildings_builds_row.tpl');
        self::assertStringContainsString('<button class="xn-link" type="submit" name="cmd" value="insert"><font color="#00FF00">{{BuildClickLabel}}</font></button>', $row);
        self::assertStringContainsString('<font color="#FF0000">{{BuildClickLabel}}</font>', $row);
        foreach (['buildings_research_script.tpl', 'info_buildings_destroy.tpl'] as $file) {
            self::assertStringContainsString('<button class="xn-link"', (string) file_get_contents($templates . $file), $file);
        }
        self::assertStringContainsString('<button class="xn-link" type="submit" name="cmd" value="search">', (string) file_get_contents($root . '/src/View/ConstructionPages.php'));
        self::assertStringContainsString('<button class="xn-link"', \Xmke\Xnova\View\BuildingQueueView::actionForm('remove', 2, 'x'));

        $css = (string) file_get_contents($root . '/css/layout.css');
        self::assertMatchesRegularExpression('~button\.xn-link \{[^}]*border: 0;[^}]*font-weight: 700;[^}]*color: #e6ebfb;~s', $css);
        self::assertMatchesRegularExpression('~form\.xn-link-form \{\s*display: inline;~', $css);
    }
}
