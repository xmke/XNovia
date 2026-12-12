<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Controller\CommunityController;

final class RecordsCacheTest extends TestCase
{
    public function testEachUniverseAndLanguageHasItsOwnCache(): void
    {
        $file = CommunityController::cacheFile(1, 'fr');
        self::assertStringStartsWith(ROOT_PATH . 'cache/', $file);
        self::assertNotSame($file, CommunityController::cacheFile(2, 'fr'));
        self::assertNotSame($file, CommunityController::cacheFile(1, 'en'));
    }

    public function testCurrentLanguageIsThePlayersWhitelistedLanguage(): void
    {
        global $user;
        $saved = $user;
        try {
            $user = ['lang' => 'it'];
            self::assertSame('it', Language::current());
            $user = ['lang' => '../config'];
            self::assertSame(Language::server(), Language::current());
        } finally {
            $user = $saved;
        }
    }
}
