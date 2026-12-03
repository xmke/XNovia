<?php

// Page code moved from infos.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\JumpGate;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Countdown;

final class InfosController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang;

        // ----------------------------------------------------------------------------------------------------------
        // List of the ships available on the moon
        //


        // ----------------------------------------------------------------------------------------------------------
        // Build the destination moon selector.
        //


        // ----------------------------------------------------------------------------------------------------------
        // Resource production table
        // Use the planet's production settings, including reduced production rates.
        // Includes the resource multiplier
        //


        // ----------------------------------------------------------------------------------------------------------
        // List the targets this unit can rapid-fire against.
        //


        // ----------------------------------------------------------------------------------------------------------
        // List the units that can rapid-fire against this unit.
        //


        // ----------------------------------------------------------------------------------------------------------
        // Build the page for the requested information.
        // Distinguish unit types and special pages.
        //


        // ----------------------------------------------------------------------------------------------------------
        // Render the page

        //

        	$gid = (int) ($_GET['gid'] ?? 0);
        	Language::load('infos');
        	if (!isset($lang['info'][$gid])) {
        		http_response_code(404);
        		exit;
        	}
        	$page = self::ShowBuildingInfoPage ($user, $planetrow, $gid);

        	Page::display($page, $lang['nfo_page_title']);
        
    }

    private static function BuildFleetListRows( $CurrentPlanet ) {
    	global $resource, $lang, $MustacheEngine;

    	$RowsTPL  = Template::get('gate_fleet_rows');
    	$CurrIdx  = 1;
    	$Result   = "";
    	for ($Ship = 300; $Ship > 200; $Ship-- ) {
    		if ($resource[$Ship] != "") {
    			if ($CurrentPlanet[$resource[$Ship]] > 0) {
    				$bloc['idx']             = $CurrIdx;
    				$bloc['fleet_id']        = $Ship;
    				$bloc['fleet_name']      = $lang['tech'][$Ship];
    				$bloc['fleet_max']       = Format::number( $CurrentPlanet[$resource[$Ship]] );
    				$bloc['gate_ship_dispo'] = $lang['gate_ship_dispo'];
    				$Result                 .= $MustacheEngine->render( $RowsTPL, $bloc );
    				$CurrIdx++;
    			}
    		}
    	}
    	return $Result;
    }

    private static function BuildJumpableMoonCombo( $CurrentUser, $CurrentPlanet ) {
    	global $resource;
    	$QrySelectMoons  = "SELECT id, `galaxy`, `system`, planet, name, jump_gate, last_jump_time FROM {{table}} WHERE universe_id = {{universe}} AND `planet_type` = '3' AND `id_owner` = ?;";
    	$MoonList        = Database::query($QrySelectMoons, 'planets', [$CurrentUser['id']]);
    	$moons           = [];
    	while ( $CurMoon = $MoonList->fetch(PDO::FETCH_ASSOC) ) {
    		if ( $CurMoon['id'] != $CurrentPlanet['id'] && $CurMoon[$resource[43]] >= 1 ) {
    			$moons[] = [
    				'id' => $CurMoon['id'],
    				'galaxy' => $CurMoon['galaxy'],
    				'system' => $CurMoon['system'],
    				'planet' => $CurMoon['planet'],
    				'name' => $CurMoon['name'],
    				'wait' => JumpGate::nextJumpWait( $CurMoon )['string'],
    			];
    		}
    	}
    	return $moons;
    }

    /**
     * Rows of the production table (template info_table_rows); $columns: need (two consumption
     * columns), range (sensor phalanx).
     */
    private static function ShowProductionTable($CurrentUser, $CurrentPlanet, $BuildID, array $columns) {
    	global $ProdGrid, $resource, $game_config;

    	$BuildLevelFactor = $CurrentPlanet[$resource[$BuildID] . "_percent"] ?? 0;
    	$BuildTemp        = $CurrentPlanet[ 'temp_max' ];
    	$CurrentBuildtLvl = $CurrentPlanet[ $resource[$BuildID] ];
    	$production       = static fn (string $type, int $level): float => $type === 'energy'
    		? (floor(($ProdGrid[$BuildID]['formula']['energy'] ?? static fn (): float => 0.0)($level, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * (float) ( $game_config['energy_multiplier'] ?? 1 )) * (1 + ($CurrentUser['rpg_engineer'] * 0.05)))
    		: (floor(($ProdGrid[$BuildID]['formula'][$type] ?? static fn (): float => 0.0)($level, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist'] * 0.05)));
    	$prodAt           = static fn (int $level): array => [1 => $production('metal', $level), 2 => $production('crystal', $level), 3 => $production('deuterium', $level), 4 => $production('energy', $level)];

    	$Prod             = $prodAt(($CurrentBuildtLvl > 0) ? (int) $CurrentBuildtLvl : 1);
    	$ActualProd       = floor($Prod[$BuildID] ?? 0);
    	$ActualNeed       = $BuildID != 12 ? floor($Prod[4]) : floor($Prod[3]);

    	$BuildStartLvl    = max(1, $CurrentBuildtLvl - 2);
    	$rows      = [];
    	$ProdFirst = 0;
    	for ( $BuildLevel = $BuildStartLvl; $BuildLevel < $BuildStartLvl + 10; $BuildLevel++ ) {
    		$bloc = $columns + ['level' => $BuildLevel, 'current' => $CurrentBuildtLvl == $BuildLevel];
    		if ($BuildID != 42) {
    			$Prod = $prodAt((int) $BuildLevel);
    			// The fusion plant makes energy and uses deuterium.
    			$made = $BuildID != 12 ? ($Prod[$BuildID] ?? 0) : $Prod[4];
    			$used = $BuildID != 12 ? $Prod[4] : $Prod[3];
    			$bloc['has_gain']        = $ProdFirst > 0;
    			$bloc['build_gain']      = Format::number(floor($made - $ProdFirst));
    			$bloc['build_prod']      = Format::number(floor($made));
    			$bloc['build_prod_diff'] = Format::signed( Format::number(floor($made - $ActualProd)) );
    			$bloc['build_need']      = Format::signed( Format::number(floor($used)) );
    			$bloc['build_need_diff'] = Format::signed( Format::number(floor($used - $ActualNeed)) );
    			if ($ProdFirst == 0) {
    				$ProdFirst = floor($made);
    			}
    		} else {
    			// Sensor phalanx special case
    			$bloc['build_range']     = ($BuildLevel * $BuildLevel) - 1;
    		}
    		$rows[] = $bloc;
    	}

    	return Template::render('info_table_rows', ['rows' => $rows]);
    }

    /** Rapid fire of the unit against others, then of others against it. */
    private static function ShowRapidFire($BuildID) {
    	global $lang, $CombatCaps;

    	$to = [];
    	$from = [];
    	for ($Type = 200; $Type < 500; $Type++) {
    		$name = $lang['tech'][$Type] ?? $lang['info'][$Type]['name'] ?? (string) $Type;
    		if (($CombatCaps[$BuildID]['sd'][$Type] ?? 0) > 1) {
    			$to[] = ['name' => $name, 'value' => $CombatCaps[$BuildID]['sd'][$Type]];
    		}
    		if (($CombatCaps[$Type]['sd'][$BuildID] ?? 0) > 1) {
    			$from[] = ['name' => $name, 'value' => $CombatCaps[$Type]['sd'][$BuildID]];
    		}
    	}
    	return Template::render('info_rapid_fire', ['to' => $to, 'from' => $from, 'nfo_rf_again' => $lang['nfo_rf_again'], 'nfo_rf_from' => $lang['nfo_rf_from']]);
    }

    private static function ShowBuildingInfoPage($CurrentUser, $CurrentPlanet, $BuildID) {
    	global $lang, $resource, $pricelist, $CombatCaps, $MustacheEngine;

    	Language::load('infos');

    	$PageTPL              = Template::get('info_buildings_general');
    	$GateTPL              = '';
    	$DestroyTPL           = '';
    	$TableColumns         = null;

    	$parse                = $lang;
    	// Base data.
    	$parse['name']        = $lang['info'][$BuildID]['name'];
    	$parse['image']       = $BuildID;
    	$parse['description'] = $lang['info'][$BuildID]['description'];

    	if       ($BuildID >=   1 && $BuildID <=   3) {
    		// Mines.
    		$PageTPL              = Template::get('info_buildings_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    		$TableColumns         = ['need' => true];
    	} elseif ($BuildID ==   4) {
    		// Centrale Solaire
    		$PageTPL              = Template::get('info_buildings_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    		$TableColumns         = ['energy' => true];
    	} elseif ($BuildID ==  12) {
    		// Centrale Fusion
    		$PageTPL              = Template::get('info_buildings_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    		$TableColumns         = ['energy' => true, 'need' => true, 'deuterium' => true];
    	} elseif ($BuildID >=  14 && $BuildID <=  32) {
    		// Batiments Generaux
    		$PageTPL              = Template::get('info_buildings_general');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    	} elseif ($BuildID ==  33) {
    		// Batiments Terraformer
    		$PageTPL              = Template::get('info_buildings_general');
    	} elseif ($BuildID ==  34) {
    		// Alliance depot.
    		$PageTPL              = Template::get('info_buildings_general');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    	} elseif ($BuildID ==  44) {
    		// Missile silo
    		$PageTPL              = Template::get('info_buildings_general');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    	} elseif ($BuildID ==  41) {
    		// Batiments lunaires
    		$PageTPL              = Template::get('info_buildings_general');
    	} elseif ($BuildID ==  42) {
    		// Phalange
    		$PageTPL              = Template::get('info_buildings_table');
    		$TableColumns         = ['range' => true];
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    	} elseif ($BuildID ==  43) {
    		// Porte de Saut
    		$PageTPL              = Template::get('info_buildings_general');
    		$GateTPL              = Template::get('gate_fleet_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    	} elseif ($BuildID >= 106 && $BuildID <= 199) {
    		// Laboratoire
    		$PageTPL              = Template::get('info_buildings_general');
    	} elseif ($BuildID >= 202 && $BuildID <= 216) {
    		// Fleet
    		$PageTPL              = Template::get('info_buildings_fleet');
    		$parse['element_typ'] = $lang['tech'][200];
    		$parse['rapid_fire']  = self::ShowRapidFire($BuildID);
    		$parse['hull_pt']     = Format::number($pricelist[$BuildID]['metal'] + $pricelist[$BuildID]['crystal']); // Points de Structure
    		$parse['shield_pt']   = Format::number($CombatCaps[$BuildID]['shield']);  // Points de Bouclier
    		$parse['attack_pt']   = Format::number($CombatCaps[$BuildID]['attack']);  // Points d'Attaque
    		$parse['capacity_pt'] = Format::number($pricelist[$BuildID]['capacity']); // Cargo capacity
    		$parse['base_speed']  = Format::number($pricelist[$BuildID]['speed']);    // Vitesse de base
    		$parse['base_conso']  = Format::number($pricelist[$BuildID]['consumption']);  // Consommation de base
    		if ($BuildID == 202) {
    			$parse['upd_speed']   = Format::number($pricelist[$BuildID]['speed2']);       // Speed with upgraded drive
    			$parse['upd_conso']   = Format::number($pricelist[$BuildID]['consumption2']); // Consumption with upgraded drive
    		} elseif ($BuildID == 211) {
    			$parse['upd_speed']   = Format::number($pricelist[$BuildID]['speed2']);       // Speed with upgraded drive
    		}
    	} elseif ($BuildID >= 401 && $BuildID <= 408) {
    		// Defenses
    		$PageTPL              = Template::get('info_buildings_defense');
    		$parse['element_typ'] = $lang['tech'][400];

    		$parse['rapid_fire']  = self::ShowRapidFire($BuildID);
    		$parse['hull_pt']     = Format::number($pricelist[$BuildID]['metal'] + $pricelist[$BuildID]['crystal']); // Points de Structure
    		$parse['shield_pt']   = Format::number($CombatCaps[$BuildID]['shield']);  // Points de Bouclier
    		$parse['attack_pt']   = Format::number($CombatCaps[$BuildID]['attack']);  // Points d'Attaque
    	} elseif ($BuildID >= 502 && $BuildID <= 503) {
    		// Misilles
    		$PageTPL              = Template::get('info_buildings_defense');
    		$parse['element_typ'] = $lang['tech'][400];
    		$parse['hull_pt']     = Format::number($pricelist[$BuildID]['metal'] + $pricelist[$BuildID]['crystal']); // Points de Structure
    		$parse['shield_pt']   = Format::number($CombatCaps[$BuildID]['shield']);  // Points de Bouclier
    		$parse['attack_pt']   = Format::number($CombatCaps[$BuildID]['attack']);  // Points d'Attaque
    	} elseif ($BuildID >= 601 && $BuildID <= 615) {
    		// Officiers
    		$PageTPL              = Template::get('info_officers_general');
    	}

    	// ---- Tableau d'evolution
    	if ($TableColumns !== null) {
    		$TableColumns       += ['need' => false, 'range' => false, 'energy' => false, 'deuterium' => false];
    		$parse['table_head']  = Template::render('info_table_head', $TableColumns + $lang);
    		$parse['table_data']  = self::ShowProductionTable ($CurrentUser, $CurrentPlanet, $BuildID, $TableColumns);
    	}

    	// Main page
    	$page  = $MustacheEngine->render($PageTPL, $parse);
    	if ($GateTPL != '') {
    		if ($CurrentPlanet[$resource[$BuildID]] > 0) {
    			$RestString               = JumpGate::nextJumpWait( $CurrentPlanet );
    			$parse['gate_start_link'] = Links::planet( $CurrentPlanet );
    			if ($RestString['value'] != 0) {
    				$parse['gate_wait']        = true;
    				$parse['gate_script_go']   = Countdown::script( "Gate", "1", $RestString['value'], false );
    			} else {
    				$parse['gate_wait']        = false;
    				$parse['gate_script_go']   = "";
    			}
    			$parse['gate_moons']      = self::BuildJumpableMoonCombo ( $CurrentUser, $CurrentPlanet );
    			$parse['gate_fleet_rows'] = self::BuildFleetListRows ( $CurrentPlanet );
    			$page .= $MustacheEngine->render($GateTPL, $parse + ['csrf_token' => Csrf::token()]);
    		}
    	}

    	if ($DestroyTPL != '') {
    		if ($CurrentPlanet[$resource[$BuildID]] > 0) {
    			// ---- Destruction
    			$NeededResources     = \Xmke\Xnova\Game\ElementCost::cost($CurrentUser, $CurrentPlanet, $BuildID, true, true);
    			$DestroyTime          = \Xmke\Xnova\Game\ElementCost::buildTime($CurrentUser, $CurrentPlanet, $BuildID) / 2;
                $parse['destroy_id'] = (int) $BuildID;
                $parse['csrf_token'] = Csrf::token();
    			$parse['levelvalue']  = $CurrentPlanet[$resource[$BuildID]]; // Level of the building to tear down
    			$parse['nfo_metal']   = $lang['Metal'];
    			$parse['nfo_crysta']  = $lang['Crystal'];
    			$parse['nfo_deuter']  = $lang['Deuterium'];
    			$parse['metal']       = Format::number($NeededResources['metal']);     // Metal cost of the teardown
    			$parse['crystal']     = Format::number($NeededResources['crystal']);   // Crystal cost of the teardown
    			$parse['deuterium']   = Format::number($NeededResources['deuterium']); // Deuterium cost of the teardown
    			$parse['destroytime'] = Format::duration($DestroyTime);                   // Teardown duration
    			// L'insert de destruction
    			$page .= $MustacheEngine->render($DestroyTPL, $parse);
    		}
    	}

    	return $page;
    }
}
