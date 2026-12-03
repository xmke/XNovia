<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Alliances: list with points and members; an alliance shows its members (kick, give the
 * leadership), can be renamed (name, tag) or dissolved.
 */
final class AlliancesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_OPERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->alliance($id);
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $where = 'a.universe_id = {{universe}}';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (a.ally_name LIKE ? OR a.ally_tag LIKE ?)';
            $pattern = Database::containsPattern($search);
            $params = [$pattern, $pattern];
        }
        $list = new AdminList('admin/alliances', [
            'points' => ['points', 'a.id'], 'name' => ['a.ally_name'], 'tag' => ['a.ally_tag'], 'members' => ['members', 'a.id'], 'created' => ['a.ally_register_time', 'a.id'],
        ], 'points', 'desc', $search !== '' ? ['q' => $search] : []);
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}}alliance AS a WHERE {$where}", '', $params));
        $rows = Database::fetchAll(
            "SELECT a.id, a.ally_name, a.ally_tag, a.ally_owner, a.ally_register_time, o.username AS owner_name,
                    (SELECT COUNT(*) FROM {{table}}users AS m WHERE m.universe_id = a.universe_id AND m.ally_id = a.id) AS members,
                    COALESCE(s.total_points, 0) AS points
             FROM {{table}}alliance AS a
             LEFT JOIN {{table}}users AS o ON o.id = a.ally_owner AND o.universe_id = a.universe_id
             LEFT JOIN {{table}}statpoints AS s ON s.universe_id = a.universe_id AND s.stat_type = 2 AND s.stat_code = 1 AND s.id_owner = a.id
             WHERE {$where}" . $list->orderBy() . $list->limit(), '', $params
        );
        Page::display(Template::render('admin/alliances', $list->view() + [
            'search' => $search,
            'alliances' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => $row['ally_name'],
                'tag' => $row['ally_tag'],
                'owner' => GmView::playerLink((int) $row['ally_owner'], (string) ($row['owner_name'] ?? '')),
                'members' => Format::number($row['members']),
                'points' => Format::number($row['points']),
                'created' => GmView::date((int) $row['ally_register_time']),
            ], $rows),
        ] + $lang), $lang['adm_alliances'], false, true);
    }

    private function alliance(int $id): never
    {
        global $user, $lang;

        $ally = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$id]);
        if ($ally === null) {
            Page::adminMessage($lang['gm_ally_unknown'], $lang['adm_alliances']);
        }
        if (Request::isPost()) {
            Csrf::requirePost();
            $this->post($ally, $lang);
        }

        $members = Database::fetchAll(
            'SELECT u.id, u.username, u.ally_register_time, u.onlinetime, COALESCE(s.total_points, 0) AS points FROM {{table}}users AS u
             LEFT JOIN {{table}}statpoints AS s ON s.universe_id = u.universe_id AND s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = u.id
             WHERE u.universe_id = {{universe}} AND u.ally_id = ? ORDER BY points DESC', '', [$id]
        );
        $applicants = Database::fetchAll('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND ally_request = ? ORDER BY username', 'users', [$id]);
        $log = '';
        foreach (\Xmke\Xnova\Admin\StaffLog::forTarget(StaffLog::TARGET_ALLIANCE, $id) as $row) {
            $log .= GmView::logRow($row, false);
        }
        Page::display(Template::render('admin/alliance', [
            'csrf_token' => Csrf::token(),
            'id' => $id,
            'name' => $ally['ally_name'],
            'tag' => $ally['ally_tag'],
            'created' => GmView::date((int) $ally['ally_register_time']),
            'web' => $ally['ally_web'],
            'owner' => GmView::playerLink((int) $ally['ally_owner'], StaffLog::playerName((int) $ally['ally_owner'])),
            'member_count' => count($members),
            'members' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'link' => GmView::playerLink((int) $row['id'], (string) $row['username']),
                'is_owner' => (int) $row['id'] === (int) $ally['ally_owner'],
                'points' => Format::number($row['points']),
                'joined' => GmView::date((int) $row['ally_register_time']),
                'online' => GmView::date((int) $row['onlinetime']),
            ], $members),
            'applicants' => implode(', ', array_map(static fn (array $row): string => GmView::playerLink((int) $row['id'], (string) $row['username']), $applicants)),
            'staff_log' => $log,
            'can_dissolve' => (int) $user['authlevel'] >= LEVEL_ADMIN,
        ] + $lang), $lang['adm_alliances'] . ' ' . Html::escape((string) $ally['ally_tag']), false, true);
    }

    /** @param array<string, mixed> $ally */
    private function post(array $ally, array $lang): never
    {
        global $user;

        $id = (int) $ally['id'];
        $label = '[' . $ally['ally_tag'] . '] ' . $ally['ally_name'];
        $back = 'index.php?page=admin/alliances&id=' . $id;

        if (isset($_POST['rename'])) {
            $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 32);
            $tag = mb_substr(trim((string) ($_POST['tag'] ?? '')), 0, 8);
            if ($name === '' || $tag === '') {
                Page::adminMessage($lang['gm_ally_rename_empty'], $lang['adm_alliances']);
            }
            $taken = Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND id <> ? AND (ally_name = ? OR ally_tag = ?) LIMIT 1', 'alliance', [$id, $name, $tag]);
            if ($taken !== null) {
                Page::adminMessage($lang['gm_ally_rename_taken'], $lang['adm_alliances']);
            }
            Database::transaction(static function () use ($id, $name, $tag): void {
                Database::query('UPDATE {{table}} SET ally_name = ?, ally_tag = ? WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$name, $tag, $id]);
                Database::query('UPDATE {{table}} SET ally_name = ? WHERE universe_id = {{universe}} AND ally_id = ?', 'users', [$name, $id]);
            });
            StaffLog::record('ally_rename', StaffLog::TARGET_ALLIANCE, $id, '[' . $tag . '] ' . $name, $label . ' → [' . $tag . '] ' . $name);
        } elseif (isset($_POST['kick'])) {
            $member = (int) $_POST['kick'];
            $changed = Database::query(
                "UPDATE {{table}} SET ally_id = 0, ally_name = '', ally_rank_id = 0 WHERE universe_id = {{universe}} AND id = ? AND ally_id = ? AND id <> ?",
                'users', [$member, $id, (int) $ally['ally_owner']]
            )->rowCount();
            if ($changed === 1) {
                Database::query('UPDATE {{table}} SET ally_members = GREATEST(ally_members - 1, 0) WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$id]);
                StaffLog::record('ally_kick', StaffLog::TARGET_ALLIANCE, $id, $label, StaffLog::playerName($member));
            }
        } elseif (isset($_POST['leader'])) {
            $member = (int) $_POST['leader'];
            $changed = Database::query(
                'UPDATE {{table}}alliance AS a JOIN {{table}}users AS u ON u.id = ? AND u.universe_id = a.universe_id AND u.ally_id = a.id
                 SET a.ally_owner = u.id WHERE a.universe_id = {{universe}} AND a.id = ?', '', [$member, $id]
            )->rowCount();
            if ($changed === 1) {
                StaffLog::record('ally_leader', StaffLog::TARGET_ALLIANCE, $id, $label, StaffLog::playerName((int) $ally['ally_owner']) . ' → ' . StaffLog::playerName($member));
            }
        } elseif (isset($_POST['dissolve']) && (int) $user['authlevel'] >= LEVEL_ADMIN) {
            Database::transaction(static function () use ($id): void {
                Database::query("UPDATE {{table}} SET ally_id = 0, ally_name = '', ally_rank_id = 0 WHERE universe_id = {{universe}} AND ally_id = ?", 'users', [$id]);
                Database::query("UPDATE {{table}} SET ally_request = 0, ally_request_text = '' WHERE universe_id = {{universe}} AND ally_request = ?", 'users', [$id]);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND stat_type = 2 AND id_owner = ?', 'statpoints', [$id]);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$id]);
            });
            StaffLog::record('ally_dissolve', StaffLog::TARGET_ALLIANCE, $id, $label);
            $back = 'index.php?page=admin/alliances';
        }
        header('Location: ' . $back, true, 303);
        exit;
    }
}
