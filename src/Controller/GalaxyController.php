<?php

// Galaxy views and the actions started from them. Values come from requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use PDO;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\JumpGate;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\FleetEvents;
use Xmke\Xnova\View\Galaxy\GalaxyView;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Galaxy views, sensor phalanx, missile attacks and jump gates. */
final class GalaxyController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        $this->galaxy();
    }

    public function galaxy(): void
    {
        global $user, $planetrow, $lang, $resource;
        Language::load('galaxy');
        $user = Player::withTechnology($user);
        // Fleet slots in use and the player's points (noob protection) in one query.
        $ownStatus = Database::fetch(
            'SELECT (SELECT COUNT(*) FROM {{table}}fleets WHERE universe_id = {{universe}} AND fleet_owner = ?) AS fleets,
                (SELECT total_points FROM {{table}}statpoints WHERE universe_id = {{universe}} AND stat_type = 1 AND stat_code = 1 AND id_owner = ? LIMIT 1) AS points',
            '', [$user['id'], $user['id']]
        );
        // Mode 0: system of the planet; 1 and 3: system typed or browsed; 2: position after the one typed.
        $mode = isset($_GET['mode']) ? intval($_GET['mode']) : 0;
        [$galaxy, $system, $planet] = match (true) {
            $mode == 0 => [$planetrow['galaxy'], $planetrow['system'], null],
            $mode == 1 || $mode == 3 => [self::browse('galaxy', MAX_GALAXY_IN_WORLD), self::browse('system', MAX_SYSTEM_IN_GALAXY), null],
            $mode == 2 => [self::next('galaxy', MAX_GALAXY_IN_WORLD), self::next('system', MAX_SYSTEM_IN_GALAXY), self::next('planet', MAX_PLANET_IN_SYSTEM)],
            default => [1, 1, null],
        };
        Page::display(Template::render('galaxy', GalaxyView::page($planetrow, $galaxy, $system, $mode == 2 ? $planet : null, [
            'missiles' => $planetrow['interplanetary_missile'], 'recyclers' => $planetrow['recycler'], 'probes' => $planetrow['spy_probe'],
            'phalanx' => $planetrow['phalanx'], 'can_destroy' => $planetrow[$resource[213]] + $planetrow[$resource[214]],
            'fleets' => (int) $ownStatus['fleets'], 'fleets_max' => $user['computer_tech'] + 1, 'points' => (float) ($ownStatus['points'] ?? 0),
            'current_galaxy' => $planetrow['galaxy'], 'current_system' => $planetrow['system'],
        ])), $lang['Galaxy'], false);
    }

    /** Galaxy or system typed, or the one before (field + "Left") or after (field + "Right"), within 1..$max. */
    private static function browse(string $field, int $max): int
    {
        $value = $_POST[$field] ?? null;
        if (isset($_POST[$field . 'Left'])) {
            return $value === null || $value <= 1 || $value > $max ? 1 : intval($value) - 1;
        }
        if (isset($_POST[$field . 'Right'])) {
            return $value === null || $value >= $max ? $max : intval($value) + 1;
        }
        return $value === null || $value <= 1 || $value > $max ? 1 : intval($value);
    }

    /** Position after the one typed, within 1..$max. */
    private static function next(string $field, int $max): int
    {
        $value = $_POST[$field] ?? null;
        return $value === null || $value <= 0 ? 1 : ($value >= $max ? $max : intval($value) + 1);
    }

    public function galaxy2(): void
    {
        // Work in progress: templates are read from disk on every request.
        if (!defined('NO_TEMPLATE_CACHE')) {
            define('NO_TEMPLATE_CACHE', true);
        }

        global $user, $planetrow, $lang;
        Language::load('galaxy');


        $Position_Galaxy = self::browse('galaxy', MAX_GALAXY_IN_WORLD);
        $Position_System = self::browse('system', MAX_SYSTEM_IN_GALAXY);

        $query = <<<SQL_EOF
SELECT 
    u.`username`,
    p.`name`,
    p.`id`,
    p.`id_owner`,
    p.`planet`,
    p.`image`,
    a.`ally_tag`,
    g.`metal` AS metal_debris,
    g.`crystal` AS crystal_debris,
    l.`id_moon` AS moon_id,
    l.`name` AS moon_name,
    l.`temp_min` AS moon_temp_min,
    l.`temp_max` AS moon_temp_max,
    l.`diameter` AS moon_diameter
FROM
    {{table}}planets p
        INNER JOIN
    {{table}}users u ON p.id_owner = u.id AND u.universe_id = p.universe_id
        LEFT JOIN
    {{table}}alliance a ON u.ally_id = a.id AND a.universe_id = u.universe_id
        LEFT JOIN
    {{table}}galaxy g ON g.universe_id = p.universe_id AND g.`galaxy` = p.`galaxy`
        AND g.`system` = p.`system`
        AND g.`planet` = p.`planet`
        LEFT JOIN
    {{table}}moons l ON l.universe_id = p.universe_id AND p.`galaxy` = l.`galaxy`
        AND p.`system` = l.`system`
        AND p.`planet` = l.`planet`
WHERE
    p.universe_id = {{universe}} AND p.`galaxy` = ? AND p.`system` = ?
        AND p.`planet_type` = 1;

SQL_EOF;

        // Planets of the system by position; free positions are shown as available space.
        $GalaxyPlanetsRows = array_column(Database::fetchAll($query, '', [$Position_Galaxy, $Position_System]), null, 'planet');
        $GalaxyViewData = [];
        for ($pos = 0; $pos < MAX_PLANET_IN_SYSTEM; $pos++) {
            $row = $GalaxyPlanetsRows[$pos + 1] ?? null;
            $GalaxyViewData[$pos] = ($row === null
                ? ['existant' => false, 'planet' => $pos + 1, 'name' => 'Espace disponible', 'id_owner' => '0', 'galaxy' => $Position_Galaxy, 'system' => $Position_System, 'hasMoon' => false, 'hasDebrisField' => false]
                : $row + ['existant' => true, 'hasDebrisField' => (isset($row['metal_debris']) && $row['metal_debris'] != 0) || (isset($row['crystal_debris']) && $row['crystal_debris'] != 0),
                    'hasMoon' => isset($row['moon_id']), 'count' => 'true', 'isMySelf' => $row['id_owner'] == $user['id']]) + ['position' => $pos + 1];
        }
        $parse = ['ExpeditionPosition' => MAX_PLANET_IN_SYSTEM + 1, 'leftG' => $Position_Galaxy - 1, 'rightG' => $Position_Galaxy + 1, 'leftS' => $Position_System == 1 ? 1 : $Position_System - 1,
            'rightS' => $Position_System + 1, 'ViewGalaxy' => $Position_Galaxy, 'ViewSystem' => $Position_System, 'ViewData' => $GalaxyViewData] + $lang;
        $NumberOfPlanets = array_count_values(array_column($GalaxyViewData, 'count'))['true'] ?? '0';
        $parse['lbl_ColonizedPlanets'] = Language::format($lang['gf_planet_count'], ['count' => (int) $NumberOfPlanets]);
        $page  = str_replace('{fleet_csrf}', Csrf::token(), Template::get('ng_galaxy_scripts'));
        $page .= Template::get('ng_galaxy_body');
        $page  = Template::renderString($page, $parse);
        Page::display($page, 'GalaxyNG', false);
    }

    /** Fleets from and to a planet seen by the sensor phalanx of the current moon (10 000 deuterium a scan). */
    public function phalanx(): void
    {
        global $user, $planetrow, $lang, $resource;
        Language::loadAll('overview', 'phalanx');
        $PhalanxMoon = $planetrow;
        if (($PhalanxMoon['planet_type'] ?? 0) != 3) {
            Page::display('', $lang['sys_phalanx'], false);
        }
        $parse = ['phl_pl_galaxy' => $PhalanxMoon['galaxy'], 'phl_pl_system' => $PhalanxMoon['system'], 'phl_pl_place' => $PhalanxMoon['planet'], 'phl_pl_name' => $user['username']] + $lang;
        $coordinates = [];
        foreach (['galaxy', 'system', 'planet', 'planettype'] as $field) {
            $value = filter_var($_GET[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            $coordinates[] = $value;
        }
        [$Galaxy, $System] = $coordinates;
        $TargetInfo = Database::fetch('SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?', 'planets', $coordinates);
        if ($TargetInfo === null) {
            \Xmke\Xnova\Http\Request::abort(404);
        }
        $PhalanxRange = \Xmke\Xnova\Game\Range::phalanx((int) $PhalanxMoon[$resource[42]]);
        // Level 1 (range 0) scans its own system.
        if ((int) $PhalanxMoon[$resource[42]] < 1 || $Galaxy != $PhalanxMoon['galaxy'] || abs($System - $PhalanxMoon['system']) > $PhalanxRange || $TargetInfo['id_owner'] == $user['id']) {
            \Xmke\Xnova\Http\Request::abort(403);
        }
        $parse['phl_er_deuter'] = $lang['phl_no_deuter'];
        // Each scan costs deuterium: only a link from the galaxy view (with the token) may trigger it.
        Csrf::requireToken();
        $fpage = [];
        if (Database::query('UPDATE {{table}} SET deuterium = deuterium - 10000 WHERE universe_id = {{universe}} AND id = ? AND deuterium >= 10000', 'planets', [$PhalanxMoon['id']])->rowCount() === 1) {
            $parse['phl_er_deuter'] = '';
            $fleets = FleetEvents::query(
                '(f.fleet_start_galaxy = ? AND f.fleet_start_system = ? AND f.fleet_start_planet = ? AND f.fleet_start_type = ?)
                 OR (f.fleet_end_galaxy = ? AND f.fleet_end_system = ? AND f.fleet_end_planet = ? AND f.fleet_end_type = ?)
                 ORDER BY f.fleet_start_time',
                [...$coordinates, ...$coordinates]
            );
            $Record = 0;
            while ($FleetRow = $fleets->fetch(PDO::FETCH_BOTH)) {
                $Record++;
                // Fleets of the planet owner, with the cargo hidden; returning fleets are shown for them only.
                $own = $FleetRow['fleet_owner'] == $TargetInfo['id_owner'];
                $FleetRow['fleet_resource_metal'] = $FleetRow['fleet_resource_crystal'] = $FleetRow['fleet_resource_deuterium'] = 0;
                if ($FleetRow['fleet_start_time'] > time()) {
                    $fpage[$FleetRow['fleet_start_time']][] = FleetEvents::row($FleetRow, 0, $own, 'fs', $Record);
                }
                if ($FleetRow['fleet_mission'] <> 4) {
                    if ($FleetRow['fleet_end_stay'] > time()) {
                        $fpage[$FleetRow['fleet_end_stay']][] = FleetEvents::row($FleetRow, 1, $own, 'ft', $Record);
                    }
                    if ($own && $FleetRow['fleet_end_time'] > time()) {
                        $fpage[$FleetRow['fleet_end_time']][] = FleetEvents::row($FleetRow, 2, $own, 'fe', $Record);
                    }
                }
            }
            // Several events may fall on the same second: a list per time.
            ksort($fpage);
            $fpage = array_merge(...array_values($fpage));
        }
        $parse['phl_fleets_table'] = $fpage === [] ? '' : implode("\n", $fpage) . "\n";
        Page::display(Template::render('phalanx_body', $parse), $lang['sys_phalanx'], false);
    }

    public function missileAttack(): void
    {
        global $user, $planetrow, $game_config;
        Csrf::requirePost();

        $coordinates = [];
        foreach (['galaxy' => MAX_GALAXY_IN_WORLD, 'system' => MAX_SYSTEM_IN_GALAXY, 'planet' => MAX_PLANET_IN_SYSTEM] as $field => $max) {
            $coordinates[] = filter_var($_GET[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
        }
        $count = filter_var($_POST['SendMI'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        $selected = $_POST['Target'] ?? 'all';
        $primary = $selected === 'all' ? 0 : filter_var($selected, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 7]]);
        if (in_array(false, $coordinates, true) || $count === false || $primary === false) {
            \Xmke\Xnova\Http\Request::abort(400);
        }
        [$galaxy, $system, $planet] = $coordinates;
        $user = Player::withTechnology($user);
        $speed = (int) ($game_config['game_speed'] ?? 0);
        $distance = abs($system - (int) $planetrow['system']);
        if ($speed <= 0 || $galaxy !== (int) $planetrow['galaxy'] || $distance > \Xmke\Xnova\Game\Range::missile($user)
            || (int) $user['impulse_motor_tech'] < 1 || (int) $user['vacation_mode'] !== 0) {
            \Xmke\Xnova\Http\Request::abort(403);
        }

        $flightTime = max(1, (int) round((30 + 60 * $distance) * 2500 / $speed));
        $sent = Database::transaction(static function () use ($coordinates, $count, $primary, $flightTime, $planetrow, $user): bool {
            $target = Database::fetch(
                'SELECT p.id_owner, u.vacation_mode FROM {{table}}planets AS p
         JOIN {{table}}users AS u ON u.id = p.id_owner AND u.universe_id = p.universe_id
         WHERE p.universe_id = {{universe}} AND p.galaxy = ? AND p.system = ? AND p.planet = ? AND p.planet_type = 1 AND p.destroyed = 0',
                '', $coordinates
            );
            if ($target === null || $target['id_owner'] == $user['id'] || (int) $target['vacation_mode'] !== 0) {
                return false;
            }
            $debit = Database::query(
                'UPDATE ' . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN_DEFENSE . ' SET interplanetary_missile = interplanetary_missile - ?
         WHERE p.universe_id = {{universe}} AND p.id = ? AND id_owner = ? AND planet_type = 1 AND destroyed = 0 AND silo >= 4 AND interplanetary_missile >= ?',
                '', [$count, $planetrow['id'], $user['id'], $count]
            );
            if ($debit->rowCount() !== 1) {
                return false;
            }
            // Launched missiles are spent: they no longer count as defense.
            (new \Xmke\Xnova\Game\Score\ScoreChange())->units(\Xmke\Xnova\Game\Element::ID_SPECIAL_INTERPLANETARY_MISSILE, -$count)->apply((int) $user['id']);
            Database::query(
                'INSERT INTO {{table}} (universe_id, impact_time, galaxy, `system`, planet, attacker_galaxy, attacker_system,
         attacker_planet, owner, target_id, missile_count, primary_target) VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'missile_attacks', [time() + $flightTime, ...$coordinates, $planetrow['galaxy'], $planetrow['system'],
                    $planetrow['planet'], $user['id'], $target['id_owner'], $count, $primary]
            );
            return true;
        });
        if (!$sent) {
            http_response_code(403);
            Page::message('Tir indisponible.', 'Missiles interplan?taires');
        }
        Page::message($count . ' missile(s) lanc?(s).', 'Missiles interplan?taires');
        
    }

    public function jumpgate(): void
    {
        global $user, $planetrow, $lang, $resource, $reslist;
        Language::load('infos');
        Csrf::requirePost();

        $target = filter_var($_POST['jmpto'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $origin = (int) $planetrow['id'];
        $owner = (int) $user['id'];
        $ships = [];
        foreach ($reslist['fleet'] as $ship) {
            $value = $_POST['c' . $ship] ?? '';
            $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($count === false) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            if ($count > 0) {
                $ships[$resource[$ship]] = $count;
            }
        }
        if (!$target || $target === $origin || !$ships) {
            Page::message($lang['gate_wait_data'], $lang['tech'][43]);
        }

        $result = Database::transaction(static function () use ($target, $origin, $owner, $ships): string {
            $fields = implode(', ', array_map(static fn($field) => "`{$field}`", array_keys($ships)));
            $gates = Database::query(
                "SELECT p.id, jump_gate, last_jump_time, {$fields} FROM " . PlanetUnits::JOIN_SHIPS . "
         WHERE p.universe_id = {{universe}} AND p.id IN (?, ?) AND id_owner = ? AND planet_type = 3 AND destroyed = 0 AND jump_gate > 0
         ORDER BY p.id FOR UPDATE",
                '', [$origin, $target, $owner]
            )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
            if (!isset($gates[$origin], $gates[$target])) {
                return 'gate_no_dest_g';
            }
            if (JumpGate::nextJumpWait($gates[$origin])['value'] > 0) {
                return 'gate_wait_star';
            }
            if (JumpGate::nextJumpWait($gates[$target])['value'] > 0) {
                return 'gate_wait_dest';
            }

            $source = [];
            $destination = [];
            foreach ($ships as $field => $count) {
                if ($count > $gates[$origin][$field]) {
                    return 'gate_wait_data';
                }
                $source[] = "`{$field}` = `{$field}` - ?";
                $destination[] = "`{$field}` = `{$field}` + ?";
            }
            $counts = array_values($ships);
            $now = time();
            foreach ([$origin => $source, $target => $destination] as $id => $changes) {
                Database::query(
                    'UPDATE ' . PlanetUnits::JOIN_SHIPS . ' SET ' . implode(', ', $changes) . ', last_jump_time = ? WHERE p.universe_id = {{universe}} AND p.id = ? AND id_owner = ?',
                    '', [...$counts, $now, $id, $owner]
                );
            }
            Database::query('UPDATE {{table}} SET current_planet = ? WHERE universe_id = {{universe}} AND id = ?', 'users', [$target, $owner]);
            return 'gate_jump_done';
        });
        Page::message($lang[$result], $lang['tech'][43]);
        
    }
}
