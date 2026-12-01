<?php

// Page code moved from fleet_destination.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\PlayerPlanets;

final class FleetDestinationController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        Language::load('fleet');
        	$user = Player::withTechnology($user);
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

        	$g = $_POST['galaxy'] ?? 0;
        	$s = $_POST['system'] ?? 0;
        	$p = $_POST['planet'] ?? 0;
        	$t = $_POST['planet_type'] ?? 0;

        	if (!$g) {
        		$g = $planetrow['galaxy'];
        	}
        	if (!$s) {
        		$s = $planetrow['system'];
        	}
        	if (!$p) {
        		$p = $planetrow['planet'];
        	}
        	if (!$t) {
        		$t = $planetrow['planet_type'];
        	}

        	// Check that all requested units are available.
        	$FleetHiddenBlock  = "";
        	$page = "";
        	$speedalls = [];

        	$fleet = array('fleetlist' => '', 'amount' => 0);
        	foreach ($reslist['fleet'] as $n => $i) {
        		if ($i > 200 && $i < 300 && $i != 212 && ($_POST["ship$i"] ?? 0) > 0) {
        			if ($_POST["ship$i"] > ($planetrow[$resource[$i] ?? ''] ?? 0)) {
        				$page .= $lang['fl_noenought'];
        				$speedalls[$i]             = Navigation::shipSpeed($i, $user );
        			} else {
        				$fleet['fleetarray'][$i]   = $_POST["ship$i"];
        				// Ship counts by type.
        				$fleet['fleetlist']       .= $i . "," . $_POST["ship$i"] . ";";
        				// Total number of ships
        				$fleet['amount']          += $_POST["ship$i"];
        				// Ship speeds.
        				$FleetHiddenBlock         .= "<input type=\"hidden\" name=\"consumption". $i ."\" value=\"". Navigation::shipConsumption( $i, $user ) ."\" />";
        				$FleetHiddenBlock         .= "<input type=\"hidden\" name=\"speed". $i ."\"       value=\"". Navigation::shipSpeed($i, $user ) ."\" />";
        				$FleetHiddenBlock         .= "<input type=\"hidden\" name=\"capacity". $i ."\"    value=\"". $pricelist[$i]['capacity'] ."\" />";
        				$FleetHiddenBlock         .= "<input type=\"hidden\" name=\"ship". $i ."\"        value=\"". Html::escape($_POST["ship$i"]) ."\" />";
        				$speedalls[$i]             = Navigation::shipSpeed($i, $user );
        			}
        		}
        	}

        	if (!$fleet['fleetlist']) {
        		Page::message($lang['fl_unselectall'], $lang['fl_error']);
        	} else {
        		$speedallsmin = min($speedalls);
        	}
        	$target_mission = isset($_POST['target_mission']) ? intval($_POST['target_mission']) : 0;
        	$page .= "<script src=\"scripts/fleets.js?v=" . \Xmke\Xnova\View\Asset::version() . "\"></script>";
        	$page .= "<script nonce=\"" . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . "\">\n";
        	$page .= "function getStorageFaktor() {\n";
        	$page .= "	return 1\n";
        	$page .= "}\n";
        	$page .= "</script>\n";
        	$page .= "<form action=\"index.php?page=fleet_mission\" method=\"post\">";
        	$page .= $FleetHiddenBlock;
        	$page .= "<input type=\"hidden\" name=\"speedallsmin\"   value=\"". $speedallsmin ."\" />";
        	$page .= "<input type=\"hidden\" name=\"usedfleet\"      value=\"". \Xmke\Xnova\View\Html::escape(\Xmke\Xnova\Common\JsonArray::encode($fleet['fleetarray'])) ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thisgalaxy\"     value=\"". $planetrow['galaxy'] ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thissystem\"     value=\"". $planetrow['system'] ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thisplanet\"     value=\"". $planetrow['planet'] ."\" />";
        	$page .= "<input type=\"hidden\" name=\"galaxyend\"      value=\"". intval($_POST['galaxy']) ."\" />";
        	$page .= "<input type=\"hidden\" name=\"systemend\"      value=\"". intval($_POST['system']) ."\" />";
        	$page .= "<input type=\"hidden\" name=\"planetend\"      value=\"". intval($_POST['planet']) ."\" />";
        	$page .= "<input type=\"hidden\" name=\"speedfactor\"    value=\"". Navigation::speedFactor() ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thisplanettype\" value=\"". $planetrow['planet_type'] ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thisresource1\"  value=\"". floor($planetrow['metal']) ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thisresource2\"  value=\"". floor($planetrow['crystal']) ."\" />";
        	$page .= "<input type=\"hidden\" name=\"thisresource3\"  value=\"". floor($planetrow['deuterium']) ."\" />";

        	$page .= "<br><div><center>";
        	$page .= "<table width=\"519\" border=\"0\" cellpadding=\"0\" cellspacing=\"1\">";
        	$page .= "<tr height=\"20\">";
        	$page .= "<td colspan=\"2\" class=\"c\">". $lang['fl_floten1_ttl'] ."</td>";
        	$page .= "</tr>";
        	$page .= "<tr height=\"20\">";
        	$page .= "<th width=\"50%\">". $lang['fl_dest'] ."</th>";
        	$page .= "<th>";
        	$page .= "<input name=\"galaxy\" size=\"3\" maxlength=\"2\" data-change=\"shortInfo\" data-keyup=\"shortInfo\" value=\"". $g ."\" />";
        	$page .= "<input name=\"system\" size=\"3\" maxlength=\"3\" data-change=\"shortInfo\" data-keyup=\"shortInfo\" value=\"". $s ."\" />";
        	$page .= "<input name=\"planet\" size=\"3\" maxlength=\"2\" data-change=\"shortInfo\" data-keyup=\"shortInfo\" value=\"". $p ."\" />";
        	$page .= "<select name=\"planettype\" data-change=\"shortInfo\" data-keyup=\"shortInfo\">";
        	$page .= "<option value=\"1\"". (($t == 1) ? " SELECTED" : "" ) .">". $lang['fl_planet'] ." </option>";
        	$page .= "<option value=\"2\"". (($t == 2) ? " SELECTED" : "" ) .">". $lang['fl_ruins']  ." </option>";
        	$page .= "<option value=\"3\"". (($t == 3) ? " SELECTED" : "" ) .">". $lang['fl_moon'] ." </option>";
        	$page .= "</select>";
        	$page .= "</th>";
        	$page .= "</tr>";
        	$page .= "<tr height=\"20\">";
        	$page .= "<th>". $lang['fl_speed'] ."</th>";
        	$page .= "<th>";
        	$page .= "<select name=\"speed\" data-change=\"shortInfo\" data-keyup=\"shortInfo\">";
        	foreach ($speed as $a => $b) {
        		$page .= "<option value=\"".$a."\">".$b."</option>";
        	}
        	$page .= "</select> %";
        	$page .= "</th>";
        	$page .= "</tr>";

        	$page .= "<tr height=\"20\">";
        	$page .= "<th>". $lang['fl_dist'] ."</th>";
        	$page .= "<th><div id=\"distance\">-</div></th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_fltime'] ."</th>";
        	$page .= "<th><div id=\"duration\">-</div></th>";
        	$page .= "</tr><tr height=\"20\">";
        /* A faire assez rapidement (faut juste savoir comment)
        	$page .= "<th>". $lang['fl_time_go'] ."</th>";
        	$page .= "<th><font color=\"lime\"><div id=\"llegada1\"><font>". gmdate("H:i:s") ."</font></div></font></th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_time_back'] ."</th>";
        	$page .= "<th><font color=\"lime\"><div id=\"llegada2\"><font>". gmdate("H:i:s") ."</font></div></font></th>";
        	$page .= "</tr><tr height=\"20\">";
        */
        	$page .= "<th>". $lang['fl_deute_need'] ."</th>";
        	$page .= "<th><div id=\"consumption\">-</div></th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_speed_max'] ."</th>";
        	$page .= "<th><div id=\"maxspeed\">-</div></th>";
        	$page .= "</tr><tr height=\"20\">";
        	$page .= "<th>". $lang['fl_max_load'] ."</th>";
        	$page .= "<th><div id=\"storage\">-</div></th>";
        	$page .= "</tr>";

        	// Handle galaxy shortcuts.
        	$page .= "<tr height=\"20\">";
        	$page .= "<td colspan=\"2\" class=\"c\">". $lang['fl_shortcut'] ." <a href=\"index.php?page=fleetshortcut\">". $lang['fl_shortlnk'] ."</a></td>";
        	$page .= "</tr>";
        	if ($user['fleet_shortcut']) {
        		$shortcuts = explode("\r\n", $user['fleet_shortcut']);
        		$i = 0;
        		foreach ($shortcuts as $a => $b) {
        			if ($b != "") {
        				$c = explode(',', $b);
        				if ($i == 0) {
        					$page .= "<tr height=\"20\">";
        				}
        				[$g, $sy, $pl, $ty] = [(int) ($c[1] ?? 0), (int) ($c[2] ?? 0), (int) ($c[3] ?? 0), (int) ($c[4] ?? 0)];
        				$page .= "<th><a href=\"#\" data-click=\"setTarget shortInfo\" data-args=\"[". $g .",". $sy .",". $pl .",". $ty ."]\"";
        				$page .= ">". Html::escape($c[0]) ." ". $g .":". $sy .":". $pl ." ";
        				// Shortcut type label
        				// (P)lanete
        				// (D)ebris
        				// Moon (L).
        				if ($c[4] == 1) {
        					$page .= $lang['fl_shrtcup1'];
        				} elseif ($c[4] == 2) {
        					$page .= $lang['fl_shrtcup2'];
        				} elseif ($c[4] == 3) {
        					$page .= $lang['fl_shrtcup3'];
        				}
        				$page .= "</a></th>";
        				if ($i == 1) {
        					$page .= "</tr>";
        				}
        				if ($i == 1) {
        					$i = 0;
        				} else {
        					$i = 1;
        				}
        			}
        		}
        		if ($i == 1) {
        			$page .= "<th></th></tr>";
        		}
        	} else {
        		$page .= "<tr height=\"20\">";
        		$page .= "<th colspan=\"2\">". $lang['fl_noshortc'] ."</th>";
        		$page .= "</tr>";
        	}

        	$page .= "<tr height=\"20\">";
        	$page .= "<td colspan=\"2\" class=\"c\">". $lang['fl_myplanets'] ."</td>";
        	$page .= "</tr>";

        	// Handle shortcuts to the player's own colonies or planets.
        	$colonies      = PlayerPlanets::sorted( $user );
        	$currentplanet = $planetrow;
        	if (count($colonies) > 1) {
        		$i = 0;
        		$w = 0;
        		$tr = true;
        		foreach ($colonies as $row) {
        			if ($w == 0 && $tr) {
        				$page .= "<tr height=\"20\">";
        				$tr = false;
        			}
        			if ($w == 2) {
        				$page .= "</tr>";
        				$w = 0;
        				$tr = true;
        			}

        			if ($row['planet_type'] == 3) {
        				$row['name'] .= " ". $lang['fl_shrtcup3'];
        			}

        			if ($currentplanet['galaxy']      == $row['galaxy'] &&
        				$currentplanet['system']      == $row['system'] &&
        				$currentplanet['planet']      == $row['planet'] &&
        				$currentplanet['planet_type'] == $row['planet_type'] ) {

        			} else {
        				$page .= "<th><a href=\"#\" data-click=\"setTarget shortInfo\" data-args=\"[". $row['galaxy'] .",". $row['system'] .",". $row['planet'] .",". $row['planet_type'] ."]\">". Html::escape($row['name']) ." ". $row['galaxy'] .":". $row['system'] .":". $row['planet'] ."</a></th>";
        				$w++;
        				$i++;
        			}
        		}

        		if ($i % 2 != 0) {
        			$page .= "<th>&nbsp;</th></tr>";
        		} elseif ($w == 2) {
        			$page .= "</tr>";
        		}
        	} else {
        		$page .= "<th colspan=\"2\">". $lang['fl_nocolonies'] ."</th>";
        	}

        	$page .= "</tr>";
        	$page .= "<tr height=\"20\">";
        	$page .= "<td colspan=\"2\" class=\"c\">". $lang['fl_grattack'] ."</td>";
        	$page .= "</tr>";
        	$page .= "<tr height=\"20\">";
        	$page .= "<th colspan=\"2\">-</th>";
        	$page .= "</tr>";
        	$page .= "<tr height=\"20\">";
        	$page .= "<th colspan=\"2\"><input type=\"submit\" value=\"". $lang['fl_continue'] ."\" /></th>";
        	$page .= "</tr>";
        	$page .= "</table>";
        	$page .= "</div></center>";
        	$page .= "<input type=\"hidden\" name=\"target_mission\" value=\"". $target_mission ."\" />";
        	$page .= "</form>";
        	$page .= "<script nonce=\"" . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . "\">shortInfo(); </script>";

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation
        // Created by Perberos. All rights reversed (C) 2006
    }
}
