<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\PlanetProduction;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Player;

/**
 * Editor of a planet (name, resources, buildings, ships, defenses) or of a player (research,
 * officers, officer points). Every changed value is written to the staff log as "old → new";
 * the points of the owner are computed again.
 */
final class EditorController implements \Xmke\Xnova\Http\Controller
{
    /** Upper bound of a level or a number of units typed in the editor. */
    private const MAX_VALUE = 1_000_000_000_000;

    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');

        if (isset($_GET['planet'])) {
            $this->planet((int) $_GET['planet']);
        }
        if (isset($_GET['player'])) {
            $this->player((int) $_GET['player']);
        }
        header('Location: index.php?page=admin/search', true, 303);
        exit;
    }

    private function planet(int $id): never
    {
        global $lang, $resource;

        $planet = Database::fetch('SELECT * FROM ' . PlanetUnits::JOIN . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '', [$id]);
        if ($planet === null) {
            Page::adminMessage($lang['gm_editor_unknown'], $lang['gm_editor_planet']);
        }
        $owner = (int) $planet['id_owner'];
        $groups = [
            'resources' => ['metal', 'crystal', 'deuterium'],
            Element::TYPE_BUILDING => self::columns(Element::TYPE_BUILDING, $planet),
            Element::TYPE_SHIP => self::columns(Element::TYPE_SHIP, $planet),
            Element::TYPE_DEFENSE => self::columns(Element::TYPE_DEFENSE, $planet),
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
                Database::query('UPDATE ' . PlanetUnits::updateTarget($columns) . ' SET ' . implode(', ', $set) . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '', $params);
                $fresh = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'planets', [$id]);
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
            'SELECT u.*, t.*, ur.* FROM {{table}}users AS u LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id'
            . Player::JOIN_RPG . ' WHERE u.universe_id = {{universe}} AND u.id = ?', '', [$owner]
        ) : null;
        $production = $ownerRow !== null ? PlanetProduction::view($planet, $ownerRow) + ['has_production' => true] : [];
        Page::display(Template::render('admin/editor', [
            'csrf_token' => Csrf::token(),
            'action' => 'index.php?page=admin/editor&planet=' . $id,
            'title' => sprintf('%s [%d:%d:%d]%s', $planet['name'], $planet['galaxy'], $planet['system'], $planet['planet'], (int) $planet['planet_type'] === 3 ? ' ☾' : ''),
            'is_planet' => true,
            'name' => $planet['name'],
            'owner_id' => $owner,
            'owner' => $owner > 0 ? StaffLog::playerName($owner) : '',
            'resources' => $resources,
            'sections' => $sections,
            'saved' => isset($_GET['saved']),
            'saved_count' => (int) ($_GET['saved'] ?? 0),
            'refreshed' => isset($_GET['refreshed']),
            'last_update' => date('d/m/Y H:i:s', (int) $planet['last_update']),
        ] + $production + $lang), $lang['gm_editor_planet'], false, true);
    }

    /**
     * Brings the planet up to date: resources produced since its last update, storage and
     * production per hour computed again from its buildings (Game\Planet\ResourceUpdate).
     * Not written to the staff log: it only does what the game does when the owner plays.
     *
     * @param array<string, mixed> $planet
     */
    private function refresh(array $planet): never
    {
        $id = (int) $planet['id'];
        $owner = Database::fetch(
            'SELECT u.*, t.*, ur.* FROM {{table}}users AS u LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id'
            . Player::JOIN_RPG . ' WHERE u.universe_id = {{universe}} AND u.id = ?', '', [(int) $planet['id_owner']]
        );
        if ($owner !== null) {
            ResourceUpdate::update($owner, $planet, time());
        }
        header('Location: index.php?page=admin/editor&planet=' . $id . '&refreshed=1', true, 303);
        exit;
    }

    private function player(int $id): never
    {
        global $lang;

        $player = Player::withOfficers($id);
        $tech = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND uid = ?', 'users_tech', [$id]);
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
                Scoreboard::recalculatePlayer($id);
                StaffLog::record('edit_player', StaffLog::TARGET_PLAYER, $id, (string) $player['username'], implode("\n", $changes));
            }
            header('Location: index.php?page=admin/editor&player=' . $id . '&saved=' . count($changes), true, 303);
            exit;
        }

        Page::display(Template::render('admin/editor', [
            'csrf_token' => Csrf::token(),
            'action' => 'index.php?page=admin/editor&player=' . $id,
            'title' => (string) $player['username'],
            'is_planet' => false,
            'owner_id' => $id,
            'owner' => (string) $player['username'],
            'sections' => [self::section(Element::TYPE_RESEARCH, $research, $tech), self::section(Element::TYPE_OFFICER, $officers, $player)],
            'saved' => isset($_GET['saved']),
            'saved_count' => (int) ($_GET['saved'] ?? 0),
        ] + $lang), $lang['gm_editor_player'], false, true);
    }

    /**
     * Columns of the elements of a type that exist in the row.
     *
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
                'column' => $column,
                'label' => self::label($column),
                'value' => (string) (int) (float) $row[$column],
            ], $columns),
        ];
    }
}
