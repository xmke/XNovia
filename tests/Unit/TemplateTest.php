<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\View\Template;

final class TemplateTest extends TestCase
{
    public function testEveryTemplateCompiles(): void
    {
        $directory = TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        $count = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'tpl') {
                continue;
            }
            $name = strtr(substr($file->getPathname(), strlen($directory), -4), DIRECTORY_SEPARATOR, '/');
            self::assertNotSame('', Template::get($name), $name);
            Template::engine()->loadTemplate(Template::get($name));
            $count++;
        }
        self::assertGreaterThan(50, $count);
    }

    public function testValuesAreEscaped(): void
    {
        self::assertSame('&lt;script&gt;&quot;&#039;', Template::engine()->render('{{v}}', ['v' => '<script>"\'']));
    }

    public function testTemplateNamesCannotLeaveTheTheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Template::get('../config/config');
    }
}
