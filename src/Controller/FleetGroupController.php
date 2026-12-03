<?php

// Page code moved from fleet_group.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class FleetGroupController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        Language::load('fleet');

            Csrf::requirePost();
            $user = Player::withTechnology($user);
            $fleetid = filter_var($_POST['fleetid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$fleetid) {
                http_response_code(400);
                exit;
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
                    'fleet_groups', [$name, $user['id'], $fleetid, $fleet['fleet_start_time'], $fleet['fleet_start_galaxy'],
                        $fleet['fleet_start_system'], $fleet['fleet_start_planet'], $user['id']]
                );
                $id = Database::fetch('SELECT LAST_INSERT_ID() AS id', '')['id'];
                Database::query('UPDATE {{table}} SET fleet_group = ? WHERE universe_id = {{universe}} AND fleet_id = ? AND fleet_owner = ?', 'fleets', [$id, $fleetid, $user['id']]);
                return ['id' => $id, 'name' => $name];
            });
            if ($group === null) {
                http_response_code(403);
                exit;
            }
            $maxfleet_count = Database::fetch('SELECT COUNT(*) AS total FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?', 'fleets', [$user['id']])['total'];
        	$missiontype = array(1 => 'Attaquer',
        		2 => 'Zerst&ouml;ren',
        		3 => 'Transporter',
        		4 => 'Stationner',
        		5 => 'Halten',
        		6 => 'Espionner',
        		7 => 'Coloniser',
        		8 => 'Recycler',
        		9 => 'Coloniser',
        		);

        	$activeFleetCount = '' . ++$user[$resource[108]] . '';

        	$fq = Database::query('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner=?', 'fleets', [$user['id']]);
        	$fleets = [];
        	while ($f = $fq->fetch(PDO::FETCH_ASSOC)) {
        		// Ships of the fleet (title of the ship count).
        		$details = '';
        		$e = 0;
        		foreach (explode(";", $f['fleet_array']) as $b) {
        			if ($b != '') {
        				$e++;
        				$a = explode(",", $b);
        				$details .= "{$lang['tech'][$a[0]]}: {$a[1]}\n";
        				if ($e > 1) {
        					$details .= "\t";
        				}
        			}
        		}
        		$fleets[] = [
        			'index' => count($fleets) + 1,
        			'mission' => $missiontype[$f['fleet_mission']] ?? '',
        			'returning' => ($f['fleet_start_time'] + 1) == $f['fleet_end_time'],
        			'ships' => $details,
        			'amount' => Format::number($f['fleet_amount']),
        			'start' => "{$f['fleet_start_galaxy']}:{$f['fleet_start_system']}:{$f['fleet_start_planet']}",
        			'start_time' => gmdate("d. M Y H:i:s", $f['fleet_start_time']),
        			'end' => "{$f['fleet_end_galaxy']}:{$f['fleet_end_system']}:{$f['fleet_end_planet']}",
        			'end_time' => gmdate("d. M Y H:i:s", $f['fleet_end_time']),
        			'back_in' => Format::duration(floor($f['fleet_end_time'] + 1 - time())),
        			'recall' => $f['fleet_mess'] == 0 ? ['id' => (int) $f['fleet_id']] : false,
        		];
        	}

        	if (!$planetrow) {
        		Page::message($lang['fl_error'], $lang['fl_error']);
        	}

        	$ships = [];
        	foreach ($reslist['fleet'] as $i) {
        		if ($planetrow[$resource[$i]] > 0) {
        			$user = Player::withTechnology($user);
        			if ($i == 202 or $i == 203 or $i == 204 or $i == 209 or $i == 210) {
        				$pricelist[$i]['speed'] = $pricelist[$i]['speed'] + (($pricelist[$i]['speed'] * $user['combustion_tech']) * 0.1);
        			}
        			if ($i == 205 or $i == 206 or $i == 208 or $i == 211) {
        				$pricelist[$i]['speed'] = $pricelist[$i]['speed'] + (($pricelist[$i]['speed'] * $user['impulse_motor_tech']) * 0.2);
        			}
        			if ($i == 207 or $i == 213 or $i == 214 or $i == 215 or $i == 216) {
        				$pricelist[$i]['speed'] = $pricelist[$i]['speed'] + (($pricelist[$i]['speed'] * $user['hyperspace_motor_tech']) * 0.3);
        			}
        			$ships[] = [
        				'id' => $i,
        				'name' => $lang['tech'][$i],
        				'speed' => $pricelist[$i]['speed'],
        				'count' => Format::number($planetrow[$resource[$i]]),
        				'max' => $planetrow[$resource[$i]],
        				'consumption' => $pricelist[$i]['consumption'],
        				'capacity' => $pricelist[$i]['capacity'],
        				'satellite' => $i == 212,
        			];
        		}
        	}

        	$page = Template::render('fleet_group', array_replace($lang, [
        		'slots' => $activeFleetCount,
        		'fleets' => $fleets,
        		'no_slot' => $activeFleetCount == $maxfleet_count,
        		'group' => $group['name'],
        		'fleet_id' => $fleetid,
        		'ships' => $ships,
        		'have_ships' => $ships !== [],
        		'slot_free' => $activeFleetCount != $maxfleet_count,
        		'galaxy' => intval($_GET['galaxy'] ?? 0),
        		'system' => intval($_GET['system'] ?? 0),
        		'planet' => intval($_GET['planet'] ?? 0),
        		'planet_type' => intval($_GET['planettype'] ?? 0),
        		'target_mission' => intval($_GET['target_mission'] ?? 0),
        	]));

        Page::display($page, "Flotten");

    }
}
