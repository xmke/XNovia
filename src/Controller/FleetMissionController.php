<?php

// Page code moved from fleet_mission.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;

final class FleetMissionController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $pricelist, $reslist;

        Language::load('fleet');

            foreach (['galaxy', 'system', 'planet', 'planettype', 'thisgalaxy', 'thissystem', 'thisplanet', 'speed'] as $field) {
                if (!isset($_POST[$field]) || !is_numeric($_POST[$field])) {
                    header('Location: index.php?page=fleet');
                    exit;
                }
            }
            if ($_POST['speed'] <= 0) {
                header('Location: index.php?page=fleet');
                exit;
            }


        	$user = Player::withTechnology($user);
        	$galaxy     = intval($_POST['galaxy']);
        	$system     = intval($_POST['system']);
        	$planet     = intval($_POST['planet']);
        	$planettype = intval($_POST['planettype']);

            $destination = Database::fetch(
                'SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ? AND planet_type = ? LIMIT 1',
                'planets', [$galaxy, $system, $planet, $planettype]
            );
            $UsedPlanet = $destination !== null;
            $YourPlanet = $UsedPlanet && $destination['id_owner'] == $user['id'];
            $missiontype = [];

        	// Determine the missions available for the target planet.
        	if ($_POST['planettype'] == "2") {
        		if (($_POST['ship209'] ?? 0) >= 1) {
        			$missiontype = array(8 => $lang['type_mission'][8]);
        		} else {
        			$missiontype = array();
        		}
        	} elseif ($_POST['planettype'] == "1" || $_POST['planettype'] == "3") {
        		if (($_POST['ship208'] ?? 0) >= 1 && !$UsedPlanet) {
        			$missiontype = array(7 => $lang['type_mission'][7]);
        		} elseif (($_POST['ship210'] ?? 0) >= 1 && !$YourPlanet) {
        			$missiontype = array(6 => $lang['type_mission'][6]);
        		}

        		if (isset($_POST['ship202']) && $_POST['ship202'] >= 1 ||
        			isset($_POST['ship203']) && $_POST['ship203'] >= 1 ||
        			isset($_POST['ship204']) && $_POST['ship204'] >= 1 ||
        			isset($_POST['ship205']) && $_POST['ship205'] >= 1 ||
        			isset($_POST['ship206']) && $_POST['ship206'] >= 1 ||
        			isset($_POST['ship207']) && $_POST['ship207'] >= 1 ||
        			($_POST['ship210'] ?? 0) >= 1 ||
        			isset($_POST['ship211']) && $_POST['ship211'] >= 1 ||
        			($_POST['ship213'] ?? 0) >= 1 ||
        			($_POST['ship214'] ?? 0) >= 1 ||
        			isset($_POST['ship215']) && $_POST['ship215'] >= 1 ||
        			($_POST['ship216'] ?? 0) >= 1) {
        			if (!$YourPlanet) {
        				$missiontype[1] = $lang['type_mission'][1];
        				$missiontype[5] = $lang['type_mission'][5];
        			}
        			$missiontype[3] = $lang['type_mission'][3];
        		}


        	} elseif (($_POST['ship209'] ?? 0) >= 1 || ($_POST['ship208'] ?? 0) >= 1) {
        		$missiontype[3] = $lang['type_mission'][3];
        	}
        	if ($YourPlanet)
        		$missiontype[4] = $lang['type_mission'][4];

        	if ( $_POST['planettype'] == 3 &&
        		(($_POST['ship214'] ?? 0)         ||
        		 ($_POST['ship213'] ?? 0))        &&
        		 !$YourPlanet              &&
        		 $UsedPlanet) {
        		$missiontype[2] = $lang['type_mission'][2];
        	}
        	if ( $_POST['planettype'] == 3 &&
               (($_POST['ship214'] ?? 0) >= 1 || ($_POST['ship216'] ?? 0) >= 1) &&
               !$YourPlanet            &&
               $UsedPlanet) {
               $missiontype[9] = $lang['type_mission'][9];
           }

        	$encodedFleet = $_POST['usedfleet'] ?? '';
        	$fleetarray = is_string($encodedFleet)
                ? \Xmke\Xnova\Common\JsonArray::decode($encodedFleet)
                : [];
        	foreach ($fleetarray as $ship => $count) {
                if (!in_array($ship, $reslist['fleet'], true) || !isset($resource[$ship]) || !is_numeric($count) || $count <= 0) {
                    header('Location: index.php?page=fleet');
                    exit;
                }
            }
            $mission       = $_POST['target_mission'] ?? 0;
        	$SpeedFactor   = Navigation::speedFactor();
        	$AllFleetSpeed = Navigation::fleetSpeeds($fleetarray, $user);
        	$GenFleetSpeed = $_POST['speed'];
        	if (empty($AllFleetSpeed)) {
        		header('Location: index.php?page=fleet');
        		exit;
        	}
        	$MaxFleetSpeed = min($AllFleetSpeed);

        	$distance      = Navigation::distance( $_POST['thisgalaxy'], $_POST['galaxy'], $_POST['thissystem'], $_POST['system'], $_POST['thisplanet'], $_POST['planet'] );
        	$duration      = Navigation::duration( $GenFleetSpeed, $MaxFleetSpeed, $distance, $SpeedFactor );
        	$consumption   = Navigation::consumption($fleetarray, $SpeedFactor, $duration, $distance, $user);

        	$MissionSelector  = "";
        	if (!empty($missiontype)) {
        		if ($planet == 16) {
        			$MissionSelector .= "<tr height=\"20\">";
        			$MissionSelector .= "<th>";
        			$MissionSelector .= "<input type=\"radio\" name=\"mission\" value=\"15\" checked=\"checked\">". $lang['type_mission'][15] ."<br /><br />";
        			$MissionSelector .= "<font color=\"red\">". $lang['fl_expe_warning'] ."</font>";
        			$MissionSelector .= "</th>";
        			$MissionSelector .= "</tr>";
        		} else {
        			$i = 0;
        			foreach ($missiontype as $a => $b) {
        				$MissionSelector .= "<tr height=\"20\">";
        				$MissionSelector .= "<th>";
        				$MissionSelector .= "<input id=\"inpuT_".$i."\" type=\"radio\" name=\"mission\" value=\"".$a."\"". ($mission == $a ? " checked=\"checked\"":"") .">";
        				$MissionSelector .= "<label for=\"inpuT_".$i."\">".$b."</label><br>";
        				$MissionSelector .= "</th>";
        				$MissionSelector .= "</tr>";
        				$i++;
        			}
        		}
        	} else {
        		$MissionSelector .= "<tr height=\"20\">";
        		$MissionSelector .= "<th>";
        		$MissionSelector .= "<font color=\"red\">". $lang['fl_bad_mission'] ."</font>";
        		$MissionSelector .= "</th>";
        		$MissionSelector .= "</tr>";
        	}

        	if       ($_POST['thisplanettype'] == 1) {
        		$TableTitle = "". $_POST['thisgalaxy'] .":". $_POST['thissystem'] .":". $_POST['thisplanet'] ." - ". $lang['fl_planet'] ."";
        	} elseif ($_POST['thisplanettype'] == 3) {
        		$TableTitle = "". $_POST['thisgalaxy'] .":". $_POST['thissystem'] .":". $_POST['thisplanet'] ." - ". $lang['fl_moon'] ."";
        	}

        	$page  = "<script src=\"scripts/fleets.js?v=" . \Xmke\Xnova\View\Asset::version() . "\">\n</script>";
        	$page .= "<script nonce=\"" . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . "\">\n";
        	$page .= "function getStorageFaktor() {\n";
        	$page .= "    return 1;\n";
        	$page .= "}\n";
        	$page .= "</script>\n";
        	$page .= "<br><center>";
        	$page .= "<form action=\"index.php?page=fleet_send\" method=\"post\">\n";
            $page .= '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">';
        	$page .= "<input type=\"hidden\" name=\"thisresource1\"  value=\"". floor($planetrow["metal"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"thisresource2\"  value=\"". floor($planetrow["crystal"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"thisresource3\"  value=\"". floor($planetrow["deuterium"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"consumption\"    value=\"". $consumption ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"dist\"           value=\"". $distance ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"thisgalaxy\"     value=\"". Html::escape($_POST["thisgalaxy"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"thissystem\"     value=\"". Html::escape($_POST["thissystem"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"thisplanet\"     value=\"". Html::escape($_POST["thisplanet"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"galaxy\"         value=\"". Html::escape($_POST["galaxy"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"system\"         value=\"". Html::escape($_POST["system"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"planet\"         value=\"". Html::escape($_POST["planet"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"thisplanettype\" value=\"". Html::escape($_POST["thisplanettype"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"planettype\"     value=\"". Html::escape($_POST["planettype"]) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"speed\"          value=\"". Html::escape($_POST['speed']) ."\" />\n";
        	$page .= "<input type=\"hidden\" name=\"usedfleet\"      value=\"". Html::escape($_POST["usedfleet"]) ."\" />\n";
        	foreach ($fleetarray as $Ship => $Count) {
        		$page .= "<input type=\"hidden\" name=\"ship". $Ship ."\"        value=\"". $Count ."\" />\n";
        		$page .= "<input type=\"hidden\" name=\"capacity". $Ship ."\"    value=\"". $pricelist[$Ship]['capacity'] ."\" />\n";
        		$page .= "<input type=\"hidden\" name=\"consumption". $Ship ."\" value=\"". Navigation::shipConsumption( $Ship, $user ) ."\" />\n";
        		$page .= "<input type=\"hidden\" name=\"speed". $Ship ."\"       value=\"". Navigation::shipSpeed($Ship, $user ) ."\" />\n";

        	}
        	$page .= "<table border=\"0\" cellpadding=\"0\" cellspacing=\"1\" width=\"519\">\n";
        	$page .= "<tbody>\n";
        	$page .= "<tr align=\"left\" height=\"20\">\n";
        	$page .= "<td class=\"c\" colspan=\"2\">". $TableTitle ."</td>\n";
        	$page .= "</tr>\n";
        	$page .= "<tr align=\"left\" valign=\"top\">\n";
        	$page .= "<th width=\"50%\">\n";
        	$page .= "<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" width=\"259\">\n";
        	$page .= "<tbody>\n";
        	$page .= "<tr height=\"20\">\n";
        	$page .= "<td class=\"c\" colspan=\"2\">". $lang['fl_mission'] ."</td>\n";
        	$page .= "</tr>\n";
        	$page .= $MissionSelector;
        	$page .= "</tbody>\n";
        	$page .= "</table>\n";
        	$page .= "</th>\n";
        	$page .= "<th>\n";
        	$page .= "<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" width=\"259\">\n";
        	$page .= "<tbody>\n";
        	$page .= "<tr height=\"20\">\n";
        	$page .= "<td colspan=\"3\" class=\"c\">". $lang['fl_resources'] ."</td>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th>". $lang['Metal'] ."</th>\n";
        	$page .= "<th><a href=\"#\" data-click=\"maxResource\" data-args=\"[&quot;1&quot;]\">". $lang['fl_selmax'] ."</a></th>\n";
        	$page .= "<th><input name=\"resource1\" alt=\"". $lang['Metal'] ." ". floor($planetrow["metal"]) ."\" size=\"10\" data-change=\"calculateTransportCapacity\" type=\"text\"></th>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th>". $lang['Crystal'] ."</th>\n";
        	$page .= "<th><a href=\"#\" data-click=\"maxResource\" data-args=\"[&quot;2&quot;]\">". $lang['fl_selmax'] ."</a></th>\n";
        	$page .= "<th><input name=\"resource2\" alt=\"". $lang['Crystal'] ." ". floor($planetrow["crystal"]) ."\" size=\"10\" data-change=\"calculateTransportCapacity\" type=\"text\"></th>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th>". $lang['Deuterium'] ."</th>\n";
        	$page .= "<th><a href=\"#\" data-click=\"maxResource\" data-args=\"[&quot;3&quot;]\">". $lang['fl_selmax'] ."</a></th>\n";
        	$page .= "<th><input name=\"resource3\" alt=\"". $lang['Deuterium'] ." ". floor($planetrow["deuterium"]) ."\" size=\"10\" data-change=\"calculateTransportCapacity\" type=\"text\"></th>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th>". $lang['fl_space_left'] ."</th>\n";
        	$page .= "<th colspan=\"2\"><div id=\"remainingresources\">-</div></th>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th colspan=\"3\"><a href=\"#\" data-click=\"maxResources\">". $lang['fl_allresources'] ."</a></th>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th colspan=\"3\">&nbsp;</th>\n";
        	$page .= "</tr>\n";

        	if ($planet == 16) {
        		$page .= "<tr height=\"20\">";
        		$page .= "<td class=\"c\" colspan=\"3\">". $lang['fl_expe_staytime'] ."</td>";
        		$page .= "</tr>";
        		$page .= "<tr height=\"20\">";
        		$page .= "<th colspan=\"3\">";
        		$page .= "<select name=\"expeditiontime\" >";
        		$page .= "<option value=\"1\">1</option>";
        		$page .= "<option value=\"2\">2</option>";
        		$page .= "</select>";
        		$page .= $lang['fl_expe_hours'];
        		$page .= "</th>";
        		$page .= "</tr>";
        	} elseif ( isset($missiontype[5]) && $missiontype[5] != '' ) {
        		$page .= "<tr height=\"20\">";
        		$page .= "<td class=\"c\" colspan=\"3\">". $lang['fl_expe_staytime'] ."</td>";
        		$page .= "</tr>";
        		$page .= "<tr height=\"20\">";
        		$page .= "<th colspan=\"3\">";
        		$page .= "<select name=\"holdingtime\" >";
        		$page .= "<option value=\"0\">0</option>";
        		$page .= "<option value=\"1\">1</option>";
        		$page .= "<option value=\"2\">2</option>";
        		$page .= "<option value=\"4\">4</option>";
        		$page .= "<option value=\"8\">8</option>";
        		$page .= "<option value=\"16\">16</option>";
        		$page .= "<option value=\"32\">32</option>";
        		$page .= "</select>";
        		$page .= $lang['fl_expe_hours'];
        		$page .= "</th>";
        		$page .= "</tr>";
        	}
        	if ($planet != MAX_PLANET_IN_SYSTEM + 1 && \Xmke\Xnova\Game\Features::enabled('insurance')) {
        		$page .= self::insuranceRows($user, $fleetarray, (int) ($destination['id_owner'] ?? 0));
        	}
        	if (\Xmke\Xnova\Game\Features::enabled('commanders')) {
        		$page .= self::commanderRows((int) $user['id']);
        	}
        	$page .= "</tbody>\n";
        	$page .= "</table>\n";
        	$page .= "</th>\n";
        	$page .= "</tr><tr height=\"20\">\n";
        	$page .= "<th colspan=\"2\"><input accesskey=\"z\" value=\"". $lang['fl_continue'] ."\" type=\"submit\"></th>\n";
        	$page .= "</tr>\n";
        	$page .= "</tbody>\n";
        	$page .= "</table>\n";
        	$page .= "</form></center>\n";

        	Page::display($page, $lang['fl_title']);

        // Updated by Chlorel. 16 Jan 2008 (String extraction, bug corrections, code uniformisation)
        // Created by Perberos. All rights reversed (C) 2006
    }

    /** Choice of the commander leading the fleet (idle commanders only). */
    private static function commanderRows(int $userId): string
    {
        global $lang;

        Language::load('commanders');
        FleetCommanders::refresh($userId);
        $idle = FleetCommanders::idle($userId);
        if ($idle === []) {
            return '';
        }
        $options = '<option value="0">' . $lang['cmd_none'] . '</option>';
        foreach ($idle as $commander) {
            $bonus = FleetCommanders::bonus($commander);
            $options .= '<option value="' . (int) $commander['id'] . '">' . Html::escape($commander['name']) . ' (' . sprintf(
                $lang['cmd_option'],
                FleetCommanders::level((int) $commander['xp']),
                round($bonus['attack'] * 100), round($bonus['speed'] * 100), round($bonus['fuel'] * 100)
            ) . ')</option>';
        }
        return "<tr height=\"20\"><td class=\"c\" colspan=\"3\">" . $lang['cmd_commander'] . "</td></tr>"
            . "<tr height=\"20\"><th colspan=\"3\"><select name=\"commander\">" . $options . "</select></th></tr>"
            . "<tr height=\"20\"><th colspan=\"3\"><small>" . $lang['cmd_fleet_hint'] . "</small></th></tr>";
    }

    /** Insurance offer of the fleet (premium quoted for this target, charged at departure). */
    private static function insuranceRows(array $user, array $fleet, int $targetOwner): string
    {
        global $lang;

        Language::load('insurance');
        $quote = FleetInsurance::quote((int) $user['id'], $fleet, $targetOwner, time());
        $premium = $quote['premium'];
        $rows = "<tr height=\"20\"><td class=\"c\" colspan=\"3\">" . $lang['ins_title'] . "</td></tr>";
        $rows .= "<tr height=\"20\"><th colspan=\"3\"><label><input type=\"checkbox\" name=\"insure\" value=\"1\"> "
            . sprintf($lang['ins_subscribe'], FleetInsurance::coverage()) . "</label></th></tr>";
        $rows .= "<tr height=\"20\"><th colspan=\"3\">" . sprintf(
            $lang['ins_premium'],
            FleetInsurance::formatRate($quote['rate']),
            Format::number($premium['metal']), Format::number($premium['crystal']), Format::number($premium['deuterium'])
        ) . "</th></tr>";
        $rows .= "<tr height=\"20\"><th colspan=\"3\"><small>" . sprintf(
            $lang['ins_factors'],
            number_format($quote['history'], 2, ',', ''),
            number_format($quote['target'], 2, ',', '')
        ) . "</small></th></tr>";
        return $rows;
    }
}
