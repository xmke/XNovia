<?php

// Read-only lists of the administration. Values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use PDO;
use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\CelestialList;
use Xmke\Xnova\Admin\FlyingFleetTable;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Admin\UserDeletion;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Score\ScoreChange;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class ListsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        $this->overview();
    }

    /** Home of the administration: figures of the universe and players online for 15 minutes. */
    public function overview(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::load('admin/interface');
        $sorts = ['id', 'user_lastip', 'username', 'galaxy', 'system', 'planet', 'user_agent', 'current_page', 'ally_name', 'email', 'xp_raid', 'xp_miner', 'vacation_mode', 'banned', 'onlinetime'];
        $sort = ($_GET['cmd'] ?? null) == 'sort' && in_array($_GET['type'] ?? '', $sorts, true) ? $_GET['type'] : 'id';
        //@Todo Investigate the source of this value.
        $parse = ['mf' => 'Mainframe', 'adm_ov_data_yourv' => VERSION] + $lang;
        // Figures of the universe shown at the top of the page.
        $count = static fn (string $sql, string $table, array $params = []): string => Format::number((int) (Database::fetch($sql, $table, $params)['n'] ?? 0));
        $all = 'SELECT COUNT(*) AS n FROM {{table}} WHERE universe_id = {{universe}}';
        $parse = [
            'stat_players' => $count($all, 'users'), 'stat_new' => $count("{$all} AND register_time >= ?", 'users', [time() - 7 * 86400]),
            'stat_active_day' => $count("{$all} AND onlinetime >= ?", 'users', [time() - 86400]),
            'stat_banned' => $count("{$all} AND banned = 1", 'users'), 'stat_planets' => $count("{$all} AND planet_type = 1", 'planets'),
            'stat_moons' => $count("{$all} AND planet_type = 3", 'planets'), 'stat_fleets' => $count($all, 'fleets'),
            'stat_tickets' => \Xmke\Xnova\Admin\Tickets::openCount(),
        ] + $parse;
        Language::load('admin/gm');
        $parse += $lang;

        $rows = Database::fetchAll(
            'SELECT u.id, u.user_lastip, u.username, u.galaxy, u.system, u.planet, u.user_agent, u.current_page,
                    u.ally_name, a.email, u.xp_raid, u.xp_miner, u.vacation_mode, u.banned, u.onlinetime, s.total_points
             FROM {{table}}users AS u
             LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
             LEFT JOIN {{table}}statpoints AS s ON s.id_owner = u.id AND s.universe_id = u.universe_id AND s.stat_type = 1 AND s.stat_code = 1
             WHERE u.universe_id = {{universe}} AND u.onlinetime >= ? ORDER BY '
            . ($sort === 'email' ? 'a' : 'u') . '.' . Database::identifier($sort) . ' ASC', '', [time() - 15 * 60]
        );
        $yesNo = static fn (bool $yes, string $class): string => $yes ? GmView::span($class, $lang['adm_ul_yes']) : GmView::span('adm-no', $lang['adm_ul_no']);
        $parse['adm_ov_data_table'] = '';
        $prevIp = '';
        foreach ($rows as $u) {
            $parse['adm_ov_data_table'] .= Template::render('admin/overview_rows', [
                'adm_ov_altpm' => $lang['adm_ov_altpm'], 'adm_ov_wrtpm' => $lang['adm_ov_wrtpm'],
                'adm_ov_data_id' => $u['id'], 'adm_ov_data_name' => $u['username'], 'adm_ov_data_agen' => $u['user_agent'],
                'current_page' => $u['current_page'], 'usr_s_id' => $u['id'],
                // Same address as the previous row (sorted by IP, the shared addresses follow each other).
                'adm_ov_data_shared' => $prevIp !== '' && $prevIp === $u['user_lastip'],
                'adm_ov_data_adip' => $u['user_lastip'], 'adm_ov_data_ally' => $u['ally_name'],
                'adm_ov_data_point' => Format::number($u['total_points'] ?? 0),
                'adm_ov_data_activ' => Format::duration(time() - $u['onlinetime']),
                'adm_ov_data_pict' => 'm.gif',
                'usr_email' => $u['email'], 'usr_xp_raid' => $u['xp_raid'], 'usr_xp_min' => $u['xp_miner'],
                'state_vacancy' => $yesNo($u['vacation_mode'] == 1, 'adm-warn'),
                'is_banned' => $yesNo($u['banned'] == 1, 'adm-bad'),
                'usr_planet_gal' => $u['galaxy'], 'usr_planet_sys' => $u['system'], 'usr_planet_pos' => $u['planet'],
            ]);
            $prevIp = $u['user_lastip'];
        }
        $parse['adm_ov_data_count'] = count($rows);
        Page::display(Template::render('admin/overview_body', $parse), $lang['sys_overview'], false, true);
    }

    /** Search of a player by name or IP address, player details and staff level. */
    public function panel(): void
    {
        global $user, $lang, $resource;
        Page::requireLevel(LEVEL_MODERATOR);
        Language::load('admin/adminpanel');
        $parse = ['adm_sub_form1' => '', 'adm_sub_form2' => '', 'adm_sub_form3' => ''] + $lang;
        // Highlighted tab: the form shown (action) or the search that gave the result.
        $tab = (string) ($_GET['action'] ?? $_GET['result'] ?? '');
        $parse['tab_' . (in_array($tab, ['usr_search', 'ip_search', 'usr_data', 'usr_level'], true) ? $tab : 'usr_search')] = true;

        if (($_POST['result'] ?? '') === 'usr_level') {
            Csrf::requirePost();
            $player = $_POST['player'] ?? null;
            $level = filter_var($_POST['authlvl'] ?? null, FILTER_VALIDATE_INT);
            if (!is_string($player) || $player === '' || !in_array($level, [LEVEL_PLAYER, LEVEL_MODERATOR, LEVEL_OPERATOR, LEVEL_ADMIN], true)) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            $changed = Database::query(
                'UPDATE {{table}} AS target JOIN {{table}} AS actor ON actor.id = ?
             SET target.authlevel = ?
             WHERE target.universe_id = {{universe}} AND actor.universe_id = {{universe}} AND target.username = ? AND target.id <> actor.id
             AND actor.authlevel >= ? AND target.authlevel < actor.authlevel AND ? < actor.authlevel',
                'users', [$user['id'], $level, $player, LEVEL_MODERATOR, $level]
            );
            if ($changed->rowCount() !== 1) {
                \Xmke\Xnova\Http\Request::abort(403);
            }
            $targetId = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [$player]);
            StaffLog::record('level', StaffLog::TARGET_PLAYER, $targetId, $player, 'level ' . $level);
            \Xmke\Xnova\Http\Request::redirect('index.php?page=admin/panel&action=usr_level');
        }

        $result = $_GET['result'] ?? null;
        if ($result === 'usr_level') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        } elseif ($result === 'usr_search' || $result === 'usr_data') {
            $details = $result === 'usr_data';
            $selUser = Database::fetch(
                'SELECT u.id, u.username, u.authlevel, u.galaxy, u.system, u.planet, u.id_planet, u.user_lastip, a.email, p.name AS home'
                . ($details ? ', ' . \Xmke\Xnova\Game\Player::researchColumns() : '') . '
                 FROM {{table}}users AS u
                 LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
                 LEFT JOIN {{table}}planets AS p ON p.id = u.id_planet AND p.universe_id = u.universe_id'
                . ($details ? ' LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id' : '') . '
                 WHERE u.universe_id = {{universe}} AND u.username LIKE ? LIMIT 1',
                '', [Database::containsPattern((string) ($_GET['player'] ?? ''))]
            );
            if ($selUser === null) {
                Page::adminMessage($lang['adm_no_user'] ?? 'No matching player.', $lang['adm_panel_title'] ?? 'Error');
            }
            $subPanel = 'admin/admin_panel_asw1';
            $parse[$result === 'usr_search' ? 'adm_sub_form2' : 'adm_sub_form1'] = Template::render($subPanel, [
                'answer1' => $selUser['id'], 'answer2' => $selUser['username'], 'answer3' => $selUser['user_lastip'], 'answer4' => $selUser['email'],
                'answer5' => $lang['adm_usr_level'][$selUser['authlevel']],
                'answer6' => '[' . $selUser['id_planet'] . '] ' . Html::escape($selUser['home'] ?? ''),
                'answer7' => '[' . $selUser['galaxy'] . ':' . $selUser['system'] . ':' . $selUser['planet'] . '] ',
            ] + $lang);
            if ($details) {
                $colonies = [];
                foreach (Database::fetchAll('SELECT id, name, galaxy, `system`, planet, planet_type
                     FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? ORDER BY `galaxy` ASC, `planet` ASC, `system` ASC, `planet_type` ASC;', 'planets', [$selUser['id']]) as $colony) {
                    if ($colony['id'] != $selUser['id_planet']) {
                        $colonies[] = ['id' => $colony['id'], 'kind' => $colony['planet_type'] == 1 ? $lang['adm_planet'] : $lang['adm_moon'], 'galaxy' => $colony['galaxy'], 'system' => $colony['system'], 'planet' => $colony['planet'], 'name' => $colony['name']];
                    }
                }
                $technologies = [];
                for ($item = 100; $item <= 199; $item++) {
                    if (isset($resource[$item]) && $resource[$item] != '') {
                        $technologies[] = ['name' => $lang['tech'][$item], 'level' => $selUser[$resource[$item]]];
                    }
                }
                $parse['colonies'] = ['list' => $colonies];
                $parse['technologies'] = ['list' => $technologies];
            }
        } elseif ($result === 'ip_search') {
            $ip = $_GET['ip'] ?? '';
            $players = [];
            foreach (Database::fetchAll(
                'SELECT u.id, u.username, u.galaxy, u.system, u.planet, p.name AS home
                 FROM {{table}}users AS u LEFT JOIN {{table}}planets AS p ON p.id = u.id_planet AND p.universe_id = u.universe_id
                 WHERE u.universe_id = {{universe}} AND u.user_lastip = ? LIMIT 10', '', [$ip]
            ) as $matched) {
                $players[] = [
                    'link' => GmView::playerLink((int) $matched['id'], (string) $matched['username']),
                    'galaxy' => $matched['galaxy'], 'system' => $matched['system'], 'planet' => $matched['planet'],
                    'home' => $matched['home'] ?? '',
                ];
            }
            $subPanel = 'admin/admin_panel_asw2';
            $parse['adm_sub_form2'] = Template::render($subPanel, ['adm_this_ip' => $ip, 'players' => $players] + $lang);
        }
        // Forms.
        if (isset($_GET['action'])) {
            $bloc = ['csrf_token' => Csrf::token()] + $lang;
            if ($_GET['action'] == 'usr_level') {
                $bloc['levels'] = [];
                for ($level = LEVEL_PLAYER; $level < (int) $user['authlevel']; $level++) {
                    $bloc['levels'][] = ['value' => $level, 'label' => $lang['adm_usr_level'][$level]];
                }
            }
            $subPanel = ['usr_search' => 'admin/admin_panel_frm1', 'usr_data' => 'admin/admin_panel_frm4', 'usr_level' => 'admin/admin_panel_frm3', 'ip_search' => 'admin/admin_panel_frm2'][$_GET['action']] ?? $subPanel;
            $parse['adm_sub_form2'] = Template::render($subPanel, $bloc);
        }
        Page::display(Template::render('admin/admin_panel_main', $parse), $lang['panel_mainttl'], false, true);
    }

    /** Planets updated during the last 15 minutes. */
    public function activePlanets(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        Language::load('admin/interface');
        $planets = [];
        $query = Database::query('SELECT p.name, p.galaxy, p.system, p.planet, p.last_update, ' . PlanetUnits::assets() . ' FROM ' . PlanetUnits::JOIN . ' WHERE universe_id = {{universe}} AND `last_update` >= ? AND `id_owner` > 0 ORDER BY `last_update` ASC', '', [time() - 15 * 60]);
        while ($planet = $query->fetch(PDO::FETCH_BOTH)) {
            $planets[] = [
                'name' => $planet['name'], 'galaxy' => $planet['galaxy'], 'system' => $planet['system'], 'planet' => $planet['planet'],
                'points' => Format::number((new ScoreChange())->planet($planet)->totalPoints()),
                'idle' => Format::duration(time() - $planet['last_update']),
            ];
        }
        Page::display(Template::render('admin/active_planets_body', ['planets' => $planets, 'active_count' => count($planets)] + $lang), $lang['adm_pl_title'], false, true);
    }

    public function moons(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        Page::display(CelestialList::render(CelestialList::MOONS, 'admin/moonlist', 'admin/moonlist_body'), $lang['adm_moon_list'] ?? 'Lunalist', false, true);
    }

    public function planets(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        Page::display(CelestialList::render(CelestialList::PLANETS, 'admin/planetlist', 'admin/planetlist_body'), $lang['adm_planet_list'] ?? 'Planetlist', false, true);
    }

    public function users(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        Language::load('admin/interface');
        UserDeletion::handleRequest($user);
        // Filter (name, email or IP address), sorting and pages.
        $search = trim((string) ($_GET['q'] ?? ''));
        $where = 'u.universe_id = {{universe}}';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (u.username LIKE ? OR a.email LIKE ? OR u.user_lastip LIKE ?)';
            $params = array_fill(0, 3, Database::containsPattern($search));
        }
        $list = new AdminList('admin/userlist', [
            'id' => ['u.id'], 'username' => ['u.username'], 'email' => ['a.email', 'u.id'], 'user_lastip' => ['u.user_lastip', 'u.id'],
            'register_time' => ['u.register_time', 'u.id'], 'onlinetime' => ['u.onlinetime', 'u.id'], 'banned' => ['u.banned', 'u.id'],
        ], 'id', 'asc', $search !== '' ? ['q' => $search] : []);
        $from = "FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE {$where}";
        $list->setTotal((int) Database::fetchColumn($search === '' ? "SELECT COUNT(*) FROM {{table}}users AS u WHERE {$where}" : "SELECT COUNT(*) {$from}", '', $params));
        $rows = Database::fetchAll("SELECT u.`id`, u.`username`, a.`email`, u.`user_lastip`, u.`register_time`, u.`onlinetime`, u.`banned_until`, u.`banned`, u.authlevel {$from}" . $list->orderBy() . $list->limit(), '', $params);

        $table = '';
        $prevIp = '';
        foreach ($rows as $u) {
            $table .= Template::render('admin/userlist_rows', [
                'adm_ul_data_id' => $u['id'],
                'adm_ul_data_name' => $u['username'],
                // Players made by the random player generator have no account, hence no e-mail address.
                'adm_ul_data_mail' => $u['email'] === null ? GmView::span('adm-no', $lang['adm_ul_no_account'] ?? '-') : Html::escape($u['email']),
                // Same address as the previous row: flagged in red (sort by IP to group them).
                'adm_ul_data_adip' => GmView::link('index.php?page=admin/panel&result=ip_search&ip=' . urlencode((string) $u['user_lastip']), (string) $u['user_lastip'], $prevIp !== '' && $prevIp === $u['user_lastip'] ? 'adm-bad' : ''),
                'adm_ul_data_regd' => gmdate('d/m/Y G:i:s', $u['register_time']),
                'adm_ul_data_lconn' => gmdate('d/m/Y G:i:s', $u['onlinetime']),
                'adm_ul_data_banna' => $u['banned'] == 1 ? GmView::span('adm-bad', $lang['adm_ul_yes'], gmdate('d/m/Y G:i:s', $u['banned_until'])) : GmView::span('adm-no', $lang['adm_ul_no']),
                'adm_ul_data_detai' => '', // @todo Link to a detail page similar to the empire view
                'adm_ul_data_actio' => (int) $u['authlevel'] < (int) $user['authlevel']
                    ? GmView::postButton('index.php?page=admin/userlist', 'delete_user', (int) $u['id'], $lang['sys_delete'], 'adm-btn-danger', $lang['sys_delete'] . ' ' . $u['username'] . ' ?')
                    : '',
            ]);
            $prevIp = $u['user_lastip'];
        }
        $parse = ['adm_ul_table' => $table, 'adm_ul_count' => count($rows)] + $lang + $list->view() + ['search' => $search];
        Page::display(Template::render('admin/userlist_body', $parse), $lang['adm_ul_title'], false, true);
    }

    public function flyingFleets(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::load('admin/fleets');
        Page::display(Template::render('admin/fleet_body', ['flt_table' => FlyingFleetTable::render()] + $lang), $lang['flt_title'], false, true);
    }

    public function multi(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_MODERATOR);
        Language::load('admin/multi');
        $rows = Database::fetchAll('SELECT u.username AS player, m.reason AS text FROM {{table}}multi AS m LEFT JOIN {{table}}users AS u ON u.id = m.player WHERE m.universe_id = {{universe}} ORDER BY m.id DESC', '');
        $table = implode('', array_map(static fn (array $row): string => Template::render('admin/multi_rows', $row), $rows));
        Page::display(Template::render('admin/multi_body', ['adm_mt_table' => $table, 'adm_mt_count' => count($rows)] + $lang), $lang['adm_mt_title'], false, true);
    }

    public function declarations(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        Language::load('admin/interface');
        UserDeletion::handleRequest($user);
        $rows = Database::fetchAll('SELECT declarator_name, declarator, declared_1, declared_2, declared_3, reason FROM {{table}} WHERE universe_id = {{universe}} ORDER BY `declarator` DESC', 'declared');
        $table = '';
        foreach ($rows as $u) {
            $table .= Template::render('admin/declarelist_rows', [
                'adm_ul_data_id' => stripslashes($u['declarator_name']), 'adm_ul_data_name' => stripslashes($u['declarator']),
                'adm_ul_data_mail' => stripslashes($u['declared_1']), 'adm_ul_data_adip' => stripslashes($u['declared_2']),
                'adm_ul_data_detai' => stripslashes($u['declared_3']), 'adm_ul_data_regd' => stripslashes($u['reason']),
            ]);
        }
        Page::display(Template::render('admin/declarelist_body', ['adm_ul_table' => $table, 'adm_ul_count' => count($rows)] + $lang), $lang['adm_declare_list_title'], false, true);
    }
}
