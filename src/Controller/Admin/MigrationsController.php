<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use PDOException;
use RuntimeException;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Controller;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Version;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Code and database versions, applied and pending migrations, and applying them.
 */
final class MigrationsController implements Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/interface');

        $installation = Config::installation()['global']['database'];
        $options = $installation['options'];
        $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
        $migrator = new Migrator($connection, (string) $installation['table_prefix']);

        if (Request::isPost()) { // the token is checked by the front controller
            try {
                $applied = $migrator->migrate();
            } catch (PDOException | RuntimeException $exception) {
                xnovia_log('XNovia migration failed: ' . $exception->getMessage());
                Page::adminMessage(sprintf($lang['adm_mig_failed'], Html::escape($exception->getMessage())), $lang['sys_error_title'] ?? 'Error');
            }
            StaffLog::record('migrations', StaffLog::TARGET_UNIVERSE, 0, '', implode(', ', array_map('strval', $applied)));
            Page::adminMessage(sprintf($lang['adm_mig_done'], count($applied), Html::escape(Version::current())), $lang['adm_done'], 'lime');
        }

        $done = $migrator->applied();
        $rows = [];
        foreach (Migrator::all() as $migration) {
            $rows[] = [
                'id' => $migration->id(),
                'description' => $migration->description(),
                'status' => isset($done[$migration->id()]) ? date('d/m/Y H:i', $done[$migration->id()]) : $lang['adm_mig_pending'],
                'pending' => !isset($done[$migration->id()]),
            ];
        }
        $page = Template::render('admin/migrations', $lang + [
            'code_version' => Version::current(),
            'database_version' => Config::all()['game_version'] ?? '-',
            'migrations' => $rows,
            'has_pending' => $migrator->pending() !== [],
        ]);
        Page::display($page, $lang['adm_mig_title'], false, true);
    }
}
