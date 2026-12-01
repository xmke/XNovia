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
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;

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
            $groupName = htmlspecialchars($group['name']);
            $maxfleet_count = Database::fetch('SELECT COUNT(*) AS total FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?', 'fleets', [$user['id']])['total'];
            $fleetLimitMessage = '';
            $galaxy = $planetrow['galaxy'];
            $system = $planetrow['system'];
            $planet = $planetrow['planet'];
            $planettype = $planetrow['planet_type'];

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

        	$speed = array(10 => 100,
        		9 => 90,
        		8 => 80,
        		7 => 70,
        		6 => 60,
        		5 => 50,
        		4 => 40,
        		3 => 30,
        		2 => 20,
        		1 => 10,
        		);

        	if (!$galaxy) {
        		$galaxy = $planetrow['galaxy'];
        	}
        	if (!$system) {
        		$system = $planetrow['system'];
        	}
        	if (!$planet) {
        		$planet = $planetrow['planet'];
        	}
        	if (!$planettype) {
        		$planettype = $planetrow['planet_type'];
        	}
        	$activeFleetCount = '' . ++$user[$resource[108]] . '';
        	$page = '<script src="scripts/fleets.js?v=' . \Xmke\Xnova\View\Asset::version() . '"></script>
  <center>
    <table width="519" border="0" cellpadding="0" cellspacing="1">
      <tr height="20">
        <td colspan="9" class="c">' . $lang['fg_fleet'] . ' (max. ' . $activeFleetCount . ')</td>
      </tr>
      <tr height="20">
        <th>ID</th>
        <th>Mission</th>
        <th>' . $lang['fg_count'] . '</th>
        <th>' . $lang['fg_departure'] . '</th>
        <th>' . $lang['fg_arrival_target'] . '</th>
        <th>' . $lang['fg_target'] . '</th>
        <th>' . $lang['fg_arrival_return'] . '</th>
        <th>' . $lang['fg_return_to'] . '</th>
        <th>' . $lang['fg_order'] . '</th>
      </tr>';
        	/*
        	  Here must show the fleet movings of owner player.
        	*/

        	$fq = Database::query('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner=?', 'fleets', [$user['id']]);

        	$i = 0;
        	while ($f = $fq->fetch(PDO::FETCH_BOTH)) {
        		$i++;

        		$page .= "<tr height=20><th>$i</th><th>";

        		$page .= "<a title=\"\">{$missiontype[$f['fleet_mission']]}</a>";
        		if (($f['fleet_start_time'] + 1) == $f['fleet_end_time'])
        			$page .= " <a title=\"R&uuml;ckweg\">(F)</a>";
        		$page .= "</th><th><a title=\"";
        		/*
        		  List the ships in the fleet.
        		*/
        		$fleet = explode(";", $f['fleet_array']);
        		$e = 0;
        		foreach($fleet as $a => $b) {
        			if ($b != '') {
        				$e++;
        				$a = explode(",", $b);
        				$page .= "{$lang['tech'][$a[0]]}: {$a[1]}\n";
        				if ($e > 1) {
        					$page .= "\t";
        				}
        			}
        		}
        		$page .= "\">" . Format::number($f['fleet_amount']) . "</a></th>";

        		$page .= "<th>[{$f['fleet_start_galaxy']}:{$f['fleet_start_system']}:{$f['fleet_start_planet']}]</th>";
        		$page .= "<th>" . gmdate("d. M Y H:i:s", $f['fleet_start_time']) . "</th>";
        		$page .= "<th>[{$f['fleet_end_galaxy']}:{$f['fleet_end_system']}:{$f['fleet_end_planet']}]</th>";
        		$page .= "<th>" . gmdate("d. M Y H:i:s", $f['fleet_end_time']) . "</th>";
        		$page .= " </form>";

        		$page .= "<th><font color=\"lime\"><div id=\"time_0\"><font>" . Format::duration(floor($f['fleet_end_time'] + 1 - time())) . "</font></th><th>";

        		if ($f['fleet_mess'] == 0) {
        			$page .= "     <form action=\"index.php?page=fleetback\" method=\"post\">
      <input name=\"csrf_token\" value=\"" . Csrf::token() . "\" type=\"hidden\">
      <input name=\"fleetid\" value=" . $f['fleet_id'] . " type=hidden>
         <input value=\"" . Html::escape($lang['fl_sback']) . "\" type=\"submit\">
       </form></th>";
        		} else $page .= "&nbsp;</th>";

        		$page .= "</div></font>
            </tr>";
        	}

        	if ($i == 0) {
        		$page .= "<th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th><th>-</th>";
        	}
        	if ($activeFleetCount == $maxfleet_count) {
        		$fleetLimitMessage = '<tr height="20"><th colspan="9"><font color="red">' . $lang['fg_max_slots'] . '</font></th></tr>';
        	}
        	$page .= '
		' . $fleetLimitMessage . '</table>
	  </center>
    <table width="519" border="0" cellpadding="0" cellspacing="1">
   <tr height="20">
     <td class="c" colspan="2">' . $lang['fg_group_title'] . ' ' . $groupName . '</td>
   </tr>

   <form action="index.php?page=fleet_group" method="POST">
   <input type="hidden" name="csrf_token" value="' . Csrf::token() . '">
   <input type="hidden" name="fleetid" value="' . $fleetid . '" />
   <input type="hidden" name="changename" value="49021" />
   <tr height="20">

  <td class="c" colspan="2">' . $lang['fg_rename_group'] . '</td>
   </tr>
   <tr>
    <th colspan="2"><input name="groupname" value="' . $groupName . '" /> <br /> <input type="submit" value="OK" /></th>
   </tr>
   </form>

   <tr>
    <th>
     <table width="100%" border="0" cellpadding="0" cellspacing="1">
      <tr height="20">
       <td class="c">Invités participants</td>
       <td class="c">' . $lang['fg_invite'] . '</td>
      </tr>
      <tr>

       <th width="50%">
        <select size="5">
                   <option>Thunder Storm</option>
                 </select>
       </th>

	    <form action="index.php?page=flotten1&session=388eb542c1d0" method="POST">
	<input type="hidden" name="order_union" value="49021" />
       <input type="hidden" name="adduser" value="49021" />

       <td><input name="addtogroup" /> <br /><input type="submit" value="OK" /></td>
    </form>
             </tr>
     </table>
    </th>
   </tr>
   <tr>

   </tr>

  </table>
	  <center>
		<form action="index.php?page=fleet_destination" method="post">
		<table width="519" border="0" cellpadding="0" cellspacing="1">
		  <tr height="20">
			<td colspan="4" class="c">' . $lang['fl_new_miss'] . '</td>
		  </tr>
		  <tr height="20">
			<th>' . $lang['fl_fleet_typ'] . '</th>
			<th>' . $lang['fl_fleet_disp'] . '</th>';
        	$page .= '
			<th>-</th>
			<th>-</th>
		  </tr>';
        	if (!$planetrow) {
        		Page::message($lang['fl_error'], $lang['fl_error']);
        	}
        	$galaxy = intval($_GET['galaxy']);
        	$system = intval($_GET['system']);
        	$planet = intval($_GET['planet']);
        	$planettype = intval($_GET['planettype']);
        	$target_mission = intval($_GET['target_mission']);

        	foreach($reslist['fleet'] as $n => $i) {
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
        			$page .= '<tr height="20">
			<th><a title="Geschwindigkeit: ' . $pricelist[$i]['speed'] . '">' . $lang['tech'][$i] . '</a></th>
			<th>' . Format::number($planetrow[$resource[$i]]) . '
			  <input type="hidden" name="maxship' . $i . '" value="' . $planetrow[$resource[$i]] . '"/></th>

			<input type="hidden" name="consumption' . $i . '" value="' . $pricelist[$i]['consumption'] . '"/>

			<input type="hidden" name="speed' . $i . '" value="' . $pricelist[$i]['speed'] . '" />
			<input type="hidden" name="galaxy" value="' . $galaxy . '"/>

			<input type="hidden" name="system" value="' . $system . '"/>
			<input type="hidden" name="planet" value="' . $planet . '"/>
			<input type="hidden" name="planet_type" value="' . $planettype . '"/>
			<input type="hidden" name="mission" value="' . $target_mission . '"/>
			</th>
			<input type="hidden" name="capacity' . $i . '" value="' . $pricelist[$i]['capacity'] . '" />
			</th>';
        			if ($i == 212) {
        				$page .= '<th></th><th></th></tr>';
        			} else {
        				$page .= '<th><a href="#" data-click="maxShip shortInfo" data-args="[&quot;ship' . $i . '&quot;]">max</a> </th>
				<th><input name="ship' . $i . '" size="10" value="0" data-focus="clear-zero" data-blur="restore-zero" alt="' . $lang['tech'][$i] . $planetrow[$resource[$i]] . '"  data-change="shortInfo" data-keyup="shortInfo"/></th>
				</tr>';
        				$aaaaaaa = $pricelist[$i]['consumption'];
        			}
        			$have_ships = true;
        		}
        	}

        	if (!$have_ships) {
        		$page .= '<tr height="20">
		<th colspan="4">' . $lang['fl_noships'] . '</th>
		</tr>
		<tr height="20">
		<th colspan="4">
		<input type="button" value="OK" enabled/></th>
		</tr>
		</table>
		</center>
		</form>';
        	} else {
        		$page .= '
		  <tr height="20">
			<th colspan="2"><a href="#" data-click="noShips shortInfo" >' . $lang['fl_unselectall'] . '</a></th>
			<th colspan="2"><a href="#" data-click="maxShips shortInfo" >' . $lang['fl_selectall'] . '</a></th>
		  </tr>';

        		$continueButton = '<tr height="20"><th colspan="4"><input type="submit" value="OK" /></th></tr>';
        		if ($activeFleetCount == $maxfleet_count) {
        			$continueButton = '';
        		}
        		$page .= '
		' . $continueButton . '
		<tr><th colspan="4">
		<br><center></center><br>
		</th></tr>
		</table>
	  </center>
	</form>';
        	}

        Page::display($page, "Flotten");
        
    }
}
