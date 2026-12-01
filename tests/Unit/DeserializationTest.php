<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\JsonArray;
use Xmke\Xnova\Common\SerializedArray;

final class DeserializationTest extends TestCase
{
    public function testJsonArraysRoundTrip(): void
    {
        $fleet = [202 => 5, 210 => '3'];
        self::assertSame($fleet, JsonArray::decode(JsonArray::encode($fleet)));
    }

    public function testJsonArrayRefusesAnythingElse(): void
    {
        self::assertSame([], JsonArray::decode(null));
        self::assertSame([], JsonArray::decode(['a']));
        self::assertSame([], JsonArray::decode('"text"'));
        self::assertSame([], JsonArray::decode('{broken'));
        self::assertSame([], JsonArray::decode(str_repeat('[', 50) . str_repeat(']', 50)));
        self::assertSame([], JsonArray::decode('[' . str_repeat('1,', 40000) . '1]'));
        // A PHP serialized payload is not JSON: no object can be created from browser data.
        self::assertSame([], JsonArray::decode('O:8:"stdClass":0:{}'));
    }

    public function testStoredSerializedArraysNeverCreateObjects(): void
    {
        self::assertSame([], SerializedArray::decode('O:8:"stdClass":0:{}'));
        $decoded = SerializedArray::decode('a:1:{i:0;O:8:"stdClass":0:{}}');
        self::assertInstanceOf(\__PHP_Incomplete_Class::class, $decoded[0]);
    }

    public function testRequestDataIsNeverUnserialized(): void
    {
        foreach (SourceScanTest::sources() as $path => $source) {
            self::assertDoesNotMatchRegularExpression('/SerializedArray::decode\([^;]*\$_(GET|POST|REQUEST|COOKIE)/', $source, $path);
            self::assertDoesNotMatchRegularExpression('/\bunserialize\((?![^;]*allowed_classes\'\s*=>\s*false)/', $source, $path);
        }
    }
}
