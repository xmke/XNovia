<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Templates and PHP code must not write markup that the Content-Security-Policy blocks.
 */
final class CspSourceTest extends TestCase
{
    /** @return array<string, string> */
    private static function markupSources(): array
    {
        $root = dirname(__DIR__, 2);
        $sources = SourceScanTest::sources();
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/templates", \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === 'tpl') {
                $sources[substr($file->getPathname(), strlen($root) + 1)] = (string) file_get_contents($file->getPathname());
            }
        }
        return $sources;
    }

    /** @return list<string> "path:line" of every line matching $pattern */
    private static function find(string $pattern): array
    {
        $found = [];
        foreach (self::markupSources() as $path => $source) {
            foreach (preg_split('/\R/', $source) as $number => $line) {
                if (preg_match($pattern, $line)) {
                    $found[] = $path . ':' . ($number + 1);
                }
            }
        }
        return $found;
    }

    public function testInlineScriptsCarryTheNonce(): void
    {
        // <script> without src= must have nonce="{{csp_nonce}}" or ContentSecurityPolicy::nonce().
        self::assertSame([], self::find('~<script(?![^>]*\b(src|nonce)=)[^>]*>~i'));
    }

    public function testStyleBlocksCarryTheNonce(): void
    {
        // style="" attributes stay allowed (style-src-attr): they cannot run code.
        $found = self::find('~<style(?![^>]*\bnonce=)[^>]*>~i');
        // The variables page adds the nonce to the style block printed by phpinfo().
        $found = array_filter($found, static fn (string $line): bool => !str_contains($line, 'VariablesController.php'));
        self::assertSame([], array_values($found));
    }

    public function testNoInlineEventHandlers(): void
    {
        // onclick="...", onmouseover='...', OnClick=\"...\": use data-click (scripts/actions.js) instead.
        $found = self::find('~<[^>]*\son(click|change|key\w+|mouse\w+|focus|blur|load|unload|submit|input)\s*=~i');
        // UserText matches the handler of the combat reports stored before (see the test below).
        $found = array_filter($found, static fn (string $line): bool => !str_contains($line, 'UserText.php'));
        self::assertSame([], array_values($found));
    }

    public function testNoJavascriptUrls(): void
    {
        self::assertSame([], self::find('~javascript:~i'));
    }

    public function testPageFunctionsOfTheActionsExist(): void
    {
        $root = dirname(__DIR__, 2);
        $actions = (string) file_get_contents("{$root}/scripts/actions.js");
        preg_match('~PAGE_FUNCTIONS = new Set\(\[(.*?)\]\)~s', $actions, $list);
        preg_match_all("~'(\w+)'~", $list[1], $names);
        $defined = '';
        foreach (array_merge(glob("{$root}/scripts/*.js"), glob("{$root}/templates/OpenGame/*.tpl")) as $file) {
            $defined .= file_get_contents($file);
        }
        foreach ($names[1] as $name) {
            self::assertMatchesRegularExpression('~(function\s+' . $name . '\s*\(|window\.' . $name . '\s*=)~', $defined, $name);
        }
    }

    public function testTooltipsAreDataAttributes(): void
    {
        $attributes = \Xmke\Xnova\View\Html::tooltip('<b>"x"</b>', 'WIDTH 150');
        self::assertSame(' data-tooltip-html="&lt;b&gt;&quot;x&quot;&lt;/b&gt;" data-tooltip-options="WIDTH 150"', $attributes);
    }

    public function testStoredCombatReportLinksLoseTheirInlineHandler(): void
    {
        $html = \Xmke\Xnova\View\UserText::message([
            'message_type' => 3,
            'message_text' => "<a href # OnClick=\"f( 'index.php?page=combat_report&report=ab12', '');\" >report</a>",
        ]);
        self::assertSame('<a href="index.php?page=combat_report&report=ab12" data-click="popup">report</a>', $html);
    }
}
