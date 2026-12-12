<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\PlanetProduction;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Editors of the game data: planets, players and alliances. */
final class EditorController implements \Xmke\Xnova\Http\Controller
{
    /** Upper bound of a level or a number of units typed in the editor. */
    private const MAX_VALUE = 1_000_000_000_000;

    public function handle(): void
    {
        $this->editor();
    }

    /**
     * Editor of a planet (name, resources, buildings, ships, defenses) or of a player (research,
     * officers, officer points). Every changed value is written to the staff log as "old → new";
     * the points of the owner are computed again.
     */
    public function editor(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::loadAll('admin/gm', 'leftmenu');

        if (isset($_GET['planet'])) {
            $this->planet((int) $_GET['planet']);
        }
        if (isset($_GET['player'])) {
            $this->player((int) $_GET['player']);
        }
        Request::redirect('index.php?page=admin/search');
    }

    private function planet(int $id): never
    {
        global $lang, $resource;
        $planet = Database::fetch('SELECT p.id, p.name, p.id_owner, p.galaxy, p.system, p.planet, p.planet_type, p.last_update, p.temp_max, metal, crystal, deuterium, ' . PlanetUnits::PRODUCTION_PERCENTAGES . ', ' . PlanetUnits::assets() . ' FROM ' . PlanetUnits::JOIN . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '', [$id]);
        if ($planet === null) {
            Page::adminMessage($lang['gm_editor_unknown'], $lang['gm_editor_planet']);
        }
        $owner = (int) $planet['id_owner'];
        $groups = [
            'resources' => ['metal', 'crystal', 'deuterium'], Element::TYPE_BUILDING => self::columns(Element::TYPE_BUILDING, $planet),
            Element::TYPE_SHIP => self::columns(Element::TYPE_SHIP, $planet), Element::TYPE_DEFENSE => self::columns(Element::TYPE_DEFENSE, $planet),
        ];

        if (Request::isPost() && isset($_POST['refresh'])) {
            Csrf::requirePost();
            $this->refresh($planet);
        }
        if (Request::isPost()) {
            Csrf::requirePost();
            $changes = [];
            $set = [];
            $params = [];
            $name = mb_substr(trim((string) ($_POST['name'] ?? $planet['name'])), 0, 20);
            if ($name !== '' && $name !== (string) $planet['name']) {
                $set[] = '`name` = ?';
                $params[] = $name;
                $changes[] = sprintf('name: %s → %s', $planet['name'], $name);
            }
            foreach ($groups as $columns) {
                foreach ($columns as $column) {
                    if (!isset($_POST['v'][$column])) {
                        continue;
                    }
                    $old = (float) $planet[$column];
                    $new = max(0, min(self::MAX_VALUE, (int) $_POST['v'][$column]));
                    // Shield domes are ENUM('0', '1') columns.
                    if (in_array($column, [$resource[407] ?? '', $resource[408] ?? ''], true)) {
                        $new = min(1, $new);
                    }
                    if ((float) $new !== $old) {
                        $set[] = Database::identifier($column) . ' = ?';
                        $params[] = (string) $new;
                        $changes[] = sprintf('%s: %s → %s', self::label($column), number_format($old, 0, '', ' '), number_format($new, 0, '', ' '));
                    }
                }
            }
            if ($set !== []) {
                $params[] = $id;
                $columns = array_map(static fn (string $assignment): string => trim(explode('=', $assignment)[0], ' `'), $set);
                // Levels, satellites or storage may change the production: computed again by the worker.
                Database::query('UPDATE ' . PlanetUnits::updateTarget($columns) . ' SET ' . implode(', ', $set) . ', ' . ResourceUpdate::INVALIDATE . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '', $params);
                $fresh = Database::fetch('SELECT id, field_current, ' . GameData::selectColumns(Element::TYPE_BUILDING) . ' FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'planets', [$id]);
                PlanetFields::refresh($fresh);
                if ($owner > 0) {
                    Scoreboard::recalculatePlayer($owner);
                }
                StaffLog::record('edit_planet', $owner > 0 ? StaffLog::TARGET_PLAYER : StaffLog::TARGET_PLANET, $owner > 0 ? $owner : $id,
                    $owner > 0 ? StaffLog::playerName($owner) : StaffLog::planetLabel($id), StaffLog::planetLabel($id) . "\n" . implode("\n", $changes));
            }
            header('Location: index.php?page=admin/editor&planet=' . $id . '&saved=' . count($changes), true, 303);
            exit;
        }

        $sections = [];
        foreach ($groups as $type => $columns) {
            $sections[] = self::section($type, $columns, $planet);
        }
        $resources = array_shift($sections);
        $ownerRow = $owner > 0 ? Database::fetch(
            'SELECT t.energy_tech, ur.rpg_geologist, ur.rpg_engineer, ur.rpg_storekeeper
                 FROM {{table}}users AS u LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id'
            . Player::JOIN_RPG . ' WHERE u.universe_id = {{universe}} AND u.id = ?', '', [$owner]
        ) : null;
        $production = $ownerRow !== null ? PlanetProduction::view($planet, $ownerRow) + ['has_production' => true] : [];
        Page::display(Template::render('admin/editor', [
            'csrf_token' => Csrf::token(), 'action' => 'index.php?page=admin/editor&planet=' . $id,
            'title' => sprintf('%s [%d:%d:%d]%s', $planet['name'], $planet['galaxy'], $planet['system'], $planet['planet'], (int) $planet['planet_type'] === 3 ? ' ☾' : ''),
            'is_planet' => true, 'name' => $planet['name'], 'owner_id' => $owner, 'owner' => $owner > 0 ? StaffLog::playerName($owner) : '',
            'resources' => $resources, 'sections' => $sections, 'saved' => isset($_GET['saved']), 'saved_count' => (int) ($_GET['saved'] ?? 0),
            'refreshed' => isset($_GET['refreshed']), 'last_update' => date('d/m/Y H:i:s', (int) $planet['last_update']),
        ] + $production + $lang), $lang['gm_editor_planet'], false, true);
    }

    /**
     * Brings the planet up to date: storage and production per hour computed again from its
     * buildings by the resource worker at its next tick (Game\Planet\ResourceUpdate); the
     * queue worker delivers the units. Not written to the staff log: it only does what the game does.
     * @param array<string, mixed> $planet
     */
    private function refresh(array $planet): never
    {
        $id = (int) $planet['id'];
        ResourceUpdate::invalidatePlanet($id);
        header('Location: index.php?page=admin/editor&planet=' . $id . '&refreshed=1', true, 303);
        exit;
    }

    private function player(int $id): never
    {
        global $lang;
        $player = Player::withOfficers($id);
        $tech = Database::fetch('SELECT ' . Player::researchColumns() . ' FROM {{table}} WHERE universe_id = {{universe}} AND uid = ?', 'users_tech', [$id]);
        if ($player === null || $tech === null) {
            Page::adminMessage($lang['gm_editor_unknown'], $lang['gm_editor_player']);
        }
        $research = self::columns(Element::TYPE_RESEARCH, $tech);
        $officers = array_merge(self::columns(Element::TYPE_OFFICER, $player), isset($player['rpg_points']) ? ['rpg_points'] : []);

        if (Request::isPost()) {
            Csrf::requirePost();
            $changes = [];
            foreach (['users_tech' => [$research, $tech, 'uid'], 'users_rpg' => [$officers, $player, 'player_id']] as $table => [$columns, $row, $key]) {
                $set = [];
                $params = [];
                foreach ($columns as $column) {
                    if (!isset($_POST['v'][$column])) {
                        continue;
                    }
                    $new = max(0, min(self::MAX_VALUE, (int) $_POST['v'][$column]));
                    if ($new !== (int) $row[$column]) {
                        $set[] = Database::identifier($column) . ' = ?';
                        $params[] = $new;
                        $changes[] = sprintf('%s: %d → %d', self::label($column), $row[$column], $new);
                    }
                }
                if ($set !== []) {
                    $params[] = $id;
                    // The player was read above with the universe filter; users_rpg has no universe_id.
                    $universe = $table === 'users_tech' ? 'universe_id = {{universe}} AND ' : '';
                    Database::query('UPDATE {{table}} SET ' . implode(', ', $set) . " WHERE {$universe}`{$key}` = ?", $table, $params);
                }
            }
            if ($changes !== []) {
                // Officers and energy technology change the production of every planet.
                ResourceUpdate::invalidatePlayer($id);
                Scoreboard::recalculatePlayer($id);
                StaffLog::record('edit_player', StaffLog::TARGET_PLAYER, $id, (string) $player['username'], implode("\n", $changes));
            }
            header('Location: index.php?page=admin/editor&player=' . $id . '&saved=' . count($changes), true, 303);
            exit;
        }

        Page::display(Template::render('admin/editor', [
            'csrf_token' => Csrf::token(), 'action' => 'index.php?page=admin/editor&player=' . $id, 'title' => (string) $player['username'],
            'is_planet' => false, 'owner_id' => $id, 'owner' => (string) $player['username'],
            'sections' => [self::section(Element::TYPE_RESEARCH, $research, $tech), self::section(Element::TYPE_OFFICER, $officers, $player)],
            'saved' => isset($_GET['saved']), 'saved_count' => (int) ($_GET['saved'] ?? 0),
        ] + $lang), $lang['gm_editor_player'], false, true);
    }

    /**
     * Columns of the elements of a type that exist in the row.
     * @param array<string, mixed> $row
     * @return list<string>
     */
    private static function columns(string $type, array $row): array
    {
        global $resource;
        $columns = [];
        foreach (GameData::elementsOfType($type) as $element) {
            $column = $resource[$element] ?? null;
            if ($column !== null && array_key_exists($column, $row)) {
                $columns[] = $column;
            }
        }
        return $columns;
    }

    /** Name of a column: the element name, or the resource name. */
    private static function label(string $column): string
    {
        global $lang, $resource;
        $element = array_search($column, $resource, true);
        if ($element !== false && isset($lang['tech'][$element])) {
            return (string) $lang['tech'][$element];
        }
        return (string) ($lang[ucfirst($column)] ?? $lang['gm_editor_' . $column] ?? $column);
    }

    /**
     * @param list<string>         $columns
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function section(string $type, array $columns, array $row): array
    {
        global $lang;
        return [
            'title' => $lang['gm_editor_section_' . $type] ?? $type,
            'fields' => array_map(static fn (string $column): array => [
                'column' => $column, 'label' => self::label($column), 'value' => (string) (int) (float) $row[$column],
            ], $columns),
        ];
    }

    /**
     * Alliances: list with points and members; an alliance shows its members (kick, give the
     * leadership), can be renamed (name, tag) or dissolved.
     */
    public function alliances(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu');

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
                'id' => (int) $row['id'], 'name' => $row['ally_name'], 'tag' => $row['ally_tag'],
                'owner' => GmView::playerLink((int) $row['ally_owner'], (string) ($row['owner_name'] ?? '')),
                'members' => Format::number($row['members']), 'points' => Format::number($row['points']),
                'created' => GmView::date((int) $row['ally_register_time']),
            ], $rows),
        ] + $lang), $lang['adm_alliances'], false, true);
    }

    private function alliance(int $id): never
    {
        global $user, $lang;
        $ally = Database::fetch('SELECT id, ally_name, ally_owner, ally_register_time, ally_tag, ally_web
             FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$id]);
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
                'id' => (int) $row['id'], 'link' => GmView::playerLink((int) $row['id'], (string) $row['username']),
                'is_owner' => (int) $row['id'] === (int) $ally['ally_owner'], 'points' => Format::number($row['points']),
                'joined' => GmView::date((int) $row['ally_register_time']), 'online' => GmView::date((int) $row['onlinetime']),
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
        Request::redirect($back);
    }
}
