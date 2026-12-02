<?php

// Page code moved from infos.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\JumpGate;
use Xmke\Xnova\View\Html;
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
    	$Combo           = "";
    	while ( $CurMoon = $MoonList->fetch(PDO::FETCH_ASSOC) ) {
    		if ( $CurMoon['id'] != $CurrentPlanet['id'] ) {
    			$RestString = JumpGate::nextJumpWait( $CurMoon );
    			if ( $CurMoon[$resource[43]] >= 1) {
    				$Combo .= "<option value=\"". $CurMoon['id'] ."\">[". $CurMoon['galaxy'] .":". $CurMoon['system'] .":". $CurMoon['planet'] ."] ". Html::escape($CurMoon['name']) . $RestString['string'] ."</option>\n";
    			}
    		}
    	}
    	return $Combo;
    }

    private static function ShowProductionTable($CurrentUser, $CurrentPlanet, $BuildID, $Template) {
    	global $ProdGrid, $resource, $game_config, $MustacheEngine;

    	$BuildLevelFactor = $CurrentPlanet[$resource[$BuildID] . "_percent"] ?? 0;
    	$BuildTemp        = $CurrentPlanet[ 'temp_max' ];
    	$CurrentBuildtLvl = $CurrentPlanet[ $resource[$BuildID] ];

    	$BuildLevel       = ($CurrentBuildtLvl > 0) ? $CurrentBuildtLvl : 1;
    	$Prod[1]          = (floor(($ProdGrid[$BuildID]['formula']['metal'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0))     * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist']  * 0.05)));
    	$Prod[2]          = (floor(($ProdGrid[$BuildID]['formula']['crystal'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0))   * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist']  * 0.05)));
    	$Prod[3]          = (floor(($ProdGrid[$BuildID]['formula']['deuterium'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist']  * 0.05)));
    	$Prod[4]          = (floor(($ProdGrid[$BuildID]['formula']['energy'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * (float) ( $game_config['energy_multiplier'] ?? 1 )) * (1 + ($CurrentUser['rpg_engineer'] * 0.05)));
    	$BuildLevel       = "";

    	$ActualProd       = floor($Prod[$BuildID] ?? 0);
    	if ($BuildID != 12) {
    		$ActualNeed       = floor($Prod[4]);
    	} else {
    		$ActualNeed       = floor($Prod[3]);
    	}

    	$BuildStartLvl    = $CurrentBuildtLvl - 2;
    	if ($BuildStartLvl < 1) {
    		$BuildStartLvl = 1;
    	}
    	$Table     = "";
    	$ProdFirst = 0;
    	for ( $BuildLevel = $BuildStartLvl; $BuildLevel < $BuildStartLvl + 10; $BuildLevel++ ) {
    		if ($BuildID != 42) {
    			$Prod[1] = (floor(($ProdGrid[$BuildID]['formula']['metal'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0))     * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist']  * 0.05)));
    			$Prod[2] = (floor(($ProdGrid[$BuildID]['formula']['crystal'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0))   * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist']  * 0.05)));
    			$Prod[3] = (floor(($ProdGrid[$BuildID]['formula']['deuterium'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * $game_config['resource_multiplier']) * (1 + ($CurrentUser['rpg_geologist']  * 0.05)));
    			$Prod[4] = (floor(($ProdGrid[$BuildID]['formula']['energy'] ?? static fn (): float => 0.0)($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * (float) ( $game_config['energy_multiplier'] ?? 1 )) * (1 + ($CurrentUser['rpg_engineer'] * 0.05)));

    			$bloc['build_lvl']       = ($CurrentBuildtLvl == $BuildLevel) ? "<font color=\"#ff0000\">".$BuildLevel."</font>" : $BuildLevel;
    			if ($ProdFirst > 0) {
    				if ($BuildID != 12) {
    					$bloc['build_gain']      = "<font color=\"lime\">(". Format::number(floor($Prod[$BuildID] - $ProdFirst)) .")</font>";
    				} else {
    					$bloc['build_gain']      = "<font color=\"lime\">(". Format::number(floor($Prod[4] - $ProdFirst)) .")</font>";
    				}
    			} else {
    				$bloc['build_gain']      = "";
    			}
    			if ($BuildID != 12) {
    				$bloc['build_prod']      = Format::number(floor($Prod[$BuildID] ?? 0));
    				$bloc['build_prod_diff'] = Format::signed( Format::number(floor($Prod[$BuildID] - $ActualProd)) );
    				$bloc['build_need']      = Format::signed( Format::number(floor($Prod[4])) );
    				$bloc['build_need_diff'] = Format::signed( Format::number(floor($Prod[4] - $ActualNeed)) );
    			} else {
    				$bloc['build_prod']      = Format::number(floor($Prod[4]));
    				$bloc['build_prod_diff'] = Format::signed( Format::number(floor($Prod[4] - $ActualProd)) );
    				$bloc['build_need']      = Format::signed( Format::number(floor($Prod[3])) );
    				$bloc['build_need_diff'] = Format::signed( Format::number(floor($Prod[3] - $ActualNeed)) );
    			}
    			if ($ProdFirst == 0) {
    				if ($BuildID != 12) {
    					$ProdFirst = floor($Prod[$BuildID] ?? 0);
    				} else {
    					$ProdFirst = floor($Prod[4]);
    				}
    			}
    		} else {
    			// Sensor phalanx special case
    			$bloc['build_lvl']       = ($CurrentBuildtLvl == $BuildLevel) ? "<font color=\"#ff0000\">".$BuildLevel."</font>" : $BuildLevel;
    			$bloc['build_range']     = ($BuildLevel * $BuildLevel) - 1;
    		}
    		$Table    .= $MustacheEngine->render($Template, $bloc);
    	}

    	return $Table;
    }

    private static function ShowRapidFireTo($BuildID) {
    	global $lang, $CombatCaps;
    	$ResultString = "";
    	for ($Type = 200; $Type < 500; $Type++) {
    		if (($CombatCaps[$BuildID]['sd'][$Type] ?? 0) > 1) {
    			$ResultString .= $lang['nfo_rf_again']. " ". ($lang['tech'][$Type] ?? $lang['info'][$Type]['name'] ?? (string) $Type) ." <font color=\"#00ff00\">".$CombatCaps[$BuildID]['sd'][$Type]."</font><br>";
    		}
    	}
    	return $ResultString;
    }

    private static function ShowRapidFireFrom($BuildID) {
    	global $lang, $CombatCaps;

    	$ResultString = "";
    	for ($Type = 200; $Type < 500; $Type++) {
    		if (($CombatCaps[$Type]['sd'][$BuildID] ?? 0) > 1) {
    			$ResultString .= $lang['nfo_rf_from']. " ". ($lang['tech'][$Type] ?? $lang['info'][$Type]['name'] ?? (string) $Type) ." <font color=\"#ff0000\">".$CombatCaps[$Type]['sd'][$BuildID]."</font><br>";
    		}
    	}
    	return $ResultString;
    }

    private static function ShowBuildingInfoPage($CurrentUser, $CurrentPlanet, $BuildID) {
    	global $lang, $resource, $pricelist, $CombatCaps, $MustacheEngine;

    	Language::load('infos');

    	$PageTPL              = Template::get('info_buildings_general');
    	$GateTPL              = '';
    	$DestroyTPL           = '';
    	$TableHeadTPL         = '';

    	$parse                = $lang;
    	// Base data.
    	$parse['name']        = $lang['info'][$BuildID]['name'];
    	$parse['image']       = $BuildID;
    	$parse['description'] = $lang['info'][$BuildID]['description'];

    	if       ($BuildID >=   1 && $BuildID <=   3) {
    		// Mines.
    		$PageTPL              = Template::get('info_buildings_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    		$TableHeadTPL         = "<tr><td class=\"c\">{{{nfo_level}}}</td><td class=\"c\">{{{nfo_prod_p_hour}}}</td><td class=\"c\">{{{nfo_difference}}}</td><td class=\"c\">{{{nfo_used_energy}}}</td><td class=\"c\">{{{nfo_difference}}}</td></tr>";
    		$TableTPL             = "<tr><th>{{{build_lvl}}}</th><th>{{{build_prod}}} {{{build_gain}}}</th><th>{{{build_prod_diff}}}</th><th>{{{build_need}}}</th><th>{{{build_need_diff}}}</th></tr>";
    	} elseif ($BuildID ==   4) {
    		// Centrale Solaire
    		$PageTPL              = Template::get('info_buildings_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    		$TableHeadTPL         = "<tr><td class=\"c\">{{{nfo_level}}}</td><td class=\"c\">{{{nfo_prod_energy}}}</td><td class=\"c\">{{{nfo_difference}}}</td></tr>";
    		$TableTPL             = "<tr><th>{{{build_lvl}}}</th><th>{{{build_prod}}} {{{build_gain}}}</th><th>{{{build_prod_diff}}}</th></tr>";
    	} elseif ($BuildID ==  12) {
    		// Centrale Fusion
    		$PageTPL              = Template::get('info_buildings_table');
    		$DestroyTPL           = Template::get('info_buildings_destroy');
    		$TableHeadTPL         = "<tr><td class=\"c\">{{{nfo_level}}}</td><td class=\"c\">{{{nfo_prod_energy}}}</td><td class=\"c\">{{{nfo_difference}}}</td><td class=\"c\">{{{nfo_used_deuter}}}</td><td class=\"c\">{{{nfo_difference}}}</td></tr>";
    		$TableTPL             = "<tr><th>{{{build_lvl}}}</th><th>{{{build_prod}}} {{{build_gain}}}</th><th>{{{build_prod_diff}}}</th><th>{{{build_need}}}</th><th>{{{build_need_diff}}}</th></tr>";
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
    		$TableHeadTPL         = "<tr><td class=\"c\">{{{nfo_level}}}</td><td class=\"c\">{{{nfo_range}}}</td></tr>";
    		$TableTPL             = "<tr><th>{{{build_lvl}}}</th><th>{{{build_range}}}</th></tr>";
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
    		$parse['rf_info_to']  = self::ShowRapidFireTo ($BuildID);   // Rapid Fire vers
    		$parse['rf_info_fr']  = self::ShowRapidFireFrom ($BuildID); // Rapid Fire de
    		$parse['hull_pt']     = Format::number($pricelist[$BuildID]['metal'] + $pricelist[$BuildID]['crystal']); // Points de Structure
    		$parse['shield_pt']   = Format::number($CombatCaps[$BuildID]['shield']);  // Points de Bouclier
    		$parse['attack_pt']   = Format::number($CombatCaps[$BuildID]['attack']);  // Points d'Attaque
    		$parse['capacity_pt'] = Format::number($pricelist[$BuildID]['capacity']); // Cargo capacity
    		$parse['base_speed']  = Format::number($pricelist[$BuildID]['speed']);    // Vitesse de base
    		$parse['base_conso']  = Format::number($pricelist[$BuildID]['consumption']);  // Consommation de base
    		if ($BuildID == 202) {
    			$parse['upd_speed']   = "<font color=\"yellow\">(". Format::number($pricelist[$BuildID]['speed2']) .")</font>";       // Speed with upgraded drive
    			$parse['upd_conso']   = "<font color=\"yellow\">(". Format::number($pricelist[$BuildID]['consumption2']) .")</font>"; // Consumption with upgraded drive
    		} elseif ($BuildID == 211) {
    			$parse['upd_speed']   = "<font color=\"yellow\">(". Format::number($pricelist[$BuildID]['speed2']) .")</font>";       // Speed with upgraded drive
    		}
    	} elseif ($BuildID >= 401 && $BuildID <= 408) {
    		// Defenses
    		$PageTPL              = Template::get('info_buildings_defense');
    		$parse['element_typ'] = $lang['tech'][400];

    		$parse['rf_info_to']  = self::ShowRapidFireTo ($BuildID);   // Rapid Fire vers
    		$parse['rf_info_fr']  = self::ShowRapidFireFrom ($BuildID); // Rapid Fire de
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
    	if ($TableHeadTPL != '') {
    		$parse['table_head']  = $MustacheEngine->render($TableHeadTPL, $lang);
    		$parse['table_data']  = self::ShowProductionTable ($CurrentUser, $CurrentPlanet, $BuildID, $TableTPL);
    	}

    	// Main page
    	$page  = $MustacheEngine->render($PageTPL, $parse);
    	if ($GateTPL != '') {
    		if ($CurrentPlanet[$resource[$BuildID]] > 0) {
    			$RestString               = JumpGate::nextJumpWait( $CurrentPlanet );
    			$parse['gate_start_link'] = Links::planet( $CurrentPlanet );
    			if ($RestString['value'] != 0) {
    				$parse['gate_time_script'] = Countdown::script( "Gate", "1", $RestString['value'], true );
    				$parse['gate_wait_time']   = "<div id=\"bxx". "Gate" . "1" ."\"></div>";
    				$parse['gate_script_go']   = Countdown::script( "Gate", "1", $RestString['value'], false );
    			} else {
    				$parse['gate_time_script'] = "";
    				$parse['gate_wait_time']   = "";
    				$parse['gate_script_go']   = "";
    			}
    			$parse['gate_dest_moons'] = self::BuildJumpableMoonCombo ( $CurrentUser, $CurrentPlanet );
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
