<?php

// Simple pages of the game. Values come from requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use PDO;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Queue\BuildingQueue;
use Xmke\Xnova\Game\Queue\ResearchQueue;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\ConstructionPages;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Rules, changelog, bans, contact, technologies, announcements, search, empire, constructions and sign-out. */
final class PagesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        $this->rules();
    }

    public function rules(): void
    {
        global $lang, $game_config;
        Language::load('rules');
        Page::display(Template::render('rules_body', ['servername' => $game_config['game_name']] + $lang), $lang['rules'], false);
    }

    public function changelog(): void
    {
        global $lang;
        Language::load('changelog');
        $lang['changelist'] = [];
        foreach ($lang['changelog'] as $version => $description) {
            $lang['changelist'][] = ['version_number' => $version, 'description' => $description];
        }
        Page::display(Template::render('changelog_body', $lang), 'Change Log');
    }

    /** Combat report, opened from a message (any player may open a report from its link). */
    public function combatReport(): void
    {
        global $user, $lang;
        $reportRow = Database::fetch('SELECT id_owner1, id_owner2, attacker_destroyed, report FROM {{table}} WHERE universe_id = {{universe}} AND `rid` = ?;', 'combat_reports', [$_GET['report'] ?? '']);
        if ($reportRow === null) {
            Request::abort(404);
        }
        // The attacker destroyed at once only learns that he lost.
        $lost = $reportRow['id_owner1'] == $user['id'] && $reportRow['attacker_destroyed'] == 1;
        echo Template::render('combat_report_page', ['report' => $lost ? $lang['cr_attacker_lost'] : stripslashes($reportRow['report'] ?? '')]);
    }

    public function banned(): void
    {
        global $lang;
        Language::load('banned');
        $bans = array_map(static fn (array $u): array => [
            'who' => $u['who'], 'theme' => $u['theme'], 'time' => date('d/m/Y G:i:s', $u['time']), 'longer' => date('d/m/Y G:i:s', $u['longer']), 'author' => $u['author'],
        ], Database::fetchAll('SELECT who, theme, `time`, longer, author FROM {{table}} WHERE universe_id = {{universe}} ORDER BY `id`;', 'banned'));
        Page::display(Template::render('banned_body', ['bans' => $bans, 'count' => count($bans)] + $lang), 'Banned', true);
    }

    public function contact(): void
    {
        global $lang;
        Language::load('contact');
        // Staff of the universe of the session, or the lobby administrators.
        $staff = \Xmke\Xnova\Core\Universe::isSet()
            ? Database::fetchAll(
                'SELECT u.username, a.email, u.authlevel FROM {{table}}users AS u
                 LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
                 WHERE u.universe_id = {{universe}} AND u.authlevel != 0 ORDER BY u.authlevel DESC', '')
            : Database::fetchAll('SELECT username, email, 3 AS authlevel FROM {{table}} WHERE lobby_admin = 1 ORDER BY id', 'accounts');
        $list = '';
        foreach ($staff as $ops) {
            $list .= Template::render('contact_body_rows', ['ctc_data_name' => $ops['username'], 'ctc_data_auth' => $lang['user_level'][$ops['authlevel']], 'ctc_data_mail' => $ops['email']]);
        }
        Page::display(Template::render('contact_body', ['ctc_admin_list' => $list] + $lang), $lang['ctc_title'], false);
    }

    public function declareSharedIp(): void
    {
        global $user, $lang;
        Language::load('admin/interface');
        if (($_POST['mode'] ?? '') == 'addit') {
            $declared = [$_POST['dec1'] ?? '', $_POST['dec2'] ?? '', $_POST['dec3'] ?? ''];
            if ($declared[0] == '') {
                Page::message($lang['declare_ip_invalid'], $lang['sys_error_title']);
            }
            Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, declarator=?, declarator_name=?, declared_1=?, declared_2=?, declared_3=?, reason=?', 'declared', [$user['id'], $user['username'], ...$declared, $_POST['reason'] ?? '']);
            Database::query('UPDATE {{table}} SET multi_validated =\'1\' WHERE universe_id = {{universe}} AND username=?', 'users', [$user['username']]);
            Page::message($lang['declare_ip_done'], $lang['declare_ip_title']);
        }
        Page::display(Template::render('declare_shared_ip', $lang), $lang['Declaration'] ?? 'Shared IP declaration', false, false);
    }

    /** Multiple-account declaration. */
    public function multi(): void
    {
        global $user, $lang;
        Language::loadAll('messages', 'system');
        if (($_GET['mode'] ?? '') != 'add') {
            $parse = $lang;
            $parse['Declaration'] = $lang['Declaration'] ?? 'Multi-account declaration';
            $parse['DeclarationText'] = $lang['DeclarationText'] ?? 'Explain why the accounts share an internet connection.';
            Page::display(Template::render('multi', $parse), $lang['messages'] ?? $parse['Declaration']);
        }
        $text = $_POST['text'] ?? '';
        if (!is_string($text) || trim($text) === '') {
            Request::abort(400);
        }
        Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, player=?, sharer=0, reason=?', 'multi', [$user['id'], $text]);
        Page::message($lang['sys_request_ok'], $lang['sys_ok']);
    }

    public function techtree(): void
    {
        global $user, $lang, $resource, $requirements;
        $user = Player::withTechnology($user);
        $page = '';
        $parse = [];
        foreach ($lang['tech'] as $Element => $ElementName) {
            $parse = ['tt_name' => $ElementName];
            if (!isset($resource[$Element])) {
                // Heading of a group of elements.
                $page .= Template::render('techtree_head', $parse + ['Requirements' => $lang['Requirements']]);
                continue;
            }
            $parse += ['required_list' => [], 'tt_detail' => false, 'tt_info' => $Element];
            if (isset($requirements[$Element])) {
                foreach ($requirements[$Element] as $ResClass => $Level) {
                    $parse['required_list'][] = ['met' => self::met($resource[$ResClass], $Level), 'name' => $lang['tech'][$ResClass], 'level_label' => $lang['level'], 'level' => $Level];
                }
                [$parse['tt_detail'], $parse['treeinfo']] = [$Element, $lang['treeinfo']];
            }
            $page .= Template::render('techtree_row', $parse);
        }
        $parse['techtree_list'] = $page;
        Page::display(Template::render('techtree_body', $parse), $lang['Tech']);
    }

    public function techdetails(): void
    {
        global $lang, $resource, $requirements;
        $Id = (int) ($_GET['techid'] ?? 0);
        if (!isset($lang['tech'][$Id])) {
            Request::abort(404);
        }
        $tree = [];
        foreach (self::buildRequirementsTree($requirements[$Id] ?? []) as $node) {
            $tree[] = ['indent' => array_fill(0, (int) $node['depth'], true), 'name' => $node['label'], 'level' => $lang['level'], 'qty' => $node['qty'], 'met' => self::met($resource[$node['name']], $node['qty'])];
        }
        Page::display(Template::render('techtree_details', ['te_dt_id' => $Id, 'te_dt_name' => $lang['tech'][$Id], 'te_req_tree' => $tree] + $lang), $lang['Tech'], false);
    }

    /** Whether the player (research) or the current planet has the level of this column. */
    private static function met(string $column, $level): bool
    {
        global $user, $planetrow;
        return (isset($user[$column]) && $user[$column] >= $level) || (isset($planetrow[$column]) && $planetrow[$column] >= $level);
    }

    private static function buildRequirementsTree($tree, $depth = 0)
    {
        global $requirements, $lang;
        foreach ($tree as $key => $value) {
            yield ['depth' => $depth, 'name' => $key, 'qty' => $value, 'label' => $lang['tech'][$key]];
            if (isset($requirements[$key]) && is_array($requirements[$key])) {
                yield from self::buildRequirementsTree($requirements[$key], $depth + 1);
            }
        }
    }

    public function announcements(): void
    {
        global $user, $planetrow, $lang;
        // Classified ads: players offer resources in exchange for others.
        $resourceFields = ['metal_offered', 'crystal_offered', 'deuterium_offered', 'metal_wanted', 'crystal_wanted', 'deuterium_wanted'];
        $action = (string) ($_GET['action'] ?? '');

        if ($action === 'delete' && Request::isPost()) {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user = ?', 'announcements', [(int) ($_POST['id'] ?? 0), $user['username']]);
            Request::redirect('index.php?page=announcements');
        }

        if ($action === 'add' && Request::isPost()) {
            $amounts = [];
            foreach ($resourceFields as $field) {
                $amounts[] = max(0, (int) filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]));
            }
            if (array_sum($amounts) === 0) {
                Page::message(Template::render('announcements', ['notice' => $lang['ann_invalid']] + $lang), $lang['ann_title']);
            }
            Database::query(
                'INSERT INTO {{table}} SET universe_id = {{universe}}, user = ?, galaxy = ?, `system` = ?, metal_offered = ?, crystal_offered = ?, deuterium_offered = ?,
         metal_wanted = ?, crystal_wanted = ?, deuterium_wanted = ?',
                'announcements', [$user['username'], $planetrow['galaxy'], $planetrow['system'], ...$amounts]
            );
            Page::message(Template::render('announcements', ['notice' => $lang['ann_saved']] + $lang), $lang['ann_title']);
        }

        if ($action === 'add') {
            $kinds = [];
            foreach (['offered' => $lang['ann_offered'], 'wanted' => $lang['ann_wanted']] as $kind => $label) {
                $materials = [];
                foreach (['metal' => $lang['Metal'], 'crystal' => $lang['Crystal'], 'deuterium' => $lang['Deuterium']] as $material => $name) {
                    $materials[] = ['name' => $name, 'field' => $material . '_' . $kind];
                }
                $kinds[] = ['label' => $label, 'materials' => $materials];
            }
            Page::display(Template::render('announcements', ['form' => ['kinds' => $kinds]] + $lang), $lang['ann_add']);
        }

        $announcements = Database::query(
            'SELECT id, user, galaxy, `system`, metal_offered, crystal_offered, deuterium_offered, metal_wanted, crystal_wanted, deuterium_wanted
     FROM {{table}} WHERE universe_id = {{universe}} ORDER BY id DESC LIMIT 200',
            'announcements'
        );
        $ads = [];
        while ($ad = $announcements->fetch(PDO::FETCH_ASSOC)) {
            $ads[] = [
                'id' => (int) $ad['id'], 'user' => $ad['user'], 'galaxy' => (int) $ad['galaxy'], 'system' => (int) $ad['system'],
                'amounts' => array_map(static fn (string $field): string => Format::number($ad[$field]), $resourceFields),
                'own' => $ad['user'] === $user['username'],
            ];
        }

        Page::display(Template::render('announcements', ['list' => ['ads' => $ads]] + $lang), $lang['ann_title'], false);
        
    }

    public function search(): void
    {
        global $lang;
        $searchtext = is_string($_POST['searchtext'] ?? null) ? $_POST['searchtext'] : '';
        $type = $_POST['type'] ?? '';
        Language::load('search');

        $search_results = '';
        $pattern = Database::containsPattern((string) $searchtext);
        $results = null;
        if ($type === 'playername') {
            $results = Database::query(
                'SELECT u.id, u.username, u.galaxy, u.system, u.planet, p.name AS planet_name, a.ally_name, a.ally_tag
         FROM {{table}}users AS u
         LEFT JOIN {{table}}planets AS p ON p.id = u.id_planet AND p.universe_id = u.universe_id
         LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id AND a.universe_id = u.universe_id AND u.ally_request = 0
         WHERE u.universe_id = {{universe}} AND u.username LIKE ? LIMIT 30',
                '', [$pattern]
            );
        } elseif ($type === 'planetname') {
            $results = Database::query(
                'SELECT u.id, u.username, p.galaxy, p.system, p.planet, p.name AS planet_name, a.ally_name, a.ally_tag
         FROM {{table}}planets AS p
         JOIN {{table}}users AS u ON u.id = p.id_owner AND u.universe_id = p.universe_id
         LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id AND a.universe_id = u.universe_id AND u.ally_request = 0
         WHERE p.universe_id = {{universe}} AND p.name LIKE ? LIMIT 30',
                '', [$pattern]
            );
        } elseif ($type === 'allytag' || $type === 'allyname') {
            $column = $type === 'allytag' ? 'ally_tag' : 'ally_name';
            $results = Database::query(
                "SELECT a.ally_tag, a.ally_name, a.ally_members,
                COALESCE((SELECT s.total_points FROM {{table}}statpoints AS s
                          WHERE s.id_owner = a.id AND s.universe_id = a.universe_id AND s.stat_type = 2 AND s.stat_code = 1 LIMIT 1), 0) AS ally_points
         FROM {{table}}alliance AS a WHERE a.universe_id = {{universe}} AND a.{$column} LIKE ? LIMIT 30",
                '',  [$pattern]
            );
        }

        if ($results !== null) {
            $allianceSearch = $type === 'allytag' || $type === 'allyname';
            $table = Template::get($allianceSearch ? 'search_ally_table' : 'search_user_table');
            $row = Template::get($allianceSearch ? 'search_ally_row' : 'search_user_row');
            $resultList = '';
            while ($result = $results->fetch(PDO::FETCH_ASSOC)) {
                if ($allianceSearch) {
                    $result['ally_points'] = Format::number($result['ally_points']);
                } else {
                    $result['position'] = '-';
                    $result['coordinated'] = "{$result['galaxy']}:{$result['system']}:{$result['planet']}";
                    $result['buddy_request'] = $lang['buddy_request'];
                    $result['write_a_messege'] = $lang['write_a_messege'];
                }
                $result['ally_url_tag'] = rawurlencode($result['ally_tag'] ?? '');
                $resultList .= Template::renderString($row, $result);
            }
            if ($resultList !== '') {
                $lang['result_list'] = $resultList;
                $search_results = Template::renderString($table, $lang);
            }
        }

        foreach (['playername', 'planetname', 'allytag', 'allyname'] as $searchType) {
            $lang['type_' . $searchType] = ($_POST['type'] ?? null) == $searchType ? ' SELECTED' : '';
        }
        $lang['searchtext'] = $searchtext;
        $lang['search_results'] = $search_results;
        $page = Template::render('search_body', $lang);
        Page::display($page,$lang['Search']);
    }

    public function empire(): void
    {
        global $user, $lang, $resource, $reslist;
        Language::load('imperium');

        $user = Player::withTechnology($user);
        // Planets already loaded by the front controller, in the order chosen in the options
        // (name and coordinates sorting used to be swapped here).
        $planet = \Xmke\Xnova\Game\PlayerPlanets::sorted($user);
        $parse  = $lang;

        $parse['mount'] = count($planet ?? []) + 1;
        $parse['planets'] = [];
        $resourceRows = [];
        foreach (['metal' => 'metal_perhour', 'crystal' => 'crystal_perhour', 'deuterium' => 'deuterium_perhour'] as $field => $rate) {
            $resourceRows[$field] = ['label' => $lang[$field], 'cells' => []];
        }
        $resourceRows['energy'] = ['label' => $lang['energy'], 'cells' => []];
        foreach ($planet as $p) {
            $parse['planets'][] = [
                'p_id' => $p['id'], 'p_image' => $p['image'], 'p_name' => $p['name'], 'p_galaxy' => $p['galaxy'], 'p_system' => $p['system'],
                'p_planet' => $p['planet'], 'p_fields' => $p['field_current'] . '/' . $p['field_max'],
            ];
            foreach (['metal' => 'metal_perhour', 'crystal' => 'crystal_perhour', 'deuterium' => 'deuterium_perhour'] as $field => $rate) {
                $resourceRows[$field]['cells'][] = ['link' => true, 'p_id' => $p['id'], 'p_type' => $p['planet_type'], 'amount' => Format::number($p[$field]), 'rate' => Format::number($p[$rate])];
            }
            $resourceRows['energy']['cells'][] = ['link' => false, 'amount' => Format::number($p['energy_max'] - $p['energy_used']), 'rate' => Format::number($p['energy_max'])];
        }
        $parse['resources_rows'] = array_values($resourceRows);
        // One section per kind of element: the planet's levels, or the player's for research.
        $parse['sections'] = [];
        foreach (['build' => ['buildings', ''], 'tech' => ['investigation', '&mode=research'], 'fleet' => ['ships', '&mode=fleet'], 'defense' => ['defense', '&mode=defense']] as $kind => [$title, $mode]) {
            $elements = [];
            foreach ($reslist[$kind] as $i) {
                $res = $resource[$i] ?? '';
                $cells = [];
                foreach ($planet as $p) {
                    $cells[] = ['p_id' => $p['id'], 'p_type' => $p['planet_type'], 'value' => $kind === 'tech' ? ($user[$res] ?? 0) : ($p[$res] ?? 0)];
                }
                $elements[] = ['element' => $lang['tech'][$i] ?? (string) $i, 'cells' => $cells];
            }
            $parse['sections'][] = ['title' => $lang[$title], 'mode' => $mode, 'elements' => $elements];
        }

        $page = Template::render('empire_table', $parse);

        Page::display($page, $lang['imperium_vision'], false);
        
    }

    public function buildings(): void
    {
        global $user, $planetrow;
        Language::load('buildings');
            if (isset($_GET['cmd'])) {
                http_response_code(405);
                header('Allow: POST');
                exit;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                Csrf::requirePost();
            }
        	// The queues progress in the queue worker (install/queue-worker.php): read only here.
        	$IsWorking = ResearchQueue::status( $planetrow, $user );
        	$PageMode = isset($_GET["mode"]) ? $_GET["mode"] : "";
        	match ($PageMode) {
        		'fleet' => ConstructionPages::shipyard($planetrow, $user),
        		'research' => ConstructionPages::research($planetrow, $user, $IsWorking['OnWork'], $IsWorking['WorkOn']),
        		'defense' => ConstructionPages::defenses($planetrow, $user),
        		default => ConstructionPages::buildings($planetrow, $user),
        	};
    }

    public function logout(): void
    {
        global $lang;
        Language::load('logout');
        // A cross-site link must not end the session: the menu link carries the CSRF token.
        if (!Csrf::isValid($_GET['csrf_token'] ?? null)) {
            header('Location: index.php?page=overview');
            exit;
        }

        $token = $_COOKIE[Authentication::REMEMBER_COOKIE] ?? null;
        if (Authentication::validToken($token)) {
            Authentication::removeToken('remember', $token);
        }
        Authentication::setRememberCookie('', time() - 3600);
        setcookie('nova-cookie', '', time() - 3600);
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'], 'domain' => $params['domain'],
            'secure' => $params['secure'], 'httponly' => $params['httponly'], 'samesite' => $params['samesite']]);
        \Xmke\Xnova\Security\Session::reopen();
        $_SESSION = [];
        session_destroy();

        Page::message($lang['see_you'], $lang['session_closed']);
        
    }
}
