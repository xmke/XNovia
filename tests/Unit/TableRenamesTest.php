<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Install\Migration\M0002EnglishTableNames;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Install\Schema;
use Xmke\Xnova\Install\TableRenames;

final class TableRenamesTest extends TestCase
{
    public function testMigrationIsRegisteredAfterTheBaseline(): void
    {
        $ids = array_map(static fn ($migration): string => $migration->id(), Migrator::all());
        self::assertSame(['0001_baseline', '0002_english_table_names', '0003_resource_floor'], array_slice($ids, 0, 3));
        $sorted = $ids;
        sort($sorted);
        self::assertSame($sorted, $ids);
        self::assertInstanceOf(M0002EnglishTableNames::class, Migrator::all()[1]);
    }

    public function testNewInstallationsCreateTheNewNames(): void
    {
        $tables = array_keys(Schema::definitions()['tables']);
        foreach (TableRenames::RENAMES as $old => $new) {
            self::assertContains($new, $tables);
            self::assertNotContains($old, $tables);
        }
    }

    public function testInstallationRenamesBeforeCreatingTables(): void
    {
        $source = str_replace("\r\n", "\n", (string) file_get_contents(dirname(__DIR__, 2) . '/src/Install/Schema.php'));
        self::assertStringContainsString("EnglishSchema::migrate(\$connection, \$prefix);\n        TableRenames::apply(\$connection, \$prefix);", $source);
    }

    public function testTheGameUsesOnlyTheNewNames(): void
    {
        foreach (SourceScanTest::sources() as $path => $source) {
            // The legacy upgrade steps run before the rename and still name the old tables.
            if (preg_match('~(EnglishSchema|TableRenames)\.php$~', $path)) {
                continue;
            }
            self::assertDoesNotMatchRegularExpression("~(['\"]|\{\{table\}\})(acs|iraks)\b~", $source, $path);
        }
    }
}
