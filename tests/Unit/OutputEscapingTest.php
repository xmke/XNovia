<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\UserText;

final class OutputEscapingTest extends TestCase
{
    private const PROBE = 'q"\'><script>alert(1)</script>';

    public function testHtmlEscapeCoversAttributesAndText(): void
    {
        self::assertSame('q&quot;&#039;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', Html::escape(self::PROBE));
    }

    public function testPlayerAndAllianceMessagesAreEscaped(): void
    {
        foreach ([1, 2] as $type) {
            $html = UserText::message(['message_type' => $type, 'message_text' => "line<br>" . self::PROBE]);
            self::assertStringNotContainsString('<script', $html);
            self::assertStringContainsString("line<br />", $html);
        }
    }

    public function testAllianceTextsAreEscapedBeforeFormatting(): void
    {
        $html = UserText::alliance('[b]bold[/b] ' . self::PROBE . ' [img]javascript:alert(1)[/img]');
        self::assertStringNotContainsString('<script', $html);
        // The image tag stays plain text: only http(s) addresses become images.
        self::assertStringNotContainsString('<img', $html);
    }

    public function testStoredUrlsOnlyAllowHttp(): void
    {
        self::assertSame('', UserText::url('javascript:alert(1)'));
        self::assertStringStartsWith('https://example.com/', UserText::url('https://example.com/"><x'));
        self::assertStringNotContainsString('"', UserText::url('https://example.com/"><x'));
    }

    public function testMessageCategoryIsNeverWrittenBackRaw(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Controller/MessagesController.php');
        self::assertStringContainsString("\$MessCategory = \$category(\$MessCategory);", $source);
        self::assertStringContainsString("\$MessCategory = \$category(\$_POST['category'] ?? 100);", $source);
    }
}
