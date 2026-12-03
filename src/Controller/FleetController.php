<?php

// Page code moved from fleet.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\PlanetFields;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Fleet\Navigation;

final class FleetController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        $user = Player::withTechnology($user);
            $fleets = Database::query(
                'SELECT fleet_id, fleet_mission, fleet_amount, fleet_array, fleet_start_time, fleet_end_time,
                fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_end_galaxy,
                fleet_end_system, fleet_end_planet, fleet_mess
         FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?',
                'fleets', [$user['id']]
            )->fetchAll(PDO::FETCH_ASSOC);
            $MaxFlyingFleets = count($fleets);

            //Count active expeditions and determine the expedition limit.
            $MaxExpedition      = $user[$resource[124]];
            if ($MaxExpedition >= 1) {
                $activeExpeditions = 0;
                foreach ($fleets as $assignedFleet) {
                    if ($assignedFleet['fleet_mission'] == 15) {
                        $activeExpeditions++;
                    }
                }
        		$maxConcurrentExpeditions = 1 + floor( $MaxExpedition / 3 );
            }else{
        		$MaxExpedition = 0;
        		$activeExpeditions = 0;
        		$maxConcurrentExpeditions = 0;
        	}

        	$maxFleetSlots         = 1 + $user[$resource[108]];

        	PlanetFields::refresh($planetrow);

        	Language::load('fleet');
        	Language::load('insurance');
        	$insured = \Xmke\Xnova\Game\Fleet\FleetInsurance::forFleets((int) $user['id']);

        	$missiontype = array(
        		1 => $lang['type_mission'][1],
        		2 => $lang['type_mission'][2],
        		3 => $lang['type_mission'][3],
        		4 => $lang['type_mission'][4],
        		5 => $lang['type_mission'][5],
        		6 => $lang['type_mission'][6],
        		7 => $lang['type_mission'][7],
        		8 => $lang['type_mission'][8],
        		9 => $lang['type_mission'][9],
        		11 => $lang['type_mission'][11],
        		15 => $lang['type_mission'][15]
        	);

        	// Read the parameters supplied by the galaxy view.
        	$galaxy         = isset($_GET['galaxy']) ? intval($_GET['galaxy']) : $planetrow['galaxy'];
        	$system         = isset($_GET['system']) ? intval($_GET['system']) : $planetrow['system'];
        	$planet         = isset($_GET['planet']) ? intval($_GET['planet']) : $planetrow['planet'];
        	$planettype     = isset($_GET['planettype']) ? intval($_GET['planettype']) : $planetrow['planet_type'];
        	$target_mission = isset($_GET['target_mission']) ? intval($_GET['target_mission']) : 0; //@todo check if OK

        	$page  = "<script src=\"scripts/fleets.js?v=" . \Xmke\Xnova\View\Asset::version() . "\"></script>\n";
        	$page .= "<br><center>";
        	$page .= "<table width='519' border='0' cellpadding='0' cellspacing='1'>";
        	$page .= "<tr height='20'>";
        	$page .= "<td colspan='9' class='c'>";
        	$page .= "<table border=\"0\" width=\"100%\">";
        	$page .= "<tbody><tr>";
        	$page .= "<td style=\"background-color: transparent;\">";
        	$page .= $lang['fl_title']." ".$MaxFlyingFleets." ".$lang['fl_sur']." ".$maxFleetSlots;
        	$page .= "</td><td style=\"background-color: transparent;\" align=\"right\">";
        	$page .= $activeExpeditions."/".$maxConcurrentExpeditions." ".$lang['fl_expttl'];
        	$page .= "</td>";
        	$page .= "</tr></tbody></table>";
        	$page .= "</td>";
        	$page .= "</tr><tr height='20'>";
        	$page .= "<th>".$lang['fl_id']."</th>";
        	$page .= "<th>".$lang['fl_mission']."</th>";
        	$page .= "<th>".$lang['fl_count']."</th>";
        	$page .= "<th>".$lang['fl_from']."</th>";
        	$page .= "<th>".$lang['fl_start_t']."</th>";
        	$page .= "<th>".$lang['fl_dest']."</th>";
        	$page .= "<th>".$lang['fl_dest_t']."</th>";

        	$page .= "<th>".$lang['fl_back_in']."</th>";
        	$page .= "<th>".$lang['fl_order']."</th>";
        	$page .= "</tr>";

        	// Handle the current player's fleets.
            $i = 0;
            foreach ($fleets as $f) {
        		$i++;
        		$page .= "<tr height=20>";
        		// (01) Fleet ID
        		$page .= "<th>".$i."</th>";
        		// (02) Fleet Mission
        		$page .= "<th>";
        		$page .= "<a>". ($missiontype[$f['fleet_mission']] ?? '') ."</a>";
        		if (isset($insured[(int) $f['fleet_id']])) {
        			$page .= "<br><a title=\"" . $lang['ins_insured_title'] . "\">" . $lang['ins_insured'] . "</a>";
        		}
        		if (($f['fleet_start_time'] + 1) == $f['fleet_end_time']) {
        			$page .= "<br><a title=\"".$lang['fl_back_to_ttl']."\">".$lang['fl_back_to']."</a>";
        		} else {
        			$page .= "<br><a title=\"".$lang['fl_get_to_ttl']."\">".$lang['fl_get_to']."</a>";
        		}
        		$page .= "</th>";
        		// (03) Fleet Mission
        		$page .= "<th><a title=\"";
        		// Fleet details (commentaire)
        		$fleet = explode(";", $f['fleet_array']);
        		$e = 0;
        		foreach ($fleet as $a => $b) {
        			if ($b != '') {
        				$e++;
        				$a = explode(",", $b);
        				$page .= $lang['tech'][$a[0]]. ":". $a[1] ."\n";
        				if ($e > 1) {
        					$page .= "\t";
        				}
        			}
        		}
        		$page .= "\">". Format::number($f['fleet_amount']) ."</a></th>";
        		// (04) Fleet origin
        		$page .= "<th>[".$f['fleet_start_galaxy'].":".$f['fleet_start_system'].":".$f['fleet_start_planet']."]</th>";
        		// (05) Fleet Start Time
        		$page .= "<th>". gmdate("d. M Y H:i:s", $f['fleet_start_time']) ."</th>";
        		// (06) Fleet target
        		$page .= "<th>[".$f['fleet_end_galaxy'].":".$f['fleet_end_system'].":".$f['fleet_end_planet']."]</th>";
        		// (07) Fleet Target Time
        		$page .= "<th>". gmdate("d. M Y H:i:s", $f['fleet_end_time']) ."</th>";
        		// (08) Fleet Back Time

        		// (09) Fleet Back In
        		$page .= "<th><font color=\"lime\"><div id=\"time_0\"><font>". Format::duration(floor($f['fleet_end_time'] + 1 - time())) ."</font></th>";
        		// (10) Orders
        		$page .= "<th>";
        		if ($f['fleet_mess'] == 0) {
        				$page .= "<form action=\"index.php?page=fleetback\" method=\"post\">";
                        $page .= '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">';
        				$page .= "<input name=\"fleetid\" value=\"". $f['fleet_id'] ."\" type=\"hidden\">";
        				$page .= "<input value=\" ".$lang['fl_back_to_ttl']." \" type=\"submit\" name=\"send\">";
        				$page .= "</form>";
        			if ($f['fleet_mission'] == 1) {
        				$page .= "<form action=\"index.php?page=fleet_group\" method=\"post\">";
                        $page .= '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">';
        				$page .= "<input name=\"fleetid\" value=\"". $f['fleet_id'] ."\" type=\"hidden\">";
        				$page .= "<input value=\" ".$lang['fl_associate']." \" type=\"submit\">";
        				$page .= "</form>";
        			}
        		} else {
        			$page .= "&nbsp;-&nbsp;";
        		}
        		$page .= "</th>";
        		// End of the row.
        		$page .= "</tr>";
        	}

        	// Show dashes when no fleets are in flight.
        	if ($i == 0) {
        		$page .= "<tr>";
        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";

        		$page .= "<th>-</th>";
        		$page .= "<th>-</th>";
        		$page .= "</tr>";
        	}

        	if ($maxFleetSlots == $MaxFlyingFleets) {
        		$page .= "<tr height=\"20\"><th colspan=\"9\"><font color=\"red\">".$lang['fl_noslotfree']."</font></th></tr>";
        	}

        	$page .= "</table></center>";

        	$page .= "<center>";

        	// Select a new mission.
        	$page .= "<form action=\"index.php?page=fleet_destination\" method=\"post\">";
        	$page .= "<table width=\"519\" border=\"0\" cellpadding=\"0\" cellspacing=\"1\">";
        	$page .= "<tr height=\"20\">";
        	$page .= "<td colspan=\"4\" class=\"c\">".$lang['fl_new_miss']."</td>";
        	$page .= "</tr>";
        	$page .= "<tr height=\"20\">";
        	$page .= "<th>".$lang['fl_fleet_typ']."</th>";
        	$page .= "<th>".$lang['fl_fleet_disp']."</th>";
        	$page .= "<th>-</th>";
        	$page .= "<th>-</th>";
        	$page .= "</tr>";

        	if (!$planetrow) {
        		Page::message($lang['fl_noplanetrow'], $lang['fl_error']);
        	}

        	$ShipData       = "";
        	//@todo
        	$CurrentShipSpeed = '-';
        	foreach ($reslist['fleet'] as $n => $i) {
        		if ($planetrow[$resource[$i]] > 0) {
        			$CurrentShipSpeed = Navigation::shipSpeed($i, $user);
        			$page .= "<tr height=\"20\">";
        			$page .= "<th><a title=\"". $lang['fl_fleetspeed'] . $CurrentShipSpeed ."\">" . $lang['tech'][$i] . "</a></th>";
        			$page .= "<th>". Format::number($planetrow[$resource[$i]]);
        			$ShipData .= "<input type=\"hidden\" name=\"maxship". $i ."\" value=\"". $planetrow[$resource[$i]] ."\" />";
        			$ShipData .= "<input type=\"hidden\" name=\"consumption". $i ."\" value=\"". Navigation::shipConsumption( $i, $user ) ."\" />";
        			$ShipData .= "<input type=\"hidden\" name=\"speed" .$i ."\" value=\"" . $CurrentShipSpeed . "\" />";
        			$ShipData .= "<input type=\"hidden\" name=\"capacity". $i ."\" value=\"". $pricelist[$i]['capacity'] ."\" />";
        			$page .= "</th>";
        			// Solar satellites cannot fly
        			if ($i == 212) {
        				$page .= "<th></th><th></th>";
        			} else {
        				$page .= "<th><a href=\"#\" data-click=\"maxShip shortInfo\" data-args=\"[&quot;ship". $i ."&quot;]\">".$lang['fl_selmax']."</a> </th>";
        				$page .= "<th><input name=\"ship". $i ."\" size=\"10\" value=\"0\" data-focus=\"clear-zero\" data-blur=\"restore-zero\" alt=\"". $lang['tech'][$i] . $planetrow[$resource[$i]] ."\" data-change=\"shortInfo\" data-keyup=\"shortInfo\" /></th>";
        			}
        			$page .= "</tr>";
        		}
        		$have_ships = true;
        	}

        	$btncontinue = "<tr height=\"20\"><th colspan=\"4\"><input type=\"submit\" value=\" ".$lang['fl_continue']." \" /></th>";
        	$page .= "<tr height=\"20\">";
        	if (!$have_ships) {
        		// This planet has no ships.
        		$page .= "<th colspan=\"4\">". $lang['fl_noships'] ."</th>";
        		$page .= "</tr>";
        		$page .= $btncontinue;
        	} else {
        		$page .= "<th colspan=\"2\"><a href=\"#\" data-click=\"noShips shortInfo\" >". $lang['fl_unselectall'] ."</a></th>";
        		$page .= "<th colspan=\"2\"><a href=\"#\" data-click=\"maxShips shortInfo\" >". $lang['fl_selectall'] ."</a></th>";
        		$page .= "</tr>";

        		if ($maxFleetSlots > $MaxFlyingFleets) {
        			$page .= $btncontinue;
        		}
        	}
        	$page .= "</tr>";
        	$page .= "</table>";
        	$page .= $ShipData;
        	$page .= "<input type=\"hidden\" name=\"galaxy\" value=\"". $galaxy ."\" />";
        	$page .= "<input type=\"hidden\" name=\"system\" value=\"". $system ."\" />";
        	$page .= "<input type=\"hidden\" name=\"planet\" value=\"". $planet ."\" />";
        	$page .= "<input type=\"hidden\" name=\"planet_type\" value=\"". $planettype ."\" />";
        	$page .= "<input type=\"hidden\" name=\"mission\" value=\"". $target_mission ."\" />";
        	$page .= "<input type=\"hidden\" name=\"target_mission\" value=\"". $target_mission ."\" />";
        	$page .= "</form>";
        	$page .= "</center>";

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation
        // Created by Perberos. All rights reversed (C) 2006
    }
}
