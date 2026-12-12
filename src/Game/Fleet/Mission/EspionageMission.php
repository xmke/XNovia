<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Score\ScoreChange;
use PDO;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Fleet\Mission\EspionageReport;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetUnits;

/** Spy on a planet with espionage probes. */
final class EspionageMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
    	global $lang, $resource;
    	if ($FleetRow['fleet_mess'] == 1) {
    		// Probes on their way back home.
    		if ($FleetRow['fleet_end_time'] <= time()) {
    			FleetArrival::restore($FleetRow, true);
    			Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']]);
    		}
    		return;
    	}
    	if ($FleetRow['fleet_start_time'] > time()) {
    		return;
    	}

    	$Ships = FleetArray::ships($FleetRow['fleet_array']);
    	$LS    = $Ships[210] ?? 0;
    	if ($LS < 1) {
    		// Nothing able to spy: just send the fleet back.
    		Database::query('UPDATE {{table}} SET `fleet_mess` = 1 WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
    		return;
    	}

    	$CurrentUserID = $FleetRow['fleet_owner'];
    	$CurrentUser   = Player::withTechnology(Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'users', [$CurrentUserID]));
    	$TargetPlanet  = Database::fetch('SELECT * FROM ' . PlanetUnits::JOIN . ' WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?', '', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);
    	$CurrentPlanet = Database::fetch('SELECT `name`, `galaxy`, `system`, `planet` FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$FleetRow['fleet_start_galaxy'], $FleetRow['fleet_start_system'], $FleetRow['fleet_start_planet'], $FleetRow['fleet_start_type']]);
    	if ($TargetPlanet === null || $CurrentUser === null || empty($TargetPlanet['id_owner'])) {
    		Database::query('UPDATE {{table}} SET `fleet_mess` = 1 WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
    		return;
    	}
    	$TargetUserID = $TargetPlanet['id_owner'];
    	// Officers for the production of the resources reported (Planet\ResourceUpdate).
    	$TargetUser   = Player::withTechnology(Player::withOfficers($TargetUserID));
    	// Units completed by the target's shipyard; its resources are kept up to date by the
    	// background worker (the planets targeted by a fleet are credited at every tick).
    	\Xmke\Xnova\Game\Shipyard::progress($TargetPlanet, $TargetUser);

    	$MaterialsInfo   = EspionageReport::section($TargetPlanet, 0, $lang['sys_spy_maretials']);
    	$PlanetFleetInfo = EspionageReport::section($TargetPlanet, 1, $lang['sys_spy_fleet']);
    	$PlanetDefenInfo = EspionageReport::section($TargetPlanet, 2, $lang['sys_spy_defenses']);
    	$PlanetBuildInfo = EspionageReport::section($TargetPlanet, 3, $lang['tech'][0]);
    	$TargetTechnInfo = EspionageReport::section($TargetUser, 4, $lang['tech'][100]);

    	$Materials       = $MaterialsInfo['String'];
    	$PlanetFleet     = $Materials . $PlanetFleetInfo['String'];
    	$PlanetDefense   = $PlanetFleet . $PlanetDefenInfo['String'];
    	$PlanetBuildings = $PlanetDefense . $PlanetBuildInfo['String'];
    	$TargetTechnos   = $PlanetBuildings . $TargetTechnInfo['String'];
    	// Chance for the defending fleet to shoot the probes down.
    	$TargetForce   = min(100, ($PlanetFleetInfo['Count'] * $LS) / 4);
    	$TargetChances = rand(0, (int) $TargetForce);
    	$SpyerChances  = rand(0, 100);
    	$ProbesLost    = $TargetChances >= $SpyerChances;
    	$MessageEnd    = Template::render('spy_report_footer', [
    		'galaxy' => (int) $FleetRow['fleet_end_galaxy'], 'system' => (int) $FleetRow['fleet_end_system'],
    		'planet' => (int) $FleetRow['fleet_end_planet'], 'type' => (int) $FleetRow['fleet_end_type'], 'mission' => $lang['type_mission'][1],
            'destroyed' => $ProbesLost, 'text' => $ProbesLost ? $lang['sys_mess_spy_destroyed'] : Language::format($lang['sys_mess_spy_lostproba'], ['chance' => (int) $TargetChances]),
    	]);
    	// Report depth depends on the probe count and the espionage technology gap.
    	$CurrentSpyLvl = (int) $CurrentUser['spy_tech'];
    	$TargetSpyLvl  = (int) $TargetUser['spy_tech'];
    	if ($TargetSpyLvl > $CurrentSpyLvl) {
    		$ST = $LS - pow($TargetSpyLvl - $CurrentSpyLvl, 2);
    	} elseif ($CurrentSpyLvl > $TargetSpyLvl) {
    		$ST = $LS + pow($CurrentSpyLvl - $TargetSpyLvl, 2);
    	} else {
    		$ST = $CurrentSpyLvl;
    	}
    	$Report = match (true) {
    		$ST <= 1 => $Materials,
    		$ST <= 2 => $PlanetFleet,
    		$ST <= 4 => $PlanetDefense,
    		$ST <= 6 => $PlanetBuildings,
    		default  => $TargetTechnos,
    	};
    	Mailbox::send($CurrentUserID, '', $FleetRow['fleet_start_time'], 0, $lang['sys_mess_qg'], $lang['sys_mess_spy_report'], $Report . $MessageEnd);

    	$TargetMessage  = $lang['sys_mess_spy_ennemyfleet'] . " " . htmlspecialchars($CurrentPlanet['name'] ?? '');
    	$TargetMessage .= " " . Links::planet($CurrentPlanet ?? ['galaxy' => $FleetRow['fleet_start_galaxy'], 'system' => $FleetRow['fleet_start_system'], 'planet' => $FleetRow['fleet_start_planet']]) . " ";
    	$TargetMessage .= $lang['sys_mess_spy_seen_at'] . " " . htmlspecialchars($TargetPlanet['name']) . " " . Links::planet($TargetPlanet) . ".";
    	Mailbox::send($TargetUserID, '', $FleetRow['fleet_start_time'], 0, $lang['sys_mess_spy_control'], $lang['sys_mess_spy_activity'], $TargetMessage);

    	if ($ProbesLost) {
    		// Destroyed probes leave a crystal debris field.
    		Database::query('UPDATE {{table}} SET `crystal` = `crystal` + ? WHERE universe_id = {{universe}} AND `id_planet` = ?;', 'galaxy', [$LS * 300, $TargetPlanet['id']]);
    		Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
    		(new ScoreChange())->unitSet($Ships, -1)->apply((int) $FleetRow['fleet_owner']);
    	} else {
    		Database::query('UPDATE {{table}} SET `fleet_mess` = 1 WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
    	}
    }
}
