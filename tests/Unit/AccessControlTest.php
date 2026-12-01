<?php

declare(strict_types=1);

namespace Xmke\Xnova\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Xmke\Xnova\Http\Identity;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Http\Routes;

final class AccessControlTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/constants.php';
    }

    public function testOnlyStaffIsStaff(): void
    {
        self::assertFalse(Kernel::isStaff([]));
        self::assertFalse(Kernel::isStaff(['authlevel' => '0']));
        self::assertFalse(Kernel::isStaff(['authlevel' => '9']));
        self::assertTrue(Kernel::isStaff(['authlevel' => '1']));
        self::assertTrue(Kernel::isStaff(['authlevel' => 3]));
    }

    public function testAdministrationPagesAreFlaggedAndNeedASignedInUser(): void
    {
        foreach (Routes::all() as $name => $route) {
            if (str_starts_with($name, 'admin/')) {
                self::assertTrue($route->admin, "{$name} must be an admin route");
                self::assertSame(Identity::Required, $route->identity, $name);
            }
        }
    }

    public function testEveryAdministrationControllerChecksTheStaffLevel(): void
    {
        foreach (glob(dirname(__DIR__, 2) . '/src/Controller/Admin/*Controller.php') as $file) {
            self::assertMatchesRegularExpression('/LEVEL_(ADMIN|OPERATOR|MODERATOR)/', (string) file_get_contents($file), basename($file));
        }
    }

    public function testStateChangingQueriesOfPlayerPagesAreScopedToThePlayer(): void
    {
        // Updates and deletions of rows that belong to a player must name the owner in the WHERE clause.
        $owned = ['notes' => 'owner', 'messages' => 'message_owner', 'fleets' => 'fleet_owner', 'announcements' => 'user'];
        foreach (glob(dirname(__DIR__, 2) . '/src/Controller/*Controller.php') as $file) {
            $source = (string) file_get_contents($file);
            preg_match_all("~'(UPDATE \{\{table\}\}|DELETE FROM \{\{table\}\})(.*?)',\s*['\"](\w+)['\"]~s", $source, $queries, PREG_SET_ORDER);
            foreach ($queries as [, , $sql, $table]) {
                if (isset($owned[$table])) {
                    self::assertStringContainsString($owned[$table], $sql, basename($file) . ": {$sql}");
                }
            }
        }
    }
}
