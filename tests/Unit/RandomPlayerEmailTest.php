<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Admin\RandomPlayerGenerator;

final class RandomPlayerEmailTest extends TestCase
{
    public function testAddressIsRandomAndNeverReceivesMail(): void
    {
        $first = RandomPlayerGenerator::randomEmail('Kraevu');
        $second = RandomPlayerGenerator::randomEmail('Kraevu');

        self::assertMatchesRegularExpression('~^kraevu\.[0-9a-f]{8}@generated\.invalid$~', $first);
        self::assertNotSame($first, $second);
    }

    public function testAddressFitsTheColumnWhateverTheName(): void
    {
        self::assertLessThanOrEqual(64, strlen(RandomPlayerGenerator::randomEmail(str_repeat('Zorglub', 20))));
        self::assertStringStartsWith('player.', RandomPlayerGenerator::randomEmail('Æ-ø ü'));
    }
}
