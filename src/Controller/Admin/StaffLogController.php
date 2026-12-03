<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Journal of the staff actions, filtered by member of the staff, action or target.
 */
final class StaffLogController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_OPERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');

        $staff = trim((string) ($_GET['staff'] ?? ''));
        $action = trim((string) ($_GET['action'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $where = 'universe_id = {{universe}}';
        $params = [];
        if ($staff !== '') {
            $where .= ' AND staff_name = ?';
            $params[] = $staff;
        }
        if ($action !== '') {
            $where .= ' AND action = ?';
            $params[] = $action;
        }
        if ($search !== '') {
            $where .= ' AND (target_label LIKE ? OR details LIKE ?)';
            $pattern = Database::containsPattern($search);
            array_push($params, $pattern, $pattern);
        }
        $list = new AdminList('admin/staff_log', [
            'created_at' => ['created_at', 'id'],
            'staff' => ['staff_name', 'created_at'],
            'action' => ['action', 'created_at'],
        ], 'created_at', 'desc', array_filter(['staff' => $staff, 'action' => $action, 'q' => $search]));
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}} WHERE {$where}", 'staff_log', $params));

        $rows = '';
        foreach (Database::fetchAll("SELECT * FROM {{table}} WHERE {$where}" . $list->orderBy() . $list->limit(), 'staff_log', $params) as $row) {
            $rows .= GmView::logRow($row);
        }

        $actions = [];
        foreach (Database::fetchAll('SELECT DISTINCT action FROM {{table}} WHERE universe_id = {{universe}} ORDER BY action', 'staff_log') as $row) {
            $actions[] = ['code' => $row['action'], 'label' => GmView::actionLabel($row['action']), 'selected' => $row['action'] === $action];
        }
        $staffNames = array_map(
            static fn (array $row): array => ['name' => $row['staff_name'], 'selected' => $row['staff_name'] === $staff],
            Database::fetchAll('SELECT DISTINCT staff_name FROM {{table}} WHERE universe_id = {{universe}} ORDER BY staff_name', 'staff_log')
        );

        Page::display(Template::render('admin/staff_log', $list->view() + [
            'rows' => $rows,
            'actions' => $actions,
            'staff_names' => $staffNames,
            'search' => $search,
        ] + $lang), $lang['gm_log_title'], false, true);
    }
}
