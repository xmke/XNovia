<?php

// Page code moved from resources.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Planet\ResourceUpdate;

final class ResourcesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang;

        $Page = self::BuildResourcePage ( $user, $planetrow );
        	Page::display( $Page, $lang['Production_of_resources_in_the_planet'] );
        
    }

    private static function BuildResourcePage( $CurrentUser, $CurrentPlanet ) {
    	global $lang, $ProdGrid, $resource, $reslist, $game_config, $_POST, $MustacheEngine;

    	Language::load('resources');

    	$ResourceBodyTPL = Template::get('resources');
    	$ResourceRowTPL  = Template::get('resources_row');

    	// Moons do not produce resources.
    	if ($CurrentPlanet['planet_type'] == 3) {
    		$game_config['metal_basic_income']     = 0;
    		$game_config['crystal_basic_income']   = 0;
    		$game_config['deuterium_basic_income'] = 0;
    	}

    	$ValidList['percent'] = array (  0,  10,  20,  30,  40,  50,  60,  70,  80,  90, 100 );
    	$SubQry               = "";
    	$productionParameters = [];
    	if ($_POST) {
    		$ProductionFields = ['metal_mine', 'crystal_mine', 'deuterium_synthesizer', 'solar_plant', 'fusion_plant', 'solar_satellite'];
    		foreach ($ProductionFields as $Field) {
    			$FieldName = $Field . '_percent';
    			$Value = $_POST[$Field] ?? null;
    			if ($Value !== null && isset($CurrentPlanet[$FieldName])) {
    				if (!is_numeric($Value) || !in_array((int) $Value, $ValidList['percent'], true)) {
    					header("Location: index.php?page=overview");
    					exit;
    				}

    				$Value                        = $Value / 10;
    				$CurrentPlanet[ $FieldName ]  = $Value;
    				$SubQry .= ", " . Database::identifier($FieldName) . " = ?";
    				$productionParameters[] = $Value;
    			}
    		}
    		ResourceUpdate::update( $CurrentUser, $CurrentPlanet, time() );
    	}

    	$parse  = $lang;

    	$parse['production_level'] = 100;
    	if       ($CurrentPlanet['energy_max'] == 0 &&
    		$CurrentPlanet['energy_used'] > 0) {
    		$productionPercent = 0;
    	} elseif ($CurrentPlanet['energy_max'] >  0 &&
    		($CurrentPlanet['energy_used'] + $CurrentPlanet['energy_max']) < 0 ) {
    		$productionPercent = floor(($CurrentPlanet['energy_max']) / $CurrentPlanet['energy_used'] * 100);
    	} else {
    		$productionPercent = 100;
    	}
    	if ($productionPercent > 100) {
    		$productionPercent = 100;
    	}

    	// -------------------------------------------------------------------------------------------------------
    	// Update storage capacity.
    	$CurrentPlanet['metal_max']     = ResourceUpdate::storageCapacity($CurrentPlanet[ $resource[22] ], $CurrentUser);
    	$CurrentPlanet['crystal_max']   = ResourceUpdate::storageCapacity($CurrentPlanet[ $resource[23] ], $CurrentUser);
    	$CurrentPlanet['deuterium_max'] = ResourceUpdate::storageCapacity($CurrentPlanet[ $resource[24] ], $CurrentUser);

    	// -------------------------------------------------------------------------------------------------------
    	$parse['resource_row']               = "";
    	$CurrentPlanet['metal_perhour']      = 0;
    	$CurrentPlanet['crystal_perhour']    = 0;
    	$CurrentPlanet['deuterium_perhour']  = 0;
    	$CurrentPlanet['energy_max']         = 0;
    	$CurrentPlanet['energy_used']        = 0;
    	$BuildTemp                           = $CurrentPlanet[ 'temp_max' ];
    	foreach($reslist['prod'] as $ProdID) {
    		if ($CurrentPlanet[$resource[$ProdID]] > 0 && isset($ProdGrid[$ProdID])) {
    			$BuildLevelFactor                    = $CurrentPlanet[ $resource[$ProdID]."_percent" ];
    			$BuildLevel                          = $CurrentPlanet[ $resource[$ProdID] ];
    			$metal     = floor( $ProdGrid[$ProdID]['formula']['metal']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * ( $game_config['resource_multiplier'] ) * ( 1 + ( $CurrentUser['rpg_geologist']  * 0.05 ) ) );
    			$crystal   = floor( $ProdGrid[$ProdID]['formula']['crystal']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * ( $game_config['resource_multiplier'] ) * ( 1 + ( $CurrentUser['rpg_geologist']  * 0.05 ) ) );
    			$deuterium = floor( $ProdGrid[$ProdID]['formula']['deuterium']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * ( $game_config['resource_multiplier'] ) * ( 1 + ( $CurrentUser['rpg_geologist']  * 0.05 ) ) );
    			$energy    = floor( $ProdGrid[$ProdID]['formula']['energy']($BuildLevel, $BuildLevelFactor, $BuildTemp, (int) ($CurrentUser['energy_tech'] ?? 0)) * (float) ( $game_config['energy_multiplier'] ?? 1 ) * ( 1 + ( $CurrentUser['rpg_engineer'] * 0.05 ) ) );
    			if ($energy > 0) {
    				$CurrentPlanet['energy_max']    += $energy;
    			} else {
    				$CurrentPlanet['energy_used']   += $energy;
    			}
    			$CurrentPlanet['metal_perhour']     += $metal;
    			$CurrentPlanet['crystal_perhour']   += $crystal;
    			$CurrentPlanet['deuterium_perhour'] += $deuterium;

    			$metal                               = $metal     * 0.01 * $productionPercent;
    			$crystal                             = $crystal   * 0.01 * $productionPercent;
    			$deuterium                           = $deuterium * 0.01 * $productionPercent;
    			$energy                              = $energy    * 0.01 * $productionPercent;
    			$Field                               = $resource[$ProdID] ."_percent";
    			$CurrRow                             = array();
    			$CurrRow['name']                     = $resource[$ProdID];
    			$CurrRow['percent']                  = $CurrentPlanet[$Field];
    			$CurrRow['option'] = "";
    			for ($Option = 10; $Option >= 0; $Option--) {
    				$OptValue = $Option * 10;
    				if ($Option == $CurrRow['percent']) {
    					$OptSelected    = " selected=selected";
    				} else {
    					$OptSelected    = "";
    				}
    				$CurrRow['option'] .= "<option value=\"".$OptValue."\"".$OptSelected.">".$OptValue."%</option>";
    			}
    			$CurrRow['type']                     = $lang['tech'][$ProdID];
    			$CurrRow['level']                    = ($ProdID > 200) ? $lang['quantity'] : $lang['level'];
    			$CurrRow['level_type']               = $CurrentPlanet[ $resource[$ProdID] ];
    			$CurrRow['metal_type']               = Format::number( $metal     );
    			$CurrRow['crystal_type']             = Format::number( $crystal   );
    			$CurrRow['deuterium_type']           = Format::number( $deuterium );
    			$CurrRow['energy_type']              = Format::number( $energy    );
    			$CurrRow['metal_type']               = Format::signed( $CurrRow['metal_type']     );
    			$CurrRow['crystal_type']             = Format::signed( $CurrRow['crystal_type']   );
    			$CurrRow['deuterium_type']           = Format::signed( $CurrRow['deuterium_type'] );
    			$CurrRow['energy_type']              = Format::signed( $CurrRow['energy_type']    );

    			$parse['resource_row']              .= $MustacheEngine->render ( $ResourceRowTPL, $CurrRow );
    		}
    	}

    	$parse['Production_of_resources_in_the_planet'] =
    	str_replace('%s', $CurrentPlanet['name'], $lang['Production_of_resources_in_the_planet']);
    	if       ($CurrentPlanet['energy_max'] == 0 &&
    		$CurrentPlanet['energy_used'] > 0) {
    		$parse['production_level'] = 0;
    	} elseif ($CurrentPlanet['energy_max']  > 0 &&
    		abs($CurrentPlanet['energy_used']) > $CurrentPlanet['energy_max']) {
    		$parse['production_level'] = floor(($CurrentPlanet['energy_max']) / $CurrentPlanet['energy_used'] * 100);
    	} elseif ($CurrentPlanet['energy_max'] == 0 &&
    		abs($CurrentPlanet['energy_used']) > $CurrentPlanet['energy_max']) {
    		$parse['production_level'] = 0;
    	} else {
    		$parse['production_level'] = 100;
    	}
    	if ($parse['production_level'] > 100) {
    		$parse['production_level'] = 100;
    	}

    	$parse['metal_basic_income']     = $game_config['metal_basic_income']     * $game_config['resource_multiplier'];
    	$parse['crystal_basic_income']   = $game_config['crystal_basic_income']   * $game_config['resource_multiplier'];
    	$parse['deuterium_basic_income'] = $game_config['deuterium_basic_income'] * $game_config['resource_multiplier'];
    	$parse['energy_basic_income']    = $game_config['energy_basic_income']    * $game_config['resource_multiplier'];

    	if ($CurrentPlanet['metal_max'] < $CurrentPlanet['metal']) {
    		$parse['metal_max']         = "<font color=\"#ff0000\">";
    	} else {
    		$parse['metal_max']         = "<font color=\"#00ff00\">";
    	}
    	$parse['metal_max']            .= Format::number($CurrentPlanet['metal_max'] / 1000) ." ". $lang['k']."</font>";

    	if ($CurrentPlanet['crystal_max'] < $CurrentPlanet['crystal']) {
    		$parse['crystal_max']       = "<font color=\"#ff0000\">";
    	} else {
    		$parse['crystal_max']       = "<font color=\"#00ff00\">";
    	}
    	$parse['crystal_max']          .= Format::number($CurrentPlanet['crystal_max'] / 1000) ." ". $lang['k']."</font>";

    	if ($CurrentPlanet['deuterium_max'] < $CurrentPlanet['deuterium']) {
    		$parse['deuterium_max']     = "<font color=\"#ff0000\">";
    	} else {
    		$parse['deuterium_max']     = "<font color=\"#00ff00\">";
    	}
    	$parse['deuterium_max']        .= Format::number($CurrentPlanet['deuterium_max'] / 1000) ." ". $lang['k']."</font>";

    	$parse['metal_total']           = Format::signed( Format::number( floor( ( $CurrentPlanet['metal_perhour']     * 0.01 * $parse['production_level'] ) + $parse['metal_basic_income'])));
    	$parse['crystal_total']         = Format::signed( Format::number( floor( ( $CurrentPlanet['crystal_perhour']   * 0.01 * $parse['production_level'] ) + $parse['crystal_basic_income'])));
    	$parse['deuterium_total']       = Format::signed( Format::number( floor( ( $CurrentPlanet['deuterium_perhour'] * 0.01 * $parse['production_level'] ) + $parse['deuterium_basic_income'])));
    	$parse['energy_total']          = Format::signed( Format::number( floor( ( $CurrentPlanet['energy_max'] + $parse['energy_basic_income']    ) + $CurrentPlanet['energy_used'] ) ) );

    	$parse['daily_metal']           = floor($CurrentPlanet['metal_perhour']     * 24      * 0.01 * $parse['production_level'] + $parse['metal_basic_income']     * 24      );
    	$parse['weekly_metal']          = floor($CurrentPlanet['metal_perhour']     * 24 * 7  * 0.01 * $parse['production_level'] + $parse['metal_basic_income']     * 24 * 7  );
    	$parse['monthly_metal']         = floor($CurrentPlanet['metal_perhour']     * 24 * 30 * 0.01 * $parse['production_level'] + $parse['metal_basic_income']     * 24 * 30 );

    	$parse['daily_crystal']         = floor($CurrentPlanet['crystal_perhour']   * 24      * 0.01 * $parse['production_level'] + $parse['crystal_basic_income']   * 24      );
    	$parse['weekly_crystal']        = floor($CurrentPlanet['crystal_perhour']   * 24 * 7  * 0.01 * $parse['production_level'] + $parse['crystal_basic_income']   * 24 * 7  );
    	$parse['monthly_crystal']       = floor($CurrentPlanet['crystal_perhour']   * 24 * 30 * 0.01 * $parse['production_level'] + $parse['crystal_basic_income']   * 24 * 30 );

    	$parse['daily_deuterium']       = floor($CurrentPlanet['deuterium_perhour'] * 24      * 0.01 * $parse['production_level'] + $parse['deuterium_basic_income'] * 24      );
    	$parse['weekly_deuterium']      = floor($CurrentPlanet['deuterium_perhour'] * 24 * 7  * 0.01 * $parse['production_level'] + $parse['deuterium_basic_income'] * 24 * 7  );
    	$parse['monthly_deuterium']     = floor($CurrentPlanet['deuterium_perhour'] * 24 * 30 * 0.01 * $parse['production_level'] + $parse['deuterium_basic_income'] * 24 * 30 );

    	$parse['daily_metal']           = Format::signed(Format::number($parse['daily_metal']));
    	$parse['weekly_metal']          = Format::signed(Format::number($parse['weekly_metal']));
    	$parse['monthly_metal']         = Format::signed(Format::number($parse['monthly_metal']));

    	$parse['daily_crystal']         = Format::signed(Format::number($parse['daily_crystal']));
    	$parse['weekly_crystal']        = Format::signed(Format::number($parse['weekly_crystal']));
    	$parse['monthly_crystal']       = Format::signed(Format::number($parse['monthly_crystal']));

    	$parse['daily_deuterium']       = Format::signed(Format::number($parse['daily_deuterium']));
    	$parse['weekly_deuterium']      = Format::signed(Format::number($parse['weekly_deuterium']));
    	$parse['monthly_deuterium']     = Format::signed(Format::number($parse['monthly_deuterium']));

    	$parse['metal_storage']         = floor($CurrentPlanet['metal']     / $CurrentPlanet['metal_max']     * 100) . $lang['o/o'];
    	$parse['crystal_storage']       = floor($CurrentPlanet['crystal']   / $CurrentPlanet['crystal_max']   * 100) . $lang['o/o'];
    	$parse['deuterium_storage']     = floor($CurrentPlanet['deuterium'] / $CurrentPlanet['deuterium_max'] * 100) . $lang['o/o'];
    	$parse['metal_storage_bar']     = floor(($CurrentPlanet['metal']     / $CurrentPlanet['metal_max']     * 100) * 2.5);
    	$parse['crystal_storage_bar']   = floor(($CurrentPlanet['crystal']   / $CurrentPlanet['crystal_max']   * 100) * 2.5);
    	$parse['deuterium_storage_bar'] = floor(($CurrentPlanet['deuterium'] / $CurrentPlanet['deuterium_max'] * 100) * 2.5);

    	if ($parse['metal_storage_bar'] > (100 * 2.5)) {
    		$parse['metal_storage_bar'] = 250;
    		$parse['metal_storage_barcolor'] = '#C00000';
    	} elseif ($parse['metal_storage_bar'] > (80 * 2.5)) {
    		$parse['metal_storage_barcolor'] = '#C0C000';
    	} else {
    		$parse['metal_storage_barcolor'] = '#00C000';
    	}

    	if ($parse['crystal_storage_bar'] > (100 * 2.5)) {
    		$parse['crystal_storage_bar'] = 250;
    		$parse['crystal_storage_barcolor'] = '#C00000';
    	} elseif ($parse['crystal_storage_bar'] > (80 * 2.5)) {
    		$parse['crystal_storage_barcolor'] = '#C0C000';
    	} else {
    		$parse['crystal_storage_barcolor'] = '#00C000';
    	}

    	if ($parse['deuterium_storage_bar'] > (100 * 2.5)) {
    		$parse['deuterium_storage_bar'] = 250;
    		$parse['deuterium_storage_barcolor'] = '#C00000';
    	} elseif ($parse['deuterium_storage_bar'] > (80 * 2.5)) {
    		$parse['deuterium_storage_barcolor'] = '#C0C000';
    	} else {
    		$parse['deuterium_storage_barcolor'] = '#00C000';
    	}

    	$parse['production_level_bar'] = $parse['production_level'] * 2.5;
    	$parse['production_level']     = "{$parse['production_level']}%";
    	$parse['production_level_barcolor'] = '#00ff00';

    	// Production percentages are written only when the form changed them
    	// (this used to be an empty UPDATE on every display).
    	if ($productionParameters !== []) {
    		Database::query('UPDATE {{table}} SET ' . ltrim($SubQry, ', ') . ' WHERE universe_id = {{universe}} AND `id` = ?', 'planets', [...$productionParameters, $CurrentPlanet['id']]);
    	}

    	$page = $MustacheEngine->render( $ResourceBodyTPL, $parse );

    	return $page;
    }
}
