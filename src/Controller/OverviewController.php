<?php

// Overview of the current planet, and its renaming or abandonment. Values come from requests and
// the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use PDO;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\Colony;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Game\PlayerPlanets;
use Xmke\Xnova\Game\Shipyard;
use Xmke\Xnova\Game\StockExchange;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Lobby\PlayerFactory;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\BuildingQueueView;
use Xmke\Xnova\View\Countdown;
use Xmke\Xnova\View\FleetEvents;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\ShipyardQueueView;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;

final class OverviewController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang;
        // Texts of the shipyard queue first: the overview texts keep priority.
        Language::loadAll('buildings', 'resources', 'overview');
        if (($_GET['mode'] ?? '') == 'renameplanet') {
            $this->renameOrAbandon();
        }
        if ($user['id'] != '') {
            $this->overview();
        }
    }

    private function renameOrAbandon(): never
    {
        global $user, $planetrow, $lang;
        $action = (string) ($_POST['action'] ?? '');
        $planet = ['planet_id' => $planetrow['id'], 'galaxy_galaxy' => $planetrow['galaxy'], 'galaxy_system' => $planetrow['system'], 'galaxy_planet' => $planetrow['planet']];
        if ($action === $lang['namer']) {
            $newname = is_string($_POST['newname'] ?? null) ? trim($_POST['newname']) : '';
            // Same names as the home planet chosen when joining a universe.
            if (preg_match(PlayerFactory::PLANET_PATTERN, $newname) !== 1) {
                Language::load('lobby');
                Page::message($lang['lobby_error_planet'], $lang['rename_and_abandon_planet']);
            }
            $newname = UserText::sanitize($newname);
            if ($newname != '') {
                $planetrow['name'] = $newname;
                Database::query('UPDATE {{table}} SET `name` = ? WHERE universe_id = {{universe}} AND `id` = ? LIMIT 1;', 'planets', [$newname, $user['current_planet']]);
                if ($planetrow['planet_type'] == 3) {
                    Database::query('UPDATE {{table}} SET `name` = ? WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', 'moons', [mb_substr($newname, 0, 11), $planetrow['galaxy'], $planetrow['system'], $planetrow['planet']]);
                }
            }
        } elseif ($action === $lang['colony_abandon']) {
            Page::display(Template::render('overview_deleteplanet', $planet + ['planet_name' => $planetrow['name']] + $lang), $lang['rename_and_abandon_planet']);
        } elseif (($_POST['kolonieloeschen'] ?? 0) == 1 && intval($_POST['deleteid'] ?? 0) == $user['current_planet']) {
            // The password is checked before abandoning the colony; the home planet stays.
            if (is_string($_POST['pw'] ?? null) && Authentication::verify($_POST['pw'], Account::current()['password']) && $user['id_planet'] != $user['current_planet']) {
                if (StockExchange::hasAccount((int) $planetrow['id'])) {
                    Language::load('stockexchange');
                    Page::message($lang['stock_abandon_refused'], $lang['colony_abandon']);
                }
                if (Colony::hasFleets($planetrow)) {
                    Page::message($lang['colony_fleet_in_flight'], $lang['colony_abandon']);
                }
                // The research would never end: the player could not start another one.
                if ((int) $user['b_tech_planet'] === (int) $planetrow['id']) {
                    Page::message($lang['colony_research_running'], $lang['colony_abandon']);
                }
                Colony::abandon($user, $planetrow);
                Database::query('UPDATE {{table}} SET `current_planet` = `id_planet` WHERE universe_id = {{universe}} AND `id` = ? LIMIT 1', 'users', [$user['id']]);
                Page::message($lang['deletemessage_ok'], $lang['colony_abandon']);
            }
            Page::message($lang[$user['id_planet'] == $user['current_planet'] ? 'deletemessage_wrong' : 'deletemessage_fail'], $lang['colony_abandon']);
        }
        Page::display(Template::render('overview_renameplanet', $planet + ['planet_name' => $planetrow['name']] + $lang), $lang['rename_and_abandon_planet']);
    }

    private function overview(): never
    {
        global $user, $planetrow, $lang, $game_config, $resource;
        // Moon of the current planet, from the planets loaded by the front controller.
        $moon = (int) $planetrow['planet_type'] === 1 ? PlayerPlanets::moonOf($planetrow) : null;
        // Officer levels: one skill point per level reached (concurrent requests award it once).
        $newLevel = [];
        foreach (['miner' => 5000, 'raid' => 10] as $kind => $xpPerLevel) {
            $newLevel[$kind] = $user['lvl_miner'] + 1 + $user['lvl_raid'] + 1 <= 100 && $user['xp_' . $kind] >= $user['lvl_' . $kind] * $xpPerLevel;
            if ($newLevel[$kind]) {
                Database::query("UPDATE {{table}}users AS u JOIN {{table}}users_rpg AS ur ON ur.player_id = u.id SET u.lvl_{$kind} = ?, ur.rpg_points = ur.rpg_points + 1 WHERE u.universe_id = {{universe}} AND u.id = ? AND u.lvl_{$kind} = ?", '', [$user['lvl_' . $kind] + 1, $user['id'], $user['lvl_' . $kind]]);
            }
        }
        // Fleets and missiles in one query, by time of their next event.
        $now = time();
        $events = [];
        [$record, $hostileRecord, $missileRecord] = [0, 2000, 4000];
        $fleets = FleetEvents::overview((int) $user['id'], $now);
        while ($fleet = $fleets->fetch(PDO::FETCH_ASSOC)) {
            if ($fleet['is_missile']) {
                $missileRecord++;
                $impactTime = (int) $fleet['fleet_start_time'];
                $events[$impactTime][] = Template::render('overview_missile', [
                    'record' => $missileRecord,
                    'impact' => date('H:i:s', $impactTime),
                    'attack' => Language::format($lang['ov_missile_attack'], [
                        'missiles' => (int) $fleet['fleet_array'],
                        'origin' => Html::escape($fleet['origin_name'] ?? ''),
                    ]),
                    'arrive' => $lang['ov_missiles_arrive'],
                    'target_name' => $fleet['target_name'] ?? '',
                    'from_galaxy' => $fleet['fleet_start_galaxy'], 'from_system' => $fleet['fleet_start_system'], 'from_planet' => $fleet['fleet_start_planet'],
                    'to_galaxy' => $fleet['fleet_end_galaxy'], 'to_system' => $fleet['fleet_end_system'], 'to_planet' => $fleet['fleet_end_planet'],
                    'countdown' => Countdown::script('fm', $missileRecord, $impactTime - $now, false),
                ]);
            } elseif ($fleet['fleet_owner'] != $user['id']) {
                $hostileRecord++;
                if ($fleet['fleet_start_time'] > $now) {
                    $events[$fleet['fleet_start_time']][] = FleetEvents::row($fleet, 0, false, 'ofs', $hostileRecord);
                }
                if ($fleet['fleet_mission'] == 5 && $fleet['fleet_end_stay'] > $now) {
                    $events[$fleet['fleet_end_stay']][] = FleetEvents::row($fleet, 1, false, 'oft', $hostileRecord);
                }
            } else {
                $record++;
                // Outbound, holding and returning fleet.
                if ($fleet['fleet_start_time'] > time()) {
                    $events[$fleet['fleet_start_time']][] = FleetEvents::row($fleet, 0, true, 'fs', $record);
                }
                if ($fleet['fleet_mission'] != 4) {
                    if ($fleet['fleet_end_stay'] > time()) {
                        $events[$fleet['fleet_end_stay']][] = FleetEvents::row($fleet, 1, true, 'ft', $record);
                    }
                    if ($fleet['fleet_end_time'] > time() && $fleet['fleet_mission'] != 7) {
                        $events[$fleet['fleet_end_time']][] = FleetEvents::row($fleet, 2, true, 'fe', $record);
                    }
                }
            }
        }
        // Several events may fall on the same second (fleets of a group attack): a list per time.
        ksort($events);
        $events = array_merge(...array_values($events));
        // Other planets (no moons), in the order chosen in the options, two per row.
        $otherPlanets = [];
        foreach (PlayerPlanets::sorted($user) as $other) {
            if ($other['id'] != $user['current_planet'] && $other['planet_type'] != 3) {
                $entry = ['id' => $other['id'], 'name' => $other['name'], 'image' => $other['image'], 'build_name' => false];
                // Constructions progress in the queue worker: shown as stored.
                if ($other['b_building'] != 0) {
                    $build = explode(',', explode(';', $other['b_building_id'])[0]);
                    [$entry['build_name'], $entry['build_level'], $entry['build_time']] = [$lang['tech'][$build[0]], $build[1], Format::duration(max(0, (int) $build[3] - time()))];
                }
                $otherPlanets[] = $entry;
            }
        }

        $parse = $lang;
        $parse['OverviewNewsFrame_Enabled'] = $game_config['OverviewNewsFrame'] == '1';
        $parse['OverviewNewsFrame'] = $parse['OverviewNewsFrame_Enabled'] ? stripslashes($game_config['OverviewNewsText']) : '';
        $parse['ClickBanner'] = $game_config['OverviewClickBanner'] != '' ? stripslashes($game_config['OverviewClickBanner']) : '';
        $parse['banner_url'] = false;
        if ($game_config['ForumBannerFrame'] == '1') {
            // Absolute address of the banner, for forum signatures.
            $directory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $parse['banner_url'] = ($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://' . $_SERVER['HTTP_HOST'] . $directory . '/index.php?page=banner&universe=' . Universe::id() . '&id=' . (int) $user['id'];
            $parse['universe'] = Universe::id();
            $parse['user_id'] = (int) $user['id'];
        }
        if ($moon !== null) {
            [$parse['moon_id'], $parse['moon_image'], $parse['moon']] = [$moon['id'], $moon['image'], $moon['name']];
        } else {
            [$parse['moon_id'], $parse['moon']] = [false, ''];
        }
        // Player statistics and number of players online in one query.
        $stats = Database::fetch(
            'SELECT s.build_points, s.fleet_points, s.tech_points, s.total_points, s.total_rank, s.total_old_rank,
                        (SELECT COUNT(*) FROM {{table}}users WHERE universe_id = {{universe}} AND onlinetime > ?) AS online_players
                 FROM (SELECT 1) AS one
                 LEFT JOIN {{table}}statpoints AS s ON s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = ?',
            '', [time() - 900, $user['id']]
        );
        $points = static fn (string $column) => isset($stats[$column]) ? Format::number($stats[$column]) : 0;
        $fieldsPercent = floor($planetrow['field_current'] / PlanetFields::max($planetrow) * 100);
        $bar = $fieldsPercent * 4.0;
        $parse = [
            'planet_name' => $planetrow['name'],
            'planet_diameter' => Format::number($planetrow['diameter']),
            'planet_field_current' => $planetrow['field_current'],
            'planet_field_max' => PlanetFields::max($planetrow),
            'planet_temp_min' => $planetrow['temp_min'],
            'planet_temp_max' => $planetrow['temp_max'],
            'galaxy_galaxy' => $planetrow['galaxy'],
            'galaxy_planet' => $planetrow['planet'],
            'galaxy_system' => $planetrow['system'],
            'user_points' => $points('build_points'),
            'user_fleet' => $points('fleet_points'),
            'player_points_tech' => $points('tech_points'),
            'total_points' => $points('total_points'),
            //TODO: Review this branch.
            'user_rank' => $stats['total_rank'] ?? 1,
            'u_user_rank' => isset($stats['total_old_rank'], $stats['total_rank']) ? $stats['total_rank'] : 1,
            'user_username' => $user['username'],
            'fleet_list' => $events === [] ? '' : implode("\n", $events) . "\n",
            'energy_used' => $planetrow['energy_max'] - $planetrow['energy_used'],
            'new_level_miner' => $newLevel['miner'],
            'new_level_raid' => $newLevel['raid'],
            'planet_image' => $planetrow['image'],
            // A row ends after its second planet.
            'planet_rows' => array_map(static fn (array $pair): array => ['planets' => $pair, 'more' => count($pair) === 2], array_chunk($otherPlanets, 2)),
            'max_users' => $game_config['users_amount'],
            'metal_debris' => Format::number($planetrow['metal_debris']),
            'crystal_debris' => Format::number($planetrow['crystal_debris']),
            'has_debrisField' => ($planetrow['metal_debris'] != 0 || $planetrow['crystal_debris'] != 0) && $planetrow[$resource[209]] != 0,
            'recycle_csrf' => Csrf::token(),
            'recycle_string' => $lang['type_mission'][8],
            'building' => false,
        ] + $parse;
        // Constructions progress in the queue worker: shown as stored.
        if ($planetrow['b_building'] != 0) {
            $build = explode(',', explode(';', $planetrow['b_building_id'])[0]);
            $restTime = max(0, $planetrow['b_building'] - time());
            $parse = [
                'building' => true, 'building_script' => BuildingQueueView::script('overview', $lang),
                'building_name' => $lang['tech'][$build[0]], 'building_level' => $build[1], 'building_duration' => Format::duration($restTime),
                'building_seconds' => (int) $restTime,
                'building_form' => BuildingQueueView::actionForm('cancel', 1, $lang['DelFirstQueue'], 'blc-cancel'),
            ] + $parse;
        }
        $parse = [
            'NumberMembersOnline' => max(1, (int) ($stats['online_players'] ?? 1)),
            'users_amount' => $game_config['users_amount'],
            // Fields in use: percentage and fill bar.
            'case_pourcentage' => $fieldsPercent . $lang['o/o'],
            'case_barre' => $bar > 400 ? 400 : $bar,
            'case_barre_barcolor' => $bar > 400 ? '#C00000' : ($bar > 320 ? '#C0C000' : '#00C000'),
            'xp_miner' => $user['xp_miner'],
            'xp_raid' => $user['xp_raid'],
            'lvl_miner' => $user['lvl_miner'],
            'lvl_raid' => $user['lvl_raid'],
            'lvl_up_miner' => $user['lvl_miner'] * 5000,
            'lvl_up_raid' => $user['lvl_raid'] * 10,
            'raids' => $user['raids'] ?? 0,
            'raids_won' => $user['raids_won'] ?? 0,
            'raids_lost' => $user['raids_lost'] ?? 0,
            // Shipyard and defense production of the planet, as on the shipyard page.
            'shipyard_queue_block' => ShipyardQueueView::render(Shipyard::factory($planetrow, $user), $planetrow, $lang, 519),
        ] + $parse;
        Page::display(Template::render('overview_body', $parse), $lang['Planet_menu']);
    }
}
