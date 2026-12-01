<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\View\HtmlMinifier;
use Xmke\Xnova\View\Template;

final class HtmlMinifierTest extends TestCase
{
    public function testCollapsesWhitespaceAndDropsComments(): void
    {
        self::assertSame(
            '<table> <tr> <td>a b</td> </tr> </table>',
            HtmlMinifier::minify("\n<table>\n  <tr>\n\t<td>a   \n b</td>\n  </tr><!-- note -->\n</table>\n")
        );
    }

    public function testKeepsCodeAndPreformattedBlocksAndTheNonce(): void
    {
        $script = "<script nonce=\"{{csp_nonce}}\">\n// comment\nvar a = 1\nvar b = 2;\n</script>";
        $style = "<style nonce=\"{{csp_nonce}}\">\n  td  { color: red }\n</style>";
        $kept = "<pre>  x\n  y</pre><textarea name=\"t\">\n  {{text}}\n</textarea>";
        $html = HtmlMinifier::minify("<div>\n  {$script}\n  {$style}\n  {$kept}\n</div>");
        self::assertStringContainsString($script, $html);
        self::assertStringContainsString($style, $html);
        self::assertStringContainsString($kept, $html);
    }

    public function testKeepsAttributesAndConditionalComments(): void
    {
        $html = HtmlMinifier::minify("<a href=\"#\" data-click=\"doit\" data-args=\"[6, 1]\"  data-tooltip-content>\n<template><b>x</b></template></a><!--[if IE]>x<![endif]-->");
        self::assertSame('<a href="#" data-click="doit" data-args="[6, 1]" data-tooltip-content> <template><b>x</b></template></a><!--[if IE]>x<![endif]-->', $html);
    }

    public function testEveryMinifiedTemplateStillCompilesWithItsScripts(): void
    {
        $directory = TEMPLATE_DIR . '/' . TEMPLATE_NAME . '/';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'tpl') {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            $minified = HtmlMinifier::minify($source);
            Template::engine()->loadTemplate($minified);
            preg_match_all('~<script\b[^>]*>.*?</script>~is', $source, $scripts);
            foreach ($scripts[0] as $script) {
                self::assertStringContainsString($script, $minified, $file->getFilename());
            }
            self::assertSame(substr_count($source, 'nonce="{{csp_nonce}}"'), substr_count($minified, 'nonce="{{csp_nonce}}"'));
        }
    }

    public function testTheCacheIsMinified(): void
    {
        self::assertStringContainsString('HtmlMinifier::minify($source)', (string) file_get_contents(dirname(__DIR__, 2) . '/src/View/Template.php'));
    }
}
