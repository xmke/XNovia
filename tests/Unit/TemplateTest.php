<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\View\Template;

final class TemplateTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}> template name => [name, source]
     */
    public static function templates(): iterable
    {
        $directory = TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === 'tpl') {
                $name = strtr(substr($file->getPathname(), strlen($directory), -4), DIRECTORY_SEPARATOR, '/');
                yield $name => [$name, (string) file_get_contents($file->getPathname())];
            }
        }
    }

    public function testEveryTemplateCompiles(): void
    {
        $count = 0;
        foreach (self::templates() as [$name]) {
            self::assertNotSame('', Template::get($name), $name);
            Template::compile(Template::get($name));
            $count++;
        }
        self::assertGreaterThan(50, $count);
    }

    /**
     * A bare {{#name}} block would push its value as the context when it is a list or a hash
     * but not when it is true, so {{../name}} would point to a different context depending on the data.
     */
    public function testBlocksSayWhatTheyDo(): void
    {
        foreach (self::templates() as [$name, $source]) {
            preg_match_all('~\{\{#\s*([^}\s]+)~', $source, $blocks);
            self::assertSame([], array_values(array_diff($blocks[1], ['if', 'each', 'with', 'unless'])), $name);
        }
    }

    public function testValuesAreEscaped(): void
    {
        self::assertSame('&lt;script&gt;&quot;&#039;', Template::renderString('{{v}}', ['v' => '<script>"\'']));
        self::assertSame('<b>', Template::renderString('{{{v}}}', ['v' => '<b>']));
    }

    public function testExistingEntitiesAreKept(): void
    {
        self::assertSame('a&amp;b &lt;', Template::renderString('{{v}}', ['v' => 'a&amp;b <']));
    }

    public function testEmptyValuesAreFalseAsInPhp(): void
    {
        $template = '{{#if v}}T{{else}}F{{/if}}{{^v}}I{{/v}}{{#unless v}}U{{/unless}}';
        foreach ([0, '0', '', null, false, []] as $value) {
            self::assertSame('FIU', Template::renderString($template, ['v' => $value]), var_export($value, true));
        }
        foreach ([1, '1', 'a', true, [0]] as $value) {
            self::assertSame('T', Template::renderString($template, ['v' => $value]), var_export($value, true));
        }
    }

    public function testBlocksAndEnclosingContexts(): void
    {
        $data = ['x' => 'X', 'rows' => [['a' => 1, 'o' => ['b' => 'B']], ['a' => 2, 'o' => false]], 'list' => [3, 4]];
        self::assertSame(
            '1XB1X|2X|3;4;',
            Template::renderString('{{#each rows}}{{a}}{{../x}}{{#with o}}{{b}}{{../a}}{{../../x}}{{/with}}|{{/each}}{{#each list}}{{.}};{{/each}}', $data),
        );
        self::assertSame('none', Template::renderString('{{#each rows}}r{{else}}none{{/each}}', ['rows' => []]));
    }

    public function testGlobalValuesAreAvailable(): void
    {
        self::assertSame(DEFAULT_SKINPATH, Template::renderString('{{skin_path}}'));
        self::assertSame('mine', Template::renderString('{{skin_path}}', ['skin_path' => 'mine']));
    }

    public function testMessageListPostsToTheDeleteMode(): void
    {
        $html = Template::render('messages_list', ['category' => 100, 'messages' => [['id' => 7, 'text' => '']]]);
        // MessagesController only deletes in mode=delete: any other action silently ignores the form.
        self::assertMatchesRegularExpression('~<form action="index\.php\?page=messages&amp;mode=delete" method="post">~', $html);
        self::assertStringContainsString('name="delmes7" type="checkbox"', $html);
        self::assertStringContainsString('name="showmes7"', $html);
        self::assertStringContainsString('name="category" value="100"', $html);
        foreach (['deletemarked', 'deleteunmarked', 'deleteall'] as $choice) {
            self::assertStringContainsString('<option value="' . $choice . '">', $html);
        }
        self::assertStringContainsString('name="deletemessages"', $html);
    }

    public function testTemplateNamesCannotLeaveTheTheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Template::get('../config/config');
    }
}
