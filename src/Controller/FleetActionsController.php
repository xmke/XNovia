<?php

// Fleet orders outside the four dispatch steps: galaxy view sending, recall, shortcuts, recyclers.
// Values come from requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\FleetDeparture;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class FleetActionsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        $this->shortcuts();
    }

    /** Probes and recyclers sent from the galaxy view. Answer: "code;message|fleets probes recyclers missiles". */
    public function galaxySending(): never
    {
        global $user, $planetrow, $lang, $game_config, $resource, $reslist;
        Language::loadAll('galaxy', 'fleet');
        Csrf::requirePost();
        foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'thisplanettype', 'mission'] as $field) {
            if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
        }
        $user = Player::withTechnology($user);
        $fleetArray = [];
        foreach ($reslist['fleet'] as $ship) {
            if ($ship > 200 && $ship < 300 && isset($resource[$ship]) && filter_var($_POST['ship' . $ship] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                // More ships asked than the planet has: all of them.
                if ($_POST['ship' . $ship] <= $planetrow[$resource[$ship]]) {
                    $fleetArray[$ship] = $_POST['ship' . $ship];
                } elseif ($planetrow[$resource[$ship]] >= 1) {
                    $fleetArray[$ship] = $planetrow[$resource[$ship]];
                }
            }
        }
        $flying = Database::fetch('SELECT COUNT(fleet_id) AS `Quantity` FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_owner` = ?;', 'fleets', [$user['id']])['Quantity'];
        $reply = static function (string $code, string $message) use (&$flying, $planetrow): never {
            die($code . ';' . $message . '|' . $flying . ' ' . $planetrow['spy_probe'] . ' ' . $planetrow['recycler'] . ' ' . $planetrow['interplanetary_missile']);
        };
        // Bounds of this universe (Lobby\UniverseSettings::defineSize()).
        if (intval($_POST['galaxy']) > MAX_GALAXY_IN_WORLD || intval($_POST['galaxy']) < 1 || intval($_POST['system']) > MAX_SYSTEM_IN_GALAXY || intval($_POST['system']) < 1 || intval($_POST['planet']) > MAX_PLANET_IN_SYSTEM || intval($_POST['planet']) < 1) {
            $reply('602', $lang['gs_c602']);
        }
        if ($fleetArray === []) {
            $reply('618', $lang['gs_c618']);
        }
        $targetOwner = Database::fetch('SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy=? AND `system`=? AND planet=? AND planet_type=?', 'planets', [$_POST['galaxy'], $_POST['system'], $_POST['planet'], $_POST['planettype']])['id_owner'] ?? '';
        $targetUser = $targetOwner === '' ? $user : (Database::fetch('SELECT id, vacation_mode FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$targetOwner]) ?? $user);
        $points = static fn ($id) => Database::fetch("SELECT total_points FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = '1' AND `stat_code` = '1' AND `id_owner` = ?;", 'statpoints', [$id])['total_points'] ?? 0;
        $currentPoints = $points($user['id']);
        $targetPoints = $points($targetUser['id']);
        $protectionTime = $game_config['noobprotectiontime'] < 1 ? 9999999999999999 : $game_config['noobprotectiontime'];
        $multi = $game_config['noobprotectionmulti'];
        $mission = $_POST['mission'];
        $spyOnPlayer = $targetOwner != '' && $mission == 6 && $game_config['noobprotection'] == 1;
        // At least one fleet slot must be free
        if (($user[$resource[108]] + 1) <= $flying) {
            $reply('612', $lang['gs_c612']);
        }
        // Only espionage and recycling missions.
        // Espionage with probes of a planet or moon, recycling with recyclers of a debris field.
        if (!($mission == 6 && isset($fleetArray[210]) && in_array((int) $_POST['planettype'], [1, 3], true))
            && !($mission == 8 && isset($fleetArray[209]) && (int) $_POST['planettype'] === 2)) {
            $reply('618', $lang['gs_c618']);
        }
        foreach ($fleetArray as $ship => $count) {
            if ($count > $planetrow[$resource[$ship]]) {
                $reply('611', $lang['gs_c611']);
            }
        }
        if ($targetUser['vacation_mode'] && $mission != 8) {
            $reply('605', $lang['gs_c605']);
        }
        if ($spyOnPlayer && $currentPoints > $targetPoints * $multi && $targetPoints <= $protectionTime) {
            $reply('603', $lang['gs_c603']);
        }
        if ($spyOnPlayer && $targetPoints > $currentPoints * $multi && $currentPoints <= $protectionTime) {
            $reply('604', $lang['gs_c604']);
        }
        if ($targetOwner == '' && $mission != 8) {
            $reply('601', $lang['gs_c601']);
        }
        if (($targetOwner == $planetrow['id_owner'] && $mission == 6)
            || $_POST['thisgalaxy'] != $planetrow['galaxy'] || $_POST['thissystem'] != $planetrow['system'] || $_POST['thisplanet'] != $planetrow['planet'] || $_POST['thisplanettype'] != $planetrow['planet_type']) {
            $reply('618', $lang['gs_c618']);
        }

        $distance = Navigation::distance($_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet']);
        $duration = Navigation::duration(10, min(Navigation::fleetSpeeds($fleetArray, $user)), $distance, Navigation::speedFactor());
        $consumption = Navigation::consumption($fleetArray, 10, $distance, $user);
        $launched = FleetDeparture::launch((int) $user['id'], $planetrow, $fleetArray,
            [(int) $_POST['galaxy'], (int) $_POST['system'], (int) $_POST['planet'], (int) $_POST['planettype']],
            (int) $mission, [(int) ($duration + time()), (int) (($duration * 2) + time()), 0, time()], [0, 0, 0], (int) $consumption, (int) $targetOwner);
        if (!$launched) {
            $reply('618', $lang['gs_c618']);
        }
        $flying++;
        $reply('600', $lang['gs_sending'] . ' ' . array_sum($fleetArray) . ' ' . $lang['tech'][array_key_last($fleetArray)] . ' ' . $lang['gs_to'] . ' ' . $_POST['galaxy'] . ':' . $_POST['system'] . ':' . $_POST['planet'] . '...');
    }

    /** Recall of an outbound fleet. */
    public function recall(): never
    {
        global $user, $lang;
        Language::load('fleet');
        Csrf::requirePost();
        [$title, $color, $message] = [$lang['fl_error'], 'red', $lang['fl_notback']];
        if (is_numeric($_POST['fleetid'] ?? null)) {
            $fleetid = intval($_POST['fleetid']);
            $fleet = Database::fetch('SELECT fleet_owner, fleet_mess, fleet_end_stay, fleet_start_time, start_time FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$fleetid]);
            if ($fleet === null || $fleet['fleet_owner'] != $user['id']) {
                $message = $lang['fl_onlyyours'];
            } elseif ($fleet['fleet_mess'] == 0) {
                // Holding at the target: the way back takes as long as the outbound leg; otherwise the time flown.
                $flyingTime = $fleet['fleet_end_stay'] != 0 && $fleet['fleet_start_time'] < time() ? $fleet['fleet_start_time'] - $fleet['start_time'] : time() - $fleet['start_time'];
                // Only an outbound fleet of the player: the mission may have been processed meanwhile.
                $recalled = Database::query("UPDATE {{table}} SET `fleet_start_time` = ?, `fleet_end_stay` = '0', `fleet_end_time` = ?, `fleet_target_owner` = ?, `fleet_mess` = '1' WHERE universe_id = {{universe}} AND `fleet_id` = ? AND `fleet_owner` = ? AND `fleet_mess` = 0;", 'fleets', [time() - 1, $flyingTime + time() + 1, $user['id'], $fleetid, $user['id']]);
                if ($recalled->rowCount() === 1) {
                    [$title, $color, $message] = [$lang['fl_sback'], 'lime', $lang['fl_isback']];
                }
            }
        }
        Page::alert($message, $title, $color, 'plain');
    }

    /** Shortcuts of $user['fleet_shortcut'], one per line: name,galaxy,system,planet,type (add, edit, remove). */
    public function shortcuts(): never
    {
        global $user, $lang;
        Language::load('fleet');
        $a = filter_var($_GET['a'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $save = static function (array $shortcuts, string $text, string $title) use (&$user): never {
            global $lang;
            $user['fleet_shortcut'] = implode("\r\n", $shortcuts);
            Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE universe_id = {{universe}} AND id=?', 'users', [$user['fleet_shortcut'], $user['id']]);
            Page::message($lang[$text], $lang[$title]);
        };
        $typed = static fn (): array => [intval($_POST['g'] ?? 0), intval($_POST['s'] ?? 0), intval($_POST['p'] ?? 0), intval($_POST['t'] ?? 0)];
        if (isset($_GET['mode'])) {
            if ($_POST) {
                $name = ($_POST['n'] ?? '') == '' ? 'Unbenannt' : $_POST['n'];
                $save([$user['fleet_shortcut'] . implode(',', [strip_tags($name), ...$typed()]) . "\r\n"], 'shortcut_saved', 'shortcut_save');
            }
            $data = ['form' => ['edit' => false, 'name' => '', 'galaxy' => '', 'system' => '', 'planet' => '', 'type_planet' => true, 'type_debris' => false, 'type_moon' => false]];
        } elseif (isset($_GET['a'])) {
            $shortcuts = explode("\r\n", $user['fleet_shortcut'] ?? '');
            if ($a === false || empty($shortcuts[$a]) || count(explode(',', $shortcuts[$a])) < 5) {
                \Xmke\Xnova\Http\Request::abort(404);
            }
            if ($_POST) {
                if (!empty($_POST['delete'])) {
                    unset($shortcuts[$a]);
                    $save($shortcuts, 'shortcut_deleted', 'shortcut_delete');
                }
                $shortcuts[$a] = implode(',', array_replace(explode(',', $shortcuts[$a]), [strip_tags($_POST['n'] ?? ''), ...$typed()]));
                $save($shortcuts, 'shortcut_edited', 'shortcut_edit');
            }
            if (!$user['fleet_shortcut']) {
                Page::message($lang['shortcut_saved'], $lang['shortcut_save']);
            }
            $c = explode(',', $shortcuts[$a]);
            $data = ['form' => ['edit' => true, 'index' => (int) $a, 'name' => $c[0], 'galaxy' => (int) $c[1], 'system' => (int) $c[2], 'planet' => (int) $c[3], 'type_planet' => $c[4] == 1, 'type_debris' => $c[4] == 2, 'type_moon' => $c[4] == 3]];
        } else {
            $cells = [];
            foreach (explode("\r\n", (string) $user['fleet_shortcut']) as $b) {
                $c = explode(',', $b);
                if ($b != '' && count($c) >= 5) {
                    // Moon and debris field destinations.
                    $cells[] = ['index' => count($cells), 'name' => $c[0], 'galaxy' => (int) $c[1], 'system' => (int) $c[2], 'planet' => (int) $c[3], 'suffix' => $c[4] == 2 ? ' (E)' : ($c[4] == 3 ? ' (L)' : '')];
                }
            }
            $rows = array_map(static fn (array $pair): array => ['cells' => $pair, 'pad' => count($pair) === 1], array_chunk($cells, 2));
            $data = ['list' => ['has_shortcuts' => (bool) $user['fleet_shortcut'], 'rows' => $rows]];
        }
        Page::display(Template::render('fleetshortcut', $lang + $data), 'Shortcutmanager');
    }

    /** Recyclers sent from the galaxy view to a debris field, as many as it needs. */
    public function recyclers(): never
    {
        global $user, $planetrow, $lang, $resource, $pricelist;
        Language::load('fleet');
        Csrf::requirePost();
        [$galaxy, $system, $planet] = [(int) ($_POST['g'] ?? 0), (int) ($_POST['s'] ?? 0), (int) ($_POST['p'] ?? 0)];
        if ((int) ($_POST['mode'] ?? 0) !== 8 || (int) ($_POST['t'] ?? 0) !== 2 || min($galaxy, $system, $planet) < 1
            || $galaxy > MAX_GALAXY_IN_WORLD || $system > MAX_SYSTEM_IN_GALAXY || $planet > MAX_PLANET_IN_SYSTEM) {
            header('Location: index.php?page=fleet');
            exit;
        }
        $debris = Database::fetch('SELECT metal, crystal FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', 'galaxy', [$galaxy, $system, $planet]);
        $needed = floor((($debris['metal'] ?? 0) + ($debris['crystal'] ?? 0)) / ($pricelist[209]['capacity'])) + 1;
        $user = Player::withTechnology($user);
        $speed = $pricelist[209]['speed'] + (($pricelist[209]['speed'] * $user['combustion_tech']) * 0.1);
        $fleetArray = [209 => (int) ($planetrow[$resource[209]] > $needed ? $needed : $planetrow[$resource[209]])];

        $distance = Navigation::distance($planetrow['galaxy'], $galaxy, $planetrow['system'], $system, $planetrow['planet'], $planet);
        $speedFactor = Navigation::speedFactor();
        $duration = Navigation::duration(10, $speed, $distance, $speedFactor);
        $fuel = Navigation::consumption($fleetArray, 10, $distance, $user);
        $now = time();
        if (!FleetDeparture::launch((int) $user['id'], $planetrow, $fleetArray, [$galaxy, $system, $planet, 2], 8, [(int) ($now + $duration), (int) ($now + 2 * $duration), 0, $now], [0, 0, 0], (int) $fuel)) {
            Page::message($lang['fl_fleet_err'], $lang['fl_error']);
        }
        Page::display(Template::render('quickfleet', array_replace($lang, [
            'mission' => $lang['type_mission'][8], 'distance' => $distance, 'speed' => Format::number($speed), 'fuel' => Format::number($fuel),
            'from' => $planetrow['galaxy'] . ':' . $planetrow['system'] . ':' . $planetrow['planet'], 'to' => $galaxy . ':' . $system . ':' . $planet,
            'start_time' => date('M D d H:i:s', $duration + time()), 'end_time' => date('M D d H:i:s', ($duration * 2) + time()),
            'ships' => FleetController::shipList($fleetArray),
        ])), 'QuickFleet');
    }
}
