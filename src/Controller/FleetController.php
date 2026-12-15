<?php

// Fleet dispatch in four steps (ships, destination, mission, sending) and the alliance attack group.
// Values come from requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use PDO;
use Xmke\Xnova\Common\FleetDeparture;
use Xmke\Xnova\Common\JsonArray;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\PlayerPlanets;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class FleetController implements \Xmke\Xnova\Http\Controller
{
    /** Ships that can attack, hold or transport. */
    private const array COMBAT_SHIPS = [202, 203, 204, 205, 206, 207, 210, 211, 213, 214, 215, 216];

    private const string FLIGHT_FIELDS = 'f.fleet_id, f.fleet_mission, f.fleet_amount, f.fleet_array, f.fleet_mess,
        f.fleet_start_time, f.fleet_start_galaxy, f.fleet_start_system, f.fleet_start_planet,
        f.fleet_end_time, f.fleet_end_galaxy, f.fleet_end_system, f.fleet_end_planet';

    /** Step 1: the fleets in flight and the ships of the planet. */
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;
        $user = Player::withTechnology($user);
        $fleets = Database::fetchAll(
            'SELECT ' . self::FLIGHT_FIELDS . ', i.fleet_id IS NOT NULL AS insured
             FROM {{table}}fleets AS f
             LEFT JOIN {{table}}fleet_insurances AS i
                ON i.universe_id = f.universe_id AND i.fleet_id = f.fleet_id AND i.user_id = f.fleet_owner
             WHERE f.universe_id = {{universe}} AND f.fleet_owner = ?',
            '', [$user['id']]
        );
        // Active expeditions and their limit.
        $expeditionTech = $user[$resource[124]];
        $expeditions = $expeditionTech >= 1 ? count(array_filter($fleets, static fn (array $f): bool => $f['fleet_mission'] == 15)) : 0;
        $maxExpeditions = $expeditionTech >= 1 ? 1 + floor($expeditionTech / 3) : 0;
        $maxFleetSlots = 1 + $user[$resource[108]];
        PlanetFields::refresh($planetrow);
        Language::loadAll('fleet', 'insurance');
        $missions = self::missionNames([1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 15]);

        $rows = [];
        foreach ($fleets as $f) {
            $rows[] = self::fleetRow($f, count($rows) + 1, $missions[$f['fleet_mission']] ?? '', ':') + [
                'insured' => (bool) $f['insured'],
                'orders' => $f['fleet_mess'] == 0 ? ['id' => (int) $f['fleet_id'], 'attack' => $f['fleet_mission'] == 1] : false,
            ];
        }
        if (!$planetrow) {
            Page::message($lang['fl_noplanetrow'], $lang['fl_error']);
        }
        $ships = [];
        foreach ($reslist['fleet'] as $i) {
            if ($planetrow[$resource[$i]] > 0) {
                $ships[] = [
                    'id' => $i,
                    'name' => $lang['tech'][$i],
                    'speed' => Navigation::shipSpeed($i, $user),
                    'count' => Format::number($planetrow[$resource[$i]]),
                    'max' => $planetrow[$resource[$i]],
                    'consumption' => Navigation::shipConsumption($i, $user),
                    'capacity' => $pricelist[$i]['capacity'],
                    // Solar satellites cannot fly
                    'satellite' => $i == 212,
                ];
            }
        }
        // Destination given by the galaxy view.
        Page::display(Template::render('fleet', array_replace($lang, [
            'flying' => count($fleets),
            'slots' => $maxFleetSlots,
            'expeditions' => $expeditions,
            'expeditions_max' => $maxExpeditions,
            'fleets' => $rows,
            'no_slot' => $maxFleetSlots == count($fleets),
            'ships' => $ships,
            // Every ship type is listed, even without ships on the planet.
            'have_ships' => $reslist['fleet'] !== [],
            'slot_free' => $maxFleetSlots > count($fleets),
            'galaxy' => isset($_GET['galaxy']) ? intval($_GET['galaxy']) : $planetrow['galaxy'],
            'system' => isset($_GET['system']) ? intval($_GET['system']) : $planetrow['system'],
            'planet' => isset($_GET['planet']) ? intval($_GET['planet']) : $planetrow['planet'],
            'planet_type' => isset($_GET['planettype']) ? intval($_GET['planettype']) : $planetrow['planet_type'],
            'mission' => isset($_GET['target_mission']) ? intval($_GET['target_mission']) : 0,
        ])), $lang['fl_title']);
    }

    /** Step 2: speed and destination of the ships chosen. */
    public function destination(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;
        Language::load('fleet');
        $user = Player::withTechnology($user);
        // Check that all requested units are available.
        $notEnough = false;
        $ships = [];
        $speeds = [];
        $fleetArray = [];
        foreach ($reslist['fleet'] as $i) {
            if ($i > 200 && $i < 300 && $i != 212 && ($_POST["ship$i"] ?? 0) > 0) {
                $speeds[$i] = Navigation::shipSpeed($i, $user);
                if ($_POST["ship$i"] > ($planetrow[$resource[$i] ?? ''] ?? 0)) {
                    $notEnough = true;
                } else {
                    $fleetArray[$i] = $_POST["ship$i"];
                    $ships[] = ['id' => $i, 'consumption' => Navigation::shipConsumption($i, $user), 'speed' => $speeds[$i], 'capacity' => $pricelist[$i]['capacity'], 'count' => $_POST["ship$i"]];
                }
            }
        }
        if ($fleetArray === []) {
            Page::message($lang['fl_unselectall'], $lang['fl_error']);
        }
        // Galaxy shortcuts and the player's other colonies, two per row.
        $shortcuts = [];
        foreach (explode("\r\n", (string) $user['fleet_shortcut']) as $b) {
            if ($b != '') {
                $c = explode(',', $b);
                $shortcuts[] = [
                    'name' => $c[0], 'galaxy' => (int) ($c[1] ?? 0), 'system' => (int) ($c[2] ?? 0), 'planet' => (int) ($c[3] ?? 0), 'type' => (int) ($c[4] ?? 0),
                    // (P)lanet, (D)ebris, Moon (L).
                    'label' => $lang['fl_shrtcup' . ($c[4] ?? '')] ?? '',
                ];
            }
        }
        $colonies = [];
        $planets = PlayerPlanets::sorted($user);
        foreach ($planets as $row) {
            if ($planetrow['galaxy'] != $row['galaxy'] || $planetrow['system'] != $row['system'] || $planetrow['planet'] != $row['planet'] || $planetrow['planet_type'] != $row['planet_type']) {
                $colonies[] = [
                    'name' => $row['name'] . ($row['planet_type'] == 3 ? ' ' . $lang['fl_shrtcup3'] : ''),
                    'galaxy' => $row['galaxy'], 'system' => $row['system'], 'planet' => $row['planet'], 'type' => $row['planet_type'],
                ];
            }
        }
        $t = ($_POST['planet_type'] ?? 0) ?: $planetrow['planet_type'];
        Page::display(Template::render('fleet_destination', array_replace($lang, [
            'not_enough' => $notEnough, 'ships' => $ships, 'speed_min' => min($speeds), 'used_fleet' => JsonArray::encode($fleetArray),
            'this_galaxy' => $planetrow['galaxy'], 'this_system' => $planetrow['system'], 'this_planet' => $planetrow['planet'],
            'this_planet_type' => $planetrow['planet_type'], 'galaxy_end' => intval($_POST['galaxy'] ?? 0),
            'system_end' => intval($_POST['system'] ?? 0), 'planet_end' => intval($_POST['planet'] ?? 0), 'speed_factor' => Navigation::speedFactor(),
            'metal' => floor($planetrow['metal']), 'crystal' => floor($planetrow['crystal']), 'deuterium' => floor($planetrow['deuterium']),
            'galaxy' => ($_POST['galaxy'] ?? 0) ?: $planetrow['galaxy'], 'system' => ($_POST['system'] ?? 0) ?: $planetrow['system'],
            'planet' => ($_POST['planet'] ?? 0) ?: $planetrow['planet'], 'type_planet' => $t == 1, 'type_debris' => $t == 2, 'type_moon' => $t == 3,
            'speeds' => array_map(static fn (int $value): array => ['value' => $value, 'percent' => $value * 10], range(10, 1)),
            'has_shortcuts' => (bool) $user['fleet_shortcut'], 'shortcuts' => self::pairs($shortcuts), 'has_colonies' => count($planets) > 1,
            'colonies' => self::pairs($colonies), 'target_mission' => isset($_POST['target_mission']) ? intval($_POST['target_mission']) : 0,
        ])), $lang['fl_title']);
    }

    /** Step 3: mission, cargo, stay, insurance and commander. */
    public function mission(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;
        Language::load('fleet');
        foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'speed'] as $field) {
            if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
                self::backToFleet();
            }
        }
        if ($_POST['speed'] <= 0) {
            self::backToFleet();
        }
        $user = Player::withTechnology($user);
        $planet = intval($_POST['planet']);
        $destination = Database::fetch(
            'SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ? AND planet_type = ? LIMIT 1',
            'planets', [intval($_POST['galaxy']), intval($_POST['system']), $planet, intval($_POST['planettype'])]
        );
        $used = $destination !== null;
        $missiontype = self::missions(
            $_POST['planettype'],
            static fn (int $ship): bool => ($_POST['ship' . $ship] ?? 0) >= 1,
            static fn (): bool => ($_POST['ship214'] ?? 0) || ($_POST['ship213'] ?? 0),
            $used, $used && $destination['id_owner'] == $user['id']
        );

        $fleetarray = is_string($_POST['usedfleet'] ?? '') ? JsonArray::decode($_POST['usedfleet'] ?? '') : [];
        foreach ($fleetarray as $ship => $count) {
            if (!in_array($ship, $reslist['fleet'], true) || !isset($resource[$ship]) || !is_numeric($count) || $count <= 0) {
                self::backToFleet();
            }
        }
        $mission = $_POST['target_mission'] ?? 0;
        $speedFactor = Navigation::speedFactor();
        $fleetSpeeds = Navigation::fleetSpeeds($fleetarray, $user);
        if (empty($fleetSpeeds)) {
            self::backToFleet();
        }
        $distance = Navigation::distance($_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet']);

        $missions = [];
        foreach ($missiontype as $a => $b) {
            $missions[] = ['index' => count($missions), 'value' => $a, 'label' => $b, 'checked' => $mission == $a];
        }
        $from = $_POST['thisgalaxy'] . ':' . $_POST['thissystem'] . ':' . $_POST['thisplanet'] . ' - ';
        $title = match (true) { $_POST['thisplanettype'] == 1 => $from . $lang['fl_planet'], $_POST['thisplanettype'] == 3 => $from . $lang['fl_moon'], default => '' };
        $ships = [];
        foreach ($fleetarray as $ship => $count) {
            $ships[] = ['id' => $ship, 'count' => $count, 'capacity' => $pricelist[$ship]['capacity'], 'consumption' => Navigation::shipConsumption($ship, $user), 'speed' => Navigation::shipSpeed($ship, $user)];
        }
        $stay = false;
        if ($planet == 16) {
            $stay = ['field' => 'expeditiontime', 'hours' => [1, 2]];
        } elseif (isset($missiontype[5]) && $missiontype[5] != '') {
            $stay = ['field' => 'holdingtime', 'hours' => [0, 1, 2, 4, 8, 16, 32]];
        }
        Page::display(Template::render('fleet_mission', array_replace($lang, [
            'metal' => floor($planetrow['metal']),
            'crystal' => floor($planetrow['crystal']),
            'deuterium' => floor($planetrow['deuterium']),
            'consumption' => Navigation::consumption($fleetarray, $_POST['speed'], $distance, $user),
            'distance' => $distance,
            'this_galaxy' => $_POST['thisgalaxy'],
            'this_system' => $_POST['thissystem'],
            'this_planet' => $_POST['thisplanet'],
            'galaxy' => $_POST['galaxy'],
            'system' => $_POST['system'],
            'planet' => $_POST['planet'],
            'this_planet_type' => $_POST['thisplanettype'] ?? '',
            'planet_type' => $_POST['planettype'],
            'speed' => $_POST['speed'],
            // Read by scripts/fleets.js to compute the cargo left (maxResource, calculateTransportCapacity).
            'speed_factor' => $speedFactor,
            'used_fleet' => $_POST['usedfleet'] ?? '',
            'ships' => $ships,
            'title' => $title,
            'expedition' => $missiontype !== [] && $planet == 16,
            'expedition_label' => $lang['type_mission'][15],
            'missions' => $missions,
            'extra_colonizers' => isset($missiontype[7]) && ($fleetarray[208] ?? 0) > 1,
            'stay' => $stay,
            'insurance' => $planet != MAX_PLANET_IN_SYSTEM + 1 && Features::enabled('insurance') ? self::insurance($user, $fleetarray, (int) ($destination['id_owner'] ?? 0)) : false,
            'commanders' => Features::enabled('commanders') ? self::commanders((int) $user['id']) : false,
        ])), $lang['fl_title']);
    }

    /** Step 4: every check, then the departure (fleet, cargo, fuel, insurance, commander). */
    public function send(): void
    {
        global $user, $planetrow, $lang, $game_config, $resource, $pricelist, $reslist;
        $user = Player::withTechnology($user);
        Language::loadAll('fleet', 'commanders');
        Csrf::requirePost();
        foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'thisplanettype', 'speed', 'mission'] as $field) {
            // Whole numbers only: "1.5" or "1e1" would pass is_numeric() but not intval().
            if (!isset($_POST[$field]) || filter_var($_POST[$field], FILTER_VALIDATE_INT) === false) {
                self::backToFleet();
            }
        }
        if ($_POST['speed'] <= 0) {
            self::backToFleet();
        }
        $current = $planetrow;
        $target = Database::fetch('SELECT id_owner, ally_deposit FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$_POST['galaxy'], $_POST['system'], $_POST['planet'], $_POST['planettype']]);
        if ($current === null) {
            self::backToFleet();
        }
        $targetOwner = $target['id_owner'] ?? '';
        $protectionTime = $game_config['noobprotectiontime'] < 1 ? 9999999999999999 : $game_config['noobprotectiontime'];
        $alert = static function (string $key): never {
            global $lang;
            Page::alert($lang[$key], $lang['fl_error']);
        };

        $fleetarray = is_string($_POST['usedfleet'] ?? '') ? JsonArray::decode($_POST['usedfleet'] ?? '') : [];
        if ($fleetarray === []) {
            $alert('fl_fleet_err');
        }
        // Verify that the planet has enough ships.
        foreach ($fleetarray as $ship => $count) {
            if (!in_array($ship, $reslist['fleet'], true) || !isset($resource[$ship], $current[$resource[$ship]]) || filter_var($count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false || $count > $current[$resource[$ship]]) {
                $alert('fl_fleet_err');
            }
        }
        [$galaxy, $system, $planet, $planettype] = [intval($_POST['galaxy']), intval($_POST['system']), intval($_POST['planet']), intval($_POST['planettype'])];
        $fleetmission = filter_var($_POST['mission'], FILTER_VALIDATE_INT);
        if (!in_array($fleetmission, [1, 2, 3, 4, 5, 6, 7, 8, 9, 15], true)) {
            \Xmke\Xnova\Http\Request::abort(400);
        }
        if ($planettype != 1 && $planettype != 2 && $planettype != 3) {
            $alert('fl_fleet_err_pl');
        }
        $select = $fleetmission == 8 ? Database::fetch('SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ?', 'planets', [$galaxy, $system, $planet]) : $target;
        if ($current['galaxy'] == $galaxy && $current['system'] == $system && $current['planet'] == $planet && $current['planet_type'] == $planettype) {
            $alert('fl_ownpl_err');
        }
        // Check whether the galaxy record exists.
        if ($_POST['mission'] != 15 && !isset($select) && $fleetmission != 7) {
            $alert('fl_unknow_target');
        }
        $selectOwner = $select['id_owner'] ?? null;
        $yourPlanet = $selectOwner !== null && $selectOwner == $user['id'];
        $usedPlanet = $yourPlanet || !empty($selectOwner);
        // Missions available for the target planet.
        if ($fleetmission == 15) {
            $missiontype = [15 => $lang['type_mission'][15]];
        } else {
            $has = static fn (int $ship): bool => ($fleetarray[$ship] ?? 0) >= 1;
            $missiontype = self::missions($_POST['planettype'], $has, static fn (): bool => $has(214) || $has(213), $usedPlanet, $yourPlanet);
        }
        if (empty($missiontype[$fleetmission])) {
            $alert('fl_bad_mission');
        }
        PlanetFields::refresh($current);
        // Newbie protection and vacation mode apply to every occupied target.
        $targetUser = null;
        if ($usedPlanet) {
            $targetUser = $yourPlanet ? $user : Database::fetch('SELECT id, vacation_mode, ally_id FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$targetOwner]);
        }
        if ($targetUser !== null && !$yourPlanet) {
            $points = Database::query('SELECT id_owner, total_points FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = 1 AND `stat_code` = 1 AND `id_owner` IN (?, ?);', 'statpoints', [$user['id'], $targetUser['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
            $myLevel = (float) ($points[$user['id']] ?? 0);
            $hisLevel = (float) ($points[$targetUser['id']] ?? 0);
            $multi = $game_config['noobprotectionmulti'];
            if ($game_config['noobprotection'] == 1 && in_array($fleetmission, [1, 5, 6], true) && (
                ($myLevel > $hisLevel * $multi && $hisLevel <= $protectionTime) || ($myLevel * $multi < $hisLevel && $myLevel <= $protectionTime))) {
                Page::alert($lang['fl_noob_mess_n'], $lang['fl_noob_title'], 'lime');
            }
            if ($targetUser['vacation_mode'] && $fleetmission != 8) {
                Page::alert($lang['fl_vacation_pla'], $lang['fl_vacation_ttl'], 'lime');
            }
        }
        $cumulatedResources = 0;
        foreach (['resource1', 'resource2', 'resource3'] as $field) {
            $cumulatedResources += isset($_POST[$field]) && is_numeric($_POST[$field]) ? $_POST[$field] : 0;
        }
        if ($cumulatedResources < 1 and $_POST['mission'] == 3) {
            Page::alert($lang['fl_noenoughtgoods'], $lang['type_mission'][3], 'lime');
        }
        if ($_POST['mission'] != 15) {
            $mission = $_POST['mission'];
            $checks = [
                'fl_bad_planet01' => isset($target) && $targetOwner == '' && $mission < 7,
                'fl_bad_planet02' => isset($target) && $targetOwner != '' && $mission == 7,
                'fl_dont_stay_here' => isset($targetUser) && $targetUser['ally_id'] != $user['ally_id'] && $mission == 4,
                'fl_no_allydeposit' => isset($target) && $target['ally_deposit'] < 1 && $targetOwner != $user['id'] && $mission == 5,
                'fl_no_self_attack' => isset($target) && $targetOwner == $current['id_owner'] && $mission == 1,
                'fl_no_self_spy' => isset($target) && $targetOwner == $current['id_owner'] && $mission == 6,
                'fl_only_stay_at_home' => isset($target) && $targetOwner != $current['id_owner'] && $mission == 4,
            ];
            foreach ($checks as $key => $failed) {
                if ($failed) {
                    $alert($key);
                }
            }
        }
        $speed = filter_var($_POST['speed'], FILTER_VALIDATE_INT);
        $maxFleetSpeed = min(Navigation::fleetSpeeds($fleetarray, $user));
        $speedFactor = Navigation::speedFactor();
        if (!in_array($speed, range(10, 1), true)) {
            $alert('fl_cheat_speed');
        }
        if (!$_POST['planettype']) {
            $alert('fl_no_planet_type');
        }
        // Check that the destination is within the bounds of the universe.
        $errorlist = '';
        foreach (['galaxy' => [MAX_GALAXY_IN_WORLD, 'fl_limit_galaxy'], 'system' => [MAX_SYSTEM_IN_GALAXY, 'fl_limit_system'], 'planet' => [MAX_PLANET_IN_SYSTEM + 1, 'fl_limit_planet']] as $field => [$max, $key]) {
            if (!$_POST[$field] || !is_numeric($_POST[$field]) || $_POST[$field] > $max || $_POST[$field] < 1) {
                $errorlist .= $lang[$key];
            }
        }
        // Position MAX+1 is the expedition slot: nothing else may go there (no colony).
        if (($fleetmission === 15) !== ($planet === MAX_PLANET_IN_SYSTEM + 1)) {
            \Xmke\Xnova\Http\Request::abort(400);
        }
        if ($errorlist !== '') {
            Page::alert($errorlist, $lang['fl_error'], 'red', 'list');
        }
        // The fleet must leave from the current planet
        if ($_POST['thisgalaxy'] != $current['galaxy'] || $_POST['thissystem'] != $current['system'] || $_POST['thisplanet'] != $current['planet'] || $_POST['thisplanettype'] != $current['planet_type']) {
            $alert('fl_cheat_origine');
        }
        // Fleet commander: faster fleet, less fuel (the fuel is that of the fleet without him).
        $commander = null;
        $commanderId = filter_var($_POST['commander'] ?? 0, FILTER_VALIDATE_INT);
        if ($commanderId !== false && $commanderId > 0 && Features::enabled('commanders')) {
            FleetCommanders::refresh((int) $user['id']);
            $commander = FleetCommanders::findIdle((int) $user['id'], $commanderId);
            if ($commander === null) {
                Language::load('commanders');
                $alert('cmd_result_commander');
            }
        }
        $commanderBonus = FleetCommanders::bonus($commander);
        $distance = Navigation::distance($_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet']);
        $maxFleetSpeed = $maxFleetSpeed * (1 + $commanderBonus['speed']);
        $duration = Navigation::duration($speed, $maxFleetSpeed, $distance, $speedFactor);
        $consumption = max(1, (int) ceil(Navigation::consumption($fleetarray, $speed, $distance, $user) * (1 - $commanderBonus['fuel'])));

        $startTime = $duration + time();
        $hours = 0;
        if ($fleetmission === 15 || $fleetmission === 5) {
            $hours = filter_var($_POST[$fleetmission === 15 ? 'expeditiontime' : 'holdingtime'] ?? 0, FILTER_VALIDATE_INT);
            if (!in_array($hours, $fleetmission === 15 ? [1, 2] : [0, 1, 2, 4, 8, 16, 32], true)) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
        }
        $stayTime = $hours > 0 ? $startTime + $hours * 3600 : 0;
        $endTime = $hours * 3600 + (2 * $duration) + time();

        $fleetStorage = 0;
        foreach ($fleetarray as $ship => $count) {
            $fleetStorage += $pricelist[$ship]['capacity'] * $count;
        }
        $fleetStorage -= $consumption;
        $cargo = [];
        foreach (['resource1', 'resource2', 'resource3'] as $field) {
            $value = $_POST[$field] ?? '';
            $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($count === false) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            $cargo[] = $count;
        }
        [$transMetal, $transCrystal, $transDeuterium] = $cargo;
        $stockDeuterium = $current['deuterium'] - $consumption;
        if (!($current['metal'] >= $transMetal && $current['crystal'] >= $transCrystal && $stockDeuterium >= $transDeuterium)) {
            Page::alert($lang['fl_noresources'] . Format::number($consumption), $lang['fl_error']);
        }
        if (array_sum($cargo) > $fleetStorage) {
            Page::alert($lang['fl_nostoragespa'] . Format::number(array_sum($cargo) - $fleetStorage), $lang['fl_error']);
        }
        // Insurance: the premium is debited with the fleet (expeditions do not fight).
        $quote = null;
        if (($_POST['insure'] ?? '') === '1' && $fleetmission !== 15 && Features::enabled('insurance')) {
            Language::load('insurance');
            $quote = FleetInsurance::quote((int) $user['id'], $fleetarray, (int) $targetOwner, time());
            $premium = $quote['premium'];
            if ($current['metal'] < $transMetal + $premium['metal'] || $current['crystal'] < $transCrystal + $premium['crystal'] || $stockDeuterium < $transDeuterium + $premium['deuterium']) {
                $alert('ins_no_funds');
            }
        }
        $userId = (int) $user['id'];
        $planetId = (int) $current['id'];
        $dismantle = $fleetmission === 7 && ($fleetarray[208] ?? 0) > 1 && ($_POST['dismantle'] ?? '') === '1';
        $onLaunched = static fn (int $fleetId): bool =>
            (!$dismantle || Database::query(
                'UPDATE {{table}} SET fleet_dismantle = 1 WHERE universe_id = {{universe}} AND fleet_id = ? AND fleet_owner = ?',
                'fleets', [$fleetId, $userId]
            )->rowCount() === 1)
                && ($quote === null || FleetInsurance::subscribe($fleetId, $userId, $planetId, $quote, time()))
                && ($commander === null || FleetCommanders::assign((int) $commander['id'], $userId, $fleetId));
        // Create the fleet record and debit the origin planet atomically
        $launched = FleetDeparture::launch($userId, $current, $fleetarray, [$galaxy, $system, $planet, $planettype], $fleetmission,
            [(int) $startTime, (int) $endTime, (int) $stayTime, time()], $cargo, (int) $consumption, (int) $targetOwner, $onLaunched);
        if (!$launched) {
            Page::message($lang['fl_fleet_err'], $lang['fl_error']);
        }

        $page = Template::render('fleet_send', array_replace($lang, [
            'mission' => $lang['type_mission'][$fleetmission], 'distance' => Format::number($distance), 'speed' => Format::number($maxFleetSpeed),
            'consumption' => Format::number($consumption), 'commander' => $commander['name'] ?? false,
            'insurance' => $quote === null ? false : Language::format($lang['ins_paid'], [
                'metal' => Format::number($quote['premium']['metal']),
                'crystal' => Format::number($quote['premium']['crystal']),
                'deuterium' => Format::number($quote['premium']['deuterium']),
            ]),
            'from' => $_POST['thisgalaxy'] . ':' . $_POST['thissystem'] . ':' . $_POST['thisplanet'],
            'to' => $_POST['galaxy'] . ':' . $_POST['system'] . ':' . $_POST['planet'], 'start_time' => date('M D d H:i:s', $startTime),
            'end_time' => date('M D d H:i:s', $endTime), 'ships' => self::shipList($fleetarray),
        ]));
        $planetrow = array_replace($current, Database::fetch(
            'SELECT metal, crystal, deuterium FROM {{table}} WHERE universe_id = {{universe}} AND id = ?',
            'planets', [$current['id']]
        ) ?? []);
        Page::display($page, $lang['fl_title']);
    }

    /** Alliance attack group created from an attack in flight, with the fleet page. */
    public function group(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;
        Language::load('fleet');
        Csrf::requirePost();
        $user = Player::withTechnology($user);
        $fleetid = filter_var($_POST['fleetid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$fleetid) {
            \Xmke\Xnova\Http\Request::abort(400);
        }
        $group = Database::transaction(static function () use ($fleetid, $user): ?array {
            $fleet = Database::fetch(
                'SELECT fleet_group, fleet_start_time, fleet_start_galaxy, fleet_start_system, fleet_start_planet
             FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? AND fleet_owner = ? AND fleet_mission = 1
             AND fleet_mess = 0 AND fleet_start_time > ? AND fleet_end_time > ? FOR UPDATE',
                'fleets', [$fleetid, $user['id'], time(), time()]
            );
            if ($fleet === null) {
                return null;
            }
            if ((int) $fleet['fleet_group'] !== 0) {
                return Database::fetch('SELECT id, name FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'fleet_groups', [$fleet['fleet_group']]);
            }
            $name = 'KV' . random_int(100000, 999999999);
            Database::query(
                'INSERT INTO {{table}} (universe_id, name, participants, fleets, arrival_time, galaxy, `system`, planet, invited)
             VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?)',
                'fleet_groups', [$name, $user['id'], $fleetid, $fleet['fleet_start_time'], $fleet['fleet_start_galaxy'], $fleet['fleet_start_system'], $fleet['fleet_start_planet'], $user['id']]
            );
            $id = Database::fetch('SELECT LAST_INSERT_ID() AS id', '')['id'];
            Database::query('UPDATE {{table}} SET fleet_group = ? WHERE universe_id = {{universe}} AND fleet_id = ? AND fleet_owner = ?', 'fleets', [$id, $fleetid, $user['id']]);
            return ['id' => $id, 'name' => $name];
        });
        if ($group === null) {
            \Xmke\Xnova\Http\Request::abort(403);
        }
        $missions = [1 => 'Attaquer', 2 => 'Zerst&ouml;ren', 3 => 'Transporter', 4 => 'Stationner', 5 => 'Halten', 6 => 'Espionner', 7 => 'Coloniser', 8 => 'Recycler', 9 => 'Coloniser'];
        $slots = '' . ++$user[$resource[108]];
        $fleets = [];
        foreach (Database::fetchAll(
            'SELECT ' . self::FLIGHT_FIELDS . ' FROM {{table}}fleets AS f WHERE f.universe_id = {{universe}} AND f.fleet_owner = ?',
            '', [$user['id']]
        ) as $f) {
            $fleets[] = self::fleetRow($f, count($fleets) + 1, $missions[$f['fleet_mission']] ?? '', ': ') + ['recall' => $f['fleet_mess'] == 0 ? ['id' => (int) $f['fleet_id']] : false];
        }
        $fleetCount = count($fleets);
        if (!$planetrow) {
            Page::message($lang['fl_error'], $lang['fl_error']);
        }
        $ships = [];
        // Speeds with the drive technologies: [drive, bonus per level].
        $drives = [202 => 'combustion_tech', 203 => 'combustion_tech', 204 => 'combustion_tech', 209 => 'combustion_tech', 210 => 'combustion_tech',
            205 => 'impulse_motor_tech', 206 => 'impulse_motor_tech', 208 => 'impulse_motor_tech', 211 => 'impulse_motor_tech',
            207 => 'hyperspace_motor_tech', 213 => 'hyperspace_motor_tech', 214 => 'hyperspace_motor_tech', 215 => 'hyperspace_motor_tech', 216 => 'hyperspace_motor_tech'];
        $bonus = ['combustion_tech' => 0.1, 'impulse_motor_tech' => 0.2, 'hyperspace_motor_tech' => 0.3];
        foreach ($reslist['fleet'] as $i) {
            if ($planetrow[$resource[$i]] > 0) {
                if (isset($drives[$i])) {
                    $pricelist[$i]['speed'] = $pricelist[$i]['speed'] + (($pricelist[$i]['speed'] * $user[$drives[$i]]) * $bonus[$drives[$i]]);
                }
                $ships[] = [
                    'id' => $i, 'name' => $lang['tech'][$i], 'speed' => $pricelist[$i]['speed'], 'count' => Format::number($planetrow[$resource[$i]]),
                    'max' => $planetrow[$resource[$i]], 'consumption' => $pricelist[$i]['consumption'], 'capacity' => $pricelist[$i]['capacity'],
                    'satellite' => $i == 212,
                ];
            }
        }
        Page::display(Template::render('fleet_group', array_replace($lang, [
            'slots' => $slots, 'fleets' => $fleets, 'no_slot' => $slots == $fleetCount, 'group' => $group['name'], 'fleet_id' => $fleetid,
            'ships' => $ships, 'have_ships' => $ships !== [], 'slot_free' => $slots != $fleetCount, 'galaxy' => intval($_GET['galaxy'] ?? 0),
            'system' => intval($_GET['system'] ?? 0), 'planet' => intval($_GET['planet'] ?? 0), 'planet_type' => intval($_GET['planettype'] ?? 0),
            'target_mission' => intval($_GET['target_mission'] ?? 0),
        ])), 'Flotten');
    }

    /** Names of the missions with these numbers. */
    public static function missionNames(array $missions): array
    {
        global $lang;
        $names = [];
        foreach ($missions as $mission) {
            $names[$mission] = $lang['type_mission'][$mission];
        }
        return $names;
    }

    /** Names and numbers of the ships of a fleet, for the confirmation tables. */
    public static function shipList(array $fleet): array
    {
        global $lang;
        $ships = [];
        foreach ($fleet as $ship => $count) {
            $ships[] = ['name' => $lang['tech'][$ship], 'count' => Format::number($count)];
        }
        return $ships;
    }

    private static function backToFleet(): never
    {
        header('Location: index.php?page=fleet');
        exit;
    }

    /**
     * Missions possible towards a planet (type 1), a debris field (2) or a moon (3).
     * $has(ship): whether ships of this type are sent; $destroyers(): whether the fleet can destroy a moon.
     */
    private static function missions($planetType, callable $has, callable $destroyers, bool $used, bool $yours): array
    {
        global $lang;
        $names = $lang['type_mission'];
        $missions = [];
        if ($planetType == '2') {
            if ($has(209)) {
                $missions = [8 => $names[8]];
            }
        } elseif ($planetType == '1' || $planetType == '3') {
            if ($has(208) && !$used) {
                $missions = [7 => $names[7]];
            } elseif ($has(210) && !$yours) {
                $missions = [6 => $names[6]];
            }
            if (array_filter(self::COMBAT_SHIPS, $has) !== []) {
                if (!$yours) {
                    $missions[1] = $names[1];
                    $missions[5] = $names[5];
                }
                $missions[3] = $names[3];
            }
        } elseif ($has(209) || $has(208)) {
            $missions[3] = $names[3];
        }
        if ($yours) {
            $missions[4] = $names[4];
        }
        if ($planetType == 3 && $destroyers() && !$yours && $used) {
            $missions[2] = $names[2];
        }
        if ($planetType == 3 && ($has(214) || $has(216)) && !$yours && $used) {
            $missions[9] = $names[9];
        }
        return $missions;
    }

    /** Row of a fleet in flight ($separator between a ship name and its number). */
    private static function fleetRow(array $f, int $index, string $mission, string $separator): array
    {
        global $lang;
        // Ships of the fleet (title of the ship count).
        $details = '';
        $e = 0;
        foreach (explode(';', $f['fleet_array']) as $b) {
            if ($b != '') {
                $a = explode(',', $b);
                $details .= $lang['tech'][$a[0]] . $separator . $a[1] . "\n" . (++$e > 1 ? "\t" : '');
            }
        }
        return [
            'index' => $index, 'mission' => $mission, 'returning' => ($f['fleet_start_time'] + 1) == $f['fleet_end_time'], 'ships' => $details,
            'amount' => Format::number($f['fleet_amount']),
            'start' => $f['fleet_start_galaxy'] . ':' . $f['fleet_start_system'] . ':' . $f['fleet_start_planet'],
            'start_time' => date('d. M Y H:i:s', $f['fleet_start_time']),
            'end' => $f['fleet_end_galaxy'] . ':' . $f['fleet_end_system'] . ':' . $f['fleet_end_planet'],
            'end_time' => date('d. M Y H:i:s', $f['fleet_end_time']), 'back_in' => Format::duration(floor($f['fleet_end_time'] + 1 - time())),
        ];
    }

    /** Cells two by two (the last row padded). */
    private static function pairs(array $cells): array
    {
        return array_map(static fn (array $pair): array => ['cells' => $pair, 'pad' => count($pair) === 1], array_chunk($cells, 2));
    }

    /** Choice of the commander leading the fleet (idle commanders only). */
    private static function commanders(int $userId): array|false
    {
        global $lang;
        Language::load('commanders');
        FleetCommanders::refresh($userId);
        $idle = FleetCommanders::idle($userId);
        if ($idle === []) {
            return false;
        }
        $list = [];
        foreach ($idle as $commander) {
            $bonus = FleetCommanders::bonus($commander);
            $list[] = [
                'id' => (int) $commander['id'], 'name' => $commander['name'],
                'details' => Language::format($lang['cmd_option'], [
                    'level' => FleetCommanders::level((int) $commander['xp']),
                    'attack' => round($bonus['attack'] * 100),
                    'speed' => round($bonus['speed'] * 100),
                    'fuel' => round($bonus['fuel'] * 100),
                ]),
            ];
        }
        return ['list' => $list] + $lang;
    }

    /** Insurance offer of the fleet (premium quoted for this target, charged at departure). */
    private static function insurance(array $user, array $fleet, int $targetOwner): array
    {
        global $lang;
        Language::load('insurance');
        $quote = FleetInsurance::quote((int) $user['id'], $fleet, $targetOwner, time());
        $premium = $quote['premium'];
        return [
            'ins_title' => $lang['ins_title'], 'subscribe' => Language::format($lang['ins_subscribe'], ['coverage' => FleetInsurance::coverage()]),
            'premium' => Language::format($lang['ins_premium'], [
                'rate' => FleetInsurance::formatRate($quote['rate']),
                'metal' => Format::number($premium['metal']),
                'crystal' => Format::number($premium['crystal']),
                'deuterium' => Format::number($premium['deuterium']),
            ]),
            'factors' => Language::format($lang['ins_factors'], [
                'history' => number_format($quote['history'], 2, ',', ''),
                'target' => number_format($quote['target'], 2, ',', ''),
            ]),
        ];
    }
}
