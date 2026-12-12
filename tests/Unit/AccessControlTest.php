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

    public function testStaffMassMessagesCannotCarryMarkup(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Controller/Admin/PlayerToolsController.php');
        self::assertStringContainsString("Html::lines((string) \$game_config['message_text'])", $source);
        self::assertStringNotContainsString('{{{', (string) file_get_contents(dirname(__DIR__, 2) . '/templates/OpenGame/admin/mass_message.tpl'));
        self::assertStringContainsString("mb_substr((string) \$game_config['message_subject'], 0, 48)", $source);
    }

    public function testActionInputsAreValidatedBeforeTheDatabase(): void
    {
        $root = dirname(__DIR__, 2);
        self::assertStringContainsString("min(2, max(0, \Xmke\Xnova\Http\Request::int('u', 1, 'post')))", (string) file_get_contents("{$root}/src/Controller/NotesController.php"));
        self::assertStringContainsString("Request::int('id', 0, 'post')", (string) file_get_contents("{$root}/src/Controller/Admin/PlayerToolsController.php"));
    }

    public function testNoGameLogicRunsWhileMigrationsArePending(): void
    {
        // Administrators reach admin/migrations on an old database: fleets and missiles must not
        // be processed with queries written for the new schema (HTTP 500 before the migration).
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Http/Kernel.php');
        self::assertStringContainsString('if (empty($user) || $route->light || $migrationsPending) {', $source);
    }
}
