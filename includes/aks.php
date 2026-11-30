<?php
/**
 * This file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

set_time_limit(360);

function getshipids ($array, $pricelist, $techs) {
	$return = array();

	foreach ($array as $id => $arrayx) {
		foreach ($arrayx as $shipId => $arrays) {
			$count = $arrays['anzahl'];

			for ($k = 0; $k < $count; $k++) {
				$return['a'][$id . "|" . $shipId . "|" . $k] = $id . "|" . $shipId . "|" . $k;
				$return['c'][$id][$shipId][$k] = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) / 10 * (1 + ($techs[$id]['panzerung'] / 10)));
				$return['d'][$id][$shipId][$k] = ($pricelist[$shipId]['shield'] + $pricelist[$shipId]['shield'] * $techs[$id]['schilde'] / 10);
			}

			$return['b'][$id][$shipId] = $shipId;
		}
	}

	return $return;
}

function RemoveDuplicateValues($originalArray) {
	$originalArray = array_unique($originalArray);
	$i = 0;

	foreach($originalArray as $value) {
		$uniqueArray[$i] = $value;
		$i++;
	}

	return $uniqueArray;
}

function GetFullUnitName ($id) {
	switch ($id) {
		case '401':
			$name = "Lanceur de Missille";
			break;
		case '402':
			$name = "Canon Magn&eacute;tique";
			break;
		case '403':
			$name = "Batterie Electromagn&eacute;tique";
			break;
		case '404':
			$name = "Canon de Gauss";
			break;
		case '405':
			$name = "Lanceur Ionique";
			break;
		case '406':
			$name = "Lanceur de plasma";
			break;
		case '407':
			$name = "Petit bouclier";
			break;
		case '408':
			$name = "Grand bouclier";
			break;
		default:
			$name = "N/A";
	}

	return $name;
}

function getnamebyid ($id) {
	switch ($id) {
		case '202':
			$name = "Petit Remorqeur";
			break;
		case '203':
			$name = "Gros Remorqeur";
			break;
		case '204':
			$name = "Intercepteur L&eacute;ger";
			break;
		case '205':
			$name = "Intercepteur Lourd";
			break;
		case '206':
			$name = "Corvette l&eacute;g&egrave;re";
			break;
		case '207':
			$name = "Corvette Lourde.";
			break;
		case '208':
			$name = "Colonisateur";
			break;
		case '209':
			$name = "Recycleur";
			break;
		case '210':
			$name = "Sonde d espionnage";
			break;
		case '211':
			$name = "Bombardier";
			break;
		case '212':
			$name = "Panneau solaire";
			break;
		case '213':
			$name = "Fr&eacute;gate Lourde";
			break;
		case '214':
			$name = "Vaisseau M&egrave;re";
			break;
		case '215':
			$name = "Schlachtkr.";
			break;
		case '401':
			$name = "Rak.";
			break;
		case '402':
			$name = "L.Laser";
			break;
		case '403':
			$name = "S.Laser";
			break;
		case '404':
			$name = "Gau&szlig;";
			break;
		case '405':
			$name = "Ion.W";
			break;
		case '406':
			$name = "Plasma";
			break;
		case '407':
			$name = "S.Kuppel";
			break;
		case '408':
			$name = "GS.Kuppel";
			break;
		default:
			$name = "N/A";
	}

	return $name;
}

function SimulateLegacyCombat($attackerData, $defenderData, $attackerShips, $defenderShips, $attackerTechnologies, $defenderTechnologies, $resources, $pricelist) {
	$mtime = microtime();
	$mtime = explode(" ", $mtime);
	$mtime = $mtime[1] + $mtime[0];
	$starttime = $mtime;
	// RapidFire Start
	$rapidfire = array(202 =>
		array(210 => 5,
			212 => 5
			),
		203 =>
		array(210 => 5,
			212 => 5
			),
		204 =>
		array(210 => 5,
			212 => 5
			),
		205 =>
		array(202 => 3,
			210 => 5,
			212 => 5

			),
		206 =>
		array(204 => 6,
			210 => 5,
			212 => 5,
			401 => 10
			),
		207 =>
		array(210 => 5,
			212 => 5
			),
		208 =>
		array(210 => 5,
			212 => 5
			),
		209 =>
		array(210 => 5,
			212 => 5
			),
		211 =>
		array(210 => 5,
			212 => 5,
			401 => 20,
			402 => 20,
			403 => 10,
			405 => 10
			),
		213 =>
		array(210 => 5,
			212 => 5,
			215 => 2,
			402 => 10
			),
		214 =>
		array(210 => 1250,
			212 => 1250,
			202 => 250,
			203 => 250,
			204 => 200,
			205 => 100,
			206 => 33,
			207 => 30,
			208 => 250,
			209 => 250,
			211 => 25,
			213 => 5,
			215 => 15,
			401 => 200,
			402 => 200,
			403 => 100,
			404 => 50,
			405 => 100
			),
		215 =>
		array(202 => 3,
			203 => 3,
			205 => 4,
			206 => 4,
			207 => 7,
			210 => 5,
			212 => 5
			)
		);
	// End of rapid fire setup.

	function pretty_number($n, $floor = true) {
		if ($floor) {
			$n = floor($n);
		}
		return number_format($n, 0, ",", ".");
	}

	$round = array();
	$attackerShields = array();
	$defenderShields = array();

	$attackerHull = array();
	$defenderHull = array();

	$initialAttackerShips = $attackerShips;

	$initialDefenderShips = $defenderShips;

	foreach ($attackerShips as $id => $arrayx) {
		foreach ($arrayx as $shipId => $array) {
			$count = $array['anzahl'];

			for ($i = 0; $i < $count; $i++) {
				$attackerHull[$id][$shipId][$i] = ((($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) / 10) * (1 + ($attackerTechnologies[$id]['panzerung'] / 10)));
			}
		}
	}

	foreach ($defenderShips as $shipId => $arrayx) {
		foreach ($arrayx as $shipId => $array) {
			$count = $array['anzahl'];

			for ($i = 0; $i < $count; $i++) {
				$defenderHull[$id][$shipId][$i] = ((($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) / 10) * (1 + ($defenderTechnologies[$id]['panzerung'] / 10)));
			}
		}
	}

	$initialization = array();

	foreach ($attackerShips as $id => $arrayx) {
		foreach ($arrayx as $shipId => $array) {
			$initialization['angreifer']['waffen'][$id][$shipId] = ($pricelist[$shipId]['attack'] + $pricelist[$shipId]['attack'] * ($attackerTechnologies[$id]['waffen'] / 10));
			$initialization['angreifer']['huelle'][$id][$shipId] = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) / 10 * (1 + ($attackerTechnologies[$id]['panzerung'] / 10)));
			$initialization['angreifer']['schilde'][$id][$shipId] = ($pricelist[$shipId]['shield'] + $pricelist[$shipId]['shield'] * $attackerTechnologies[$id]['schilde'] / 10);
		}
	}

	foreach ($defenderShips as $id => $arrayx) {
		foreach ($arrayx as $shipId => $array) {
			$initialization['verteidiger']['waffen'][$id][$shipId] = ($pricelist[$shipId]['attack'] + $pricelist[$shipId]['attack'] * ($defenderTechnologies[$id]['waffen'] / 10));
			$initialization['verteidiger']['huelle'][$id][$shipId] = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) / 10 * (1 + ($defenderTechnologies[$id]['panzerung'] / 10)));
			$initialization['verteidiger']['schilde'][$id][$shipId] = ($pricelist[$shipId]['shield'] + $pricelist[$shipId]['shield'] * $defenderTechnologies[$id]['schilde'] / 10);
		}
	}

	$parse = getshipids($attackerShips, $pricelist, $attackerTechnologies);
	$attackerHull = $parse['c'];

	$parse = getshipids($defenderShips, $pricelist, $defenderTechnologies);
	$defenderHull = $parse['c'];

	$lastRound = 0;

	for ($i = 1; $i < 8; $i++) {
		// $i is the round index.
		$randomAttackers = array();
		$randomDefenders = array();

		$parse = getshipids($attackerShips, $pricelist, $attackerTechnologies);
		$randomAttackers['a'] = $parse['a'];
		$attackerShields = $parse['d'];

		$parse = getshipids($defenderShips, $pricelist, $defenderTechnologies);
		$randomDefenders['a'] = $parse['a'];
		$defenderShields = $parse['d'];

		$round[$i]['angreifer']['schiffe'] = $attackerShips;
		$round[$i]['angreifer']['schilde_weg'] = 0;
		$round[$i]['angreifer']['schuesse'] = 0;
		$round[$i]['angreifer']['schusskraft'] = 0;

		$round[$i]['verteidiger']['schiffe'] = $defenderShips;
		$round[$i]['verteidiger']['schilde_weg'] = 0;
		$round[$i]['verteidiger']['schuesse'] = 0;
		$round[$i]['verteidiger']['schusskraft'] = 0;
		$lastRound++;

		if (count($randomDefenders['a']) == 0 || count($randomAttackers['a']) == 0) {
			$lastRound = $i;
			$killed = 1;

			if (count($randomDefenders['a']) == 0 && count($randomAttackers['a']) == 0) {
				$outcome = 1; // = Unentscheiden
			} elseif (count($randomDefenders['a']) == 0) {
				$outcome = 2; // = Angreifer

			} elseif (count($randomAttackers['a']) == 0) {
				$outcome = 3; // = Verteidiger

			}
			break;
		}

		$destroyedAttackerUnits = array();
		$destroyedDefenderUnits = array();

		foreach ($round[$i]['angreifer']['schiffe'] as $id => $arrayx) {
			foreach ($arrayx as $shipId => $array) {
				$count = $array['anzahl'];

				for ($j = 0; $j < $count; $j++) {
					$rapidfireCount = 0;

					$fire = true;

					while ($fire == true) {
						$fire = false;

						$hullDamage = 0;
						$rapidfire_vs = 0;
						$ship_rapidfire = false;

						$temp = array();
						$ids = array();

						if (count($randomDefenders['a']) == 0) {
							$killed1 = 1;
						}

						if ($killed1 != 1) {
							foreach ($randomDefenders['a'] as $xid => $array) {
								$explode = explode("|", $xid);
								$xid = $explode[0];
								$shipid = $explode[1];

								$ids[$xid] = $xid;

								$temp[$xid][$shipid] = $shipid;
							}

							sort($ids);

							foreach ($ids as $idx) {
								if (count($temp[$idx]) <= 0) {
									unset($randomDefenders['a'][$idx]);
								}
							}

							srand((float) microtime() * 10000000);

							$rand = @array_rand($randomDefenders['a']);
							$explode = explode("|", $rand);
							$targetShotsById = $explode[0];
							$shotsById = $explode[1];
							$selected_ships = $randomDefenders['a'][$rand];

							$randomIndex = $explode[2];
							$selected_ship = $explode[2];
						}

						$firepower = ($pricelist[$shipId]['attack'] + $pricelist[$shipId]['attack'] * ($attackerTechnologies[$id]['waffen'] / 10));

						$round[$i]['angreifer']['schuesse']++;

						$round[$i]['angreifer']['schusskraft'] += $firepower;

						if ($killed1 != 1) {
							$shipShields = $defenderShields[$targetShotsById][$shotsById][$selected_ship];

							if ($firepower <= ($initialization['verteidiger']['schilde'][$targetShotsById][$shotsById] / 100)) {
								$round[$i]['verteidiger']['schilde_weg'] += $firepower;
								$hullDamage = 0;
							} else {
								if ($firepower > $shipShields) {
									$round[$i]['verteidiger']['schilde_weg'] += $shipShields;
									$defenderShields[$targetShotsById][$shotsById][$selected_ship] = 0;

									$hullDamage = ($firepower - $shipShields);
								} else {
									$hullDamage = 0;
									$defenderShields[$targetShotsById][$shotsById][$selected_ship] -= $firepower;
									$round[$i]['verteidiger']['schilde_weg'] += $firepower;
								}

								if ($hullDamage > 0) {
									$defenderHull[$targetShotsById][$shotsById][$selected_ship] -= $firepower;

									if ($defenderHull[$targetShotsById][$shotsById][$selected_ship] <= 0) {
										$destroyedDefenderUnits[] = $rand . "*XXXX*" . $shotsById . "*XXXX*" . $targetShotsById;
										$rapidfire_vs = $shotsById;
										$ship_rapidfire = true;
									} else {
										if ($defenderHull[$targetShotsById][$shotsById][$selected_ship] < 0)
											$defenderHull[$targetShotsById][$shotsById][$selected_ship] = 0;

										unset($initialHull);
										unset($percent);
										unset($onePercent);

										$initialHull = $initialization['verteidiger']['huelle'][$targetShotsById][$shotsById];

										$onePercent = ($initialHull / 100);

										$percent = (100 - round($defenderHull[$targetShotsById][$shotsById][$selected_ship] / $onePercent));

										$randomIndex = mt_rand(1, 100);

										if ($percent >= 30) {
											if ($percent <= $randomIndex) {
												$destroyedDefenderUnits[] = $rand . "*XXXX*" . $shotsById . "*XXXX*" . $targetShotsById;

												$rapidfire_vs = $shotsById;

												$ship_rapidfire = true;
											}
										}
									}
								}

								if ($ship_rapidfire) {
									if ($rapidfire[$shipId][$rapidfire_vs] > 0 && $rapidfireCount <= 1250) {
										$rapidfire_ = 100 * ($rapidfire[$shipId][$rapidfire_vs] - 1) / $rapidfire[$shipId][$rapidfire_vs];

										$randomIndex = mt_rand(1, 100);

										if ($randomIndex <= $rapidfire_) {
											$fire = true;
										}
									} else
										$fire = false;
								} else
									$fire = false;
							}
						}
					}
				}
			}
		}
		// ##############
		foreach ($round[$i]['verteidiger']['schiffe'] as $id => $arrayx) {
			foreach ($arrayx as $shipId => $array) {
				$count = $array['anzahl'];

				for ($j = 0; $j < $count; $j++) {
					$rapidfireCount = 0;

					$fire = true;

					while ($fire == true) {
						$fire = false;

						$hullDamage = 0;
						$rapidfire_vs = 0;
						$ship_rapidfire = false;

						$temp = array();
						$ids = array();

						if (count($randomAttackers['a']) == 0) {
							$killed1 = 1;
						}

						if ($killed1 != 1) {
							foreach ($randomAttackers['a'] as $xid => $array) {
								$explode = explode("|", $xid);
								$xid = $explode[0];
								$shipid = $explode[1];

								$ids[$xid] = $xid;

								$temp[$xid][$shipid] = $shipid;
							}

							sort($ids);

							foreach ($ids as $idx) {
								if (count($temp[$idx]) <= 0) {
									unset($randomAttackers['a'][$idx]);
								}
							}

							srand((float) microtime() * 10000000);

							$rand = @array_rand($randomAttackers['a']);
							$explode = explode("|", $rand);
							$targetShotsById = $explode[0];
							$shotsById = $explode[1];
							$selected_ships = $randomAttackers['a'][$rand];

							$randomIndex = $explode[2];
							$selected_ship = $explode[2];
						}

						$firepower = ($pricelist[$shipId]['attack'] + $pricelist[$shipId]['attack'] * ($defenderTechnologies[$id]['waffen'] / 10));

						$round[$i]['verteidiger']['schuesse']++;

						$round[$i]['verteidiger']['schusskraft'] += $firepower;

						if ($killed1 != 1) {
							$shipShields = $attackerShields[$targetShotsById][$shotsById][$selected_ship];

							if ($firepower <= ($initialization['angreifer']['schilde'][$targetShotsById][$shotsById] / 100)) {
								$round[$i]['angreifer']['schilde_weg'] += $firepower;
								$hullDamage = 0;
							} else {
								if ($firepower > $shipShields) {
									$round[$i]['angreifer']['schilde_weg'] += $shipShields;
									$attackerShields[$targetShotsById][$shotsById][$selected_ship] = 0;

									$hullDamage = ($firepower - $shipShields);
								} else {
									$hullDamage = 0;
									$attackerShields[$targetShotsById][$shotsById][$selected_ship] -= $firepower;
									$round[$i]['angreifer']['schilde_weg'] += $firepower;
								}

								if ($hullDamage > 0) {
									$attackerHull[$targetShotsById][$shotsById][$selected_ship] -= $firepower;

									if ($attackerHull[$targetShotsById][$shotsById][$selected_ship] <= 0) {
										$destroyedAttackerUnits[] = $rand . "*XXXX*" . $shotsById . "*XXXX*" . $targetShotsById;
										$rapidfire_vs = $shotsById;
										$ship_rapidfire = true;
									} else {
										if ($attackerHull[$targetShotsById][$shotsById][$selected_ship] < 0)
											$attackerHull[$targetShotsById][$shotsById][$selected_ship] = 0;

										unset($initialHull);
										unset($percent);
										unset($onePercent);

										$initialHull = $initialization['angreifer']['huelle'][$targetShotsById][$shotsById];

										$onePercent = ($initialHull / 100);

										$percent = (100 - round($attackerHull[$targetShotsById][$shotsById][$selected_ship] / $onePercent));

										$randomIndex = mt_rand(1, 100);

										if ($percent >= 30) {
											if ($percent <= $randomIndex) {
												$destroyedAttackerUnits[] = $rand . "*XXXX*" . $shotsById . "*XXXX*" . $targetShotsById;

												$rapidfire_vs = $shotsById;

												$ship_rapidfire = true;
											}
										}
									}
								}

								if ($ship_rapidfire) {
									if ($rapidfire[$shipId][$rapidfire_vs] > 0 && $rapidfireCount <= 1250) {
										$rapidfire_ = 100 * ($rapidfire[$shipId][$rapidfire_vs] - 1) / $rapidfire[$shipId][$rapidfire_vs];

										$randomIndex = mt_rand(1, 100);

										if ($randomIndex <= $rapidfire_) {
											$fire = true;
										}
									} else
										$fire = false;
								} else
									$fire = false;
							}
						}
					}
				}
			}
		}
		// #############
		$destroyedDefenderUnits = RemoveDuplicateValues($destroyedDefenderUnits);
		$destroyedAttackerUnits = RemoveDuplicateValues($destroyedAttackerUnits);

		if (count($destroyedDefenderUnits) > 0) {
			foreach ($destroyedDefenderUnits as $number => $contents) {
				$split = explode("*XXXX*", $contents);

				unset($randomDefenders['a'][$split[0]]);
				$defenderShips[$split[2]][$split[1]]['anzahl']--;
			}
		}

		if (count($destroyedAttackerUnits) > 0) {
			foreach ($destroyedAttackerUnits as $number => $contents) {
				$split = explode("*XXXX*", $contents);
				unset($randomAttackers['a'][$split[0]]);
				$attackerShips[$split[2]][$split[1]]['anzahl']--;
			}
		}

		if ($killed1 == 1 || $killed2 == 1)
			$killed = 1;
	}


	$output = '<html>
<HEAD>
<LINK rel="stylesheet" type="text/css" href="skins/epicblue/formate.css">
  <meta http-equiv="content-type" content="text/html; charset=ISO-8859-1" />
  <TITLE>Notizen</TITLE>
</HEAD>
<BODY>
<div id="overDiv"></div>
<table width="99%">
   <tr>
    <td>
	Folgende Flotten stehen sich um ' . date("m-d H:i:s") . ' gegen&uuml;ber:
	<br>
';

	$roundIndex = 0;

	$attackerRounds = array();
	$defenderRounds = array();

	foreach ($round as $roundId) {
		$roundIndex++;

		$attacker = $roundId['angreifer'];
		$defender = $roundId['verteidiger'];

		$attackerFullyDestroyed = true;
		$attackerSurvived = array();

		$defenderFullyDestroyed = true;
		$defenderSurvived = array();

		foreach ($attacker as $types => $array) {
			if ($types == "schiffe") {
				for ($i = 1; $i <= count($array); $i++) {
					$attackerRounds[$roundIndex][$i]['typ'] = "<th>Typ</th>";
					$attackerRounds[$roundIndex][$i]['anz'] = "<th>Anz.</th>";
					$attackerRounds[$roundIndex][$i]['waffen'] = "<th>Bewaff.</th>";
					$attackerRounds[$roundIndex][$i]['schilde'] = "<th>Schilde</th>";
					$attackerRounds[$roundIndex][$i]['huelle'] = "<th>H&uuml;lle</th>";
				}

				foreach ($array as $id => $ships) {
					foreach ($ships as $shipId => $xarray) {
						$count = $xarray['anzahl'];

						if (!empty($count)) {
							$attackerFullyDestroyed = false;
							$attackerSurvived[$roundIndex][$id] = true;

							$attackerRounds[$roundIndex][$id]['typ'] .= "<th>" . getnamebyid($shipId) . "</th>";
							$attackerRounds[$roundIndex][$id]['anz'] .= "<th>" . pretty_number($count) . "</th>";
							$attackerRounds[$roundIndex][$id]['waffen'] .= "<th>" . pretty_number($initialization['angreifer']['waffen'][$id][$shipId]) . "</th>";
							$attackerRounds[$roundIndex][$id]['schilde'] .= "<th>" . pretty_number($initialization['angreifer']['schilde'][$id][$shipId]) . "</th>";
							$attackerRounds[$roundIndex][$id]['huelle'] .= "<th>" . pretty_number($initialization['angreifer']['huelle'][$id][$shipId]) . "</th>";
						}
					}
				}
			}
		}

		foreach ($defender as $types => $array) {
			if ($types == "schiffe") {
				for ($i = 1; $i <= count($array); $i++) {
					$defenderRounds[$roundIndex][$i]['typ'] = "<th>Typ</th>";
					$defenderRounds[$roundIndex][$i]['anz'] = "<th>Anz.</th>";
					$defenderRounds[$roundIndex][$i]['waffen'] = "<th>Bewaff.</th>";
					$defenderRounds[$roundIndex][$i]['schilde'] = "<th>Schilde</th>";
					$defenderRounds[$roundIndex][$i]['huelle'] = "<th>H&uuml;lle</th>";
				}

				foreach ($array as $id => $ships) {
					foreach ($ships as $shipId => $xarray) {
						$count = $xarray['anzahl'];

						if (!empty($count)) {
							$defenderFullyDestroyed = false;
							$defenderSurvived[$roundIndex][$id] = true;

							$defenderRounds[$roundIndex][$id]['typ'] .= "<th>" . getnamebyid($shipId) . "</th>";
							$defenderRounds[$roundIndex][$id]['anz'] .= "<th>" . pretty_number($count) . "</th>";
							$defenderRounds[$roundIndex][$id]['waffen'] .= "<th>" . pretty_number($initialization['verteidiger']['waffen'][$id][$shipId]) . "</th>";
							$defenderRounds[$roundIndex][$id]['schilde'] .= "<th>" . pretty_number($initialization['verteidiger']['schilde'][$id][$shipId]) . "</th>";
							$defenderRounds[$roundIndex][$id]['huelle'] .= "<th>" . pretty_number($initialization['verteidiger']['huelle'][$id][$shipId]) . "</th>";
						}
					}
				}
			}
		}

		$output .= "
	<table border=1 width=100%>
		<tr>";

		for ($i = 1; $i <= count($attackerRounds[$roundIndex]); $i++) {
			$output .= "
			<th>
				<br>
				<center>
					Angreifer " . $attackerData[$i]['name'] . " (" . $attackerData[$i]['koords'] . ")";
			if ($roundIndex == 1) {
				$output .= "
					<br>
					Waffen: " . ($attackerTechnologies[$i]['waffen'] * 10) . "% Schilde: " . ($attackerTechnologies[$i]['schilde'] * 10) . "% H&uuml;lle: " . ($attackerTechnologies[$i]['panzerung'] * 10) . "%";
			}

			if ($attackerSurvived[$roundIndex][$i]) {
				$output .= "<table border=1>";
				$output .= "<tr>";
				$output .= $attackerRounds[$roundIndex][$i]['typ'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $attackerRounds[$roundIndex][$i]['anz'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $attackerRounds[$roundIndex][$i]['waffen'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $attackerRounds[$roundIndex][$i]['schilde'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $attackerRounds[$roundIndex][$i]['huelle'];
				$output .= "</tr>";

				$output .= "</table>";
			} else {
				$output .= "<br>
			Vernichtet";
			}

			$output .= "
				</center>
			</th>";
		}

		$output .= "
		</tr></table>";

		$output .= "
	<table border=1 width=100%>
		<tr>";

		for ($i = 1; $i <= count($defenderRounds[$roundIndex]); $i++) {
			$output .= "
			<th>
				<br>
				<center>
					Verteidiger " . $defenderData[$i]['name'] . " (" . $defenderData[$i]['koords'] . ")";
			if ($roundIndex == 1) {
				$output .= "
					<br>
					Waffen: " . ($defenderTechnologies[$i]['waffen'] * 10) . "% Schilde: " . ($defenderTechnologies[$i]['schilde'] * 10) . "% H&uuml;lle: " . ($defenderTechnologies[$i]['panzerung'] * 10) . "%";
			}

			if ($defenderSurvived[$roundIndex][$i]) {
				$output .= "<table border=1>";
				$output .= "<tr>";
				$output .= $defenderRounds[$roundIndex][$i]['typ'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $defenderRounds[$roundIndex][$i]['anz'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $defenderRounds[$roundIndex][$i]['waffen'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $defenderRounds[$roundIndex][$i]['schilde'];
				$output .= "</tr>";
				$output .= "<tr>";
				$output .= $defenderRounds[$roundIndex][$i]['huelle'];
				$output .= "</tr>";

				$output .= "</table>";
			} else {
				$output .= "<br>Vernichtet";
			}

			$output .= "
				</center>
			</th>";
		}

		$output .= "
		</tr>
	</table>";

		if (!$defenderFullyDestroyed && !$attackerFullyDestroyed) {
			$output .= "
	<br>
	<center>
		Die angreifende Flotte schie&szlig;t insgesamt <b>" . pretty_number($round[$roundIndex]['angreifer']['schuesse']) . "</b> mal mit Gesamtst&auml;rke <b>" . pretty_number($round[$roundIndex]['angreifer']['schusskraft']) . "</b> auf den Verteidiger.
		Die Schilde des Verteidigers absorbieren <b>" . pretty_number($round[$roundIndex]['verteidiger']['schilde_weg']) . "</b> Schadenspunkte
		<br>
		Die verteidigende Flotte schie&szlig;t insgesamt <b>" . pretty_number($round[$roundIndex]['verteidiger']['schuesse']) . "</b> mal mit Gesamtst&auml;rke <b>" . pretty_number($round[$roundIndex]['verteidiger']['schusskraft']) . "</b> auf den Angreifer.
		Die Schilde des Angreifers absorbieren <b>" . pretty_number($round[$roundIndex]['angreifer']['schilde_weg']) . "</b> Schadenspunkte
	</center>";
		} else {
			if ($defenderFullyDestroyed) {
				$outcome = "angreifer";
			} elseif ($attackerFullyDestroyed) {
				$outcome = "verteidiger";
			} else {
				$outcome = "unentschieden";
			}
		}
	}

	if ($outcome == "angreifer") {
		$output .= "
	<p>Der Angreifer die Schlacht gewonnen!
	<br>
			";

		$attackerCapacity = array();
		$totalAttackerCapacity = 0;

		foreach ($attackerShips as $id => $arrayx) {
			foreach ($arrayx as $shipId => $array) {
				$count = $array['anzahl'];

				$attackerCapacity[$id] += ($pricelist[$shipId]['capacity'] * $count);
				$totalAttackerCapacity += ($pricelist[$shipId]['capacity'] * $count);
			}
		}

		$maxMetal = floor($resources['metall'] / 2);
		$maxCrystal = floor($resources['kristall'] / 2);
		$max_deut = floor($resources['deuterium'] / 2);

		$onePercent = ($totalAttackerCapacity / 100);

		$lootedMetal = 0;
		$lootedCrystal = 0;
		$lootedDeuterium = 0;

		$attackerLoot = array();

		$count = count($attackerCapacity);

		foreach ($attackerCapacity as $id => $capacity) {
			$percent = (($capacity / 100) / ($totalAttackerCapacity / 100) * 100);

			$maxUserMetal = (($maxMetal / 100) * $percent);
			$maxUserCrystal = (($maxCrystal / 100) * $percent);
			$max_deut_user = (($max_deut / 100) * $percent);

			if (!empty($maxUserMetal) && $maxUserMetal < 1) {
				$maxUserMetal = 1;
			} else {
				$maxUserMetal = floor($maxUserMetal);
			}

			if (!empty($maxUserCrystal) && $maxUserCrystal < 1) {
				$maxUserCrystal = 1;
			} else {
				$maxUserCrystal = floor($maxUserCrystal);
			}

			if (!empty($max_deut_user) && $max_deut_user < 1) {
				$max_deut_user = 1;
			} else {
				$max_deut_user = floor($max_deut_user);
			}

			if (($maxUserMetal + $maxUserCrystal + $max_deut_user) >= $capacity) {
				$attackerLoot[$id]['metall'] += $maxUserMetal;
				$attackerLoot[$id]['kristall'] += $maxUserCrystal;
				$attackerLoot[$id]['deut'] += $max_deut_user;

				$lootedMetal += $maxUserMetal;
				$lootedCrystal += $maxUserCrystal;
				$lootedDeuterium += $max_deut_user;
			} else {
				$oneThird = ($capacity / 3);

				if ($oneThird <= $maxUserMetal) {
					$attackerLoot[$id]['metall'] += $oneThird;
					$lootedMetal += $oneThird;
				} else {
					$attackerLoot[$id]['metall'] += $maxUserMetal;
					$lootedMetal += $maxUserMetal;
				}

				if ($oneThird <= $maxUserCrystal) {
					$attackerLoot[$id]['kristall'] += $oneThird;
					$lootedCrystal += $oneThird;
				} else {
					$attackerLoot[$id]['kristall'] += $maxUserCrystal;
					$lootedCrystal += $maxUserCrystal;
				}

				if ($oneThird <= $max_deut_user) {
					$attackerLoot[$id]['deut'] += $oneThird;
					$lootedDeuterium += $oneThird;
				} else {
					$attackerLoot[$id]['deut'] += $max_deut_user;
					$lootedDeuterium += $max_deut_user;
				}
			}
		}

		$output .= "
	Er erbeutet<br><b>" . pretty_number($lootedMetal) . "</b> Metall, <b>" . pretty_number($lootedCrystal) . "</b> Kristall und <b>" . pretty_number($lootedDeuterium) . "</b> Deuterium
	<br>";
	} elseif ($attackerFullyDestroyed) {
		$outcome = "verteidiger";
	} else {
		$outcome = "unentschieden";
	}

	$initialAttackerUnits = 0;
	$finalAttackerUnits = 0;

	$initialDefenderUnits = 0;
	$finalDefenderUnits = 0;

	$attackerShipLosses = array();
	$defenderShipLosses = array();

	$defenseLosses = array();

	foreach ($initialAttackerShips as $id => $array) {
		foreach ($array as $shipId => $arrayx) {
			$count = $arrayx['anzahl'];

			$units = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) * $count);
			$initialAttackerUnits += $units;

			$attackerShipLosses[$shipId] += $count;
		}
	}

	$fleet_array = array();
	$attackingShips = 0;
	if (count($attackerShips) > 0) {
		foreach ($attackerShips as $id => $array) {
			foreach ($array as $shipId => $arrayx) {
				$count = $arrayx['anzahl'];

				$units = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) * $count);
				$finalAttackerUnits += $units;

				$attackerShipLosses[$shipId] -= $count;

				$fleet_array[$id] .= $shipId . "," . $count . ";";
				$attackingShips ++;
			}
		}
	}

	if (count($initialDefenderShips) > 0) {
		foreach ($initialDefenderShips as $id => $array) {
			foreach ($array as $shipId => $arrayx) {
				$count = $arrayx['anzahl'];

				$units = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) * $count);
				$initialDefenderUnits += $units;

				$defenderShipLosses[$shipId] += $count;
			}
		}
	}

	if (count($defenderShips) > 0) {
		foreach ($defenderShips as $id => $array) {
			foreach ($array as $shipId => $arrayx) {
				$count = $arrayx['anzahl'];

				$units = (($pricelist[$shipId]['metal'] + $pricelist[$shipId]['crystal']) * $count);
				$finalDefenderUnits += $units;

				$defenderShipLosses[$shipId] -= $count;
			}
		}
	}

	$metal = 0;
	$crystal = 0;

	if (count($defenderShipLosses) > 0) {
		foreach ($defenderShipLosses as $shipId => $count) {
			if ($count > 0 && $shipId < 400) {
				$metal += (($pricelist[$shipId]['metal'] * 0.3) * $count);
				$crystal += (($pricelist[$shipId]['crystal'] * 0.3) * $count);
			} elseif ($shipId > 400 && $shipId < 500) {
				$defenseLosses[$shipId] += $count;
			}
		}
	}

	if (count($attackerShipLosses) > 0) {
		foreach ($attackerShipLosses as $shipId => $count) {
			if ($count > 0 && $shipId > 400 && $shipId < 500) {
				$metal += (($pricelist[$shipId]['metal'] * 0.3) * $count);
				$crystal += (($pricelist[$shipId]['crystal'] * 0.3) * $count);
			}
		}
	}

	$repair = array();

	if (count($defenderShipLosses) > 0) {
		foreach ($defenderShipLosses as $shipId => $count) {
			if ($shipId > 400 && $shipId < 500) {
				for ($k = 0; $k < $count; $k++) {
					$randomIndex = mt_rand(0, 100);

					if ($randomIndex <= 70) {
						$repair[$shipId]++;
					} else {
						$return_delete[$shipId]++;
					}
				}
			}
		}
	}

	$repairtext = "";

	$x = 0;
	$hasRepairs = false;

	foreach ($repair as $shipId => $count) {
		$x++;
		$repairtext .= "<b>" . $count . "</b> " . GetFullUnitName($shipId);

		if ($x < count($repair)) {
			$repairtext .= ", ";
			$hasRepairs = true;
		} elseif ($x == count($repair)-1 && $hasRepairs)
			$rapirtext .= " und ";

		$defenderShips[$shipId] += $count;
	}

	$defenderLosses = ($initialDefenderUnits - $finalDefenderUnits);
	$attackerLosses = ($initialAttackerUnits - $finalAttackerUnits);

	$mtime = microtime();
	$mtime = explode(" ", $mtime);
	$mtime = $mtime[1] + $mtime[0];
	$endtime = $mtime;

	$totaltime = round($endtime - $starttime, 5);

	$defenderOutput .= $output . "
	<p>
	<br>
	Der Angreifer hat insgesamt " . pretty_number($attackerLosses) . " Units verloren.
	<br>
	Der Verteidiger hat insgesamt " . pretty_number($defenderLosses) . " Units verloren.
	<br>
	Auf diesen Raumkoordinaten liegen nun <b>" . pretty_number($metal) . "</b> Metall und <b>" . pretty_number($crystal) . "</b> Kristall.
	<br>" . $repairtext . " liessen sich reparieren.
	<br><br>
	Der Server brauchte <b>" . $totaltime . "</b> Sekunden um den Kampf auszutragen!
    </td>

   </tr>
</table>
</BODY>
</html>";

	$attackerOutput .= $output . "
	<p>
	<br>
	Der Angreifer hat insgesamt " . pretty_number($attackerLosses) . " Units verloren.
	<br>
	Der Verteidiger hat insgesamt " . pretty_number($defenderLosses) . " Units verloren.
	<br>
	Auf diesen Raumkoordinaten liegen nun <b>" . pretty_number($metal) . "</b> Metall und <b>" . pretty_number($crystal) . "</b> Kristall.
	<br><br>
	Der Server brauchte <b>" . $totaltime . "</b> Sekunden um den Kampf auszutragen!
    </td>

   </tr>
</table>
</BODY>
</html>";

	$hashes = array();
	$hashes['md5_angreifer'] = md5($attackerOutput);
	$hashes['sha1_angreifer'] = sha1($attackerOutput);
	$hashes['double_angreifer'] = $hashes['sha1_angreifer'] . $hashes['md5_angreifer'];

	$hashes['md5_verteidiger'] = md5($defenderOutput);
	$hashes['sha1_verteidiger'] = sha1($defenderOutput);
	$hashes['double_verteidiger'] = $hashes['sha1_verteidiger'] . $hashes['md5_verteidiger'];

	$return = array();
	$return['ausgabe_angreifer'] = $attackerOutput;
	$return['ausgabe_verteidger'] = $defenderOutput;
	$return['angreifer_schiffe'] = $attackerShips;
	$return['verteidiger_schiffe'] = $defenderShips;
	$return['hashes'] = $hashes;
	$return['delete'] = $return_delete;
	$return['tf'] = array("m" => $metal, "k" => $crystal);
	$return['units'] = array("a" => $attackerLosses, "v" => $defenderLosses);
	$return['ausgang'] = $outcome;
	$return['beute'] = $attackerLoot;
	$return['endrunde'] = $lastRound;
	$return['fleet_amount'] = $attackingShips;
	$return['fleet_array'] = $fleet_array;

	return $return;
}

// SimulateLegacyCombat(0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);
$attackerShips =
array("1" =>
	array(214 => array("id" => 214,
			"anzahl" => 1000,
			)
		),
	"2" =>
	array(213 => array("id" => 213,
			"anzahl" => 1
			)
		)
	);

$defenderShips =
array("1" =>
	array(213 => array("id" => 213,
			"anzahl" => 1
			)
		),
	"2" =>
	array(213 => array("id" => 213,
			"anzahl" => 10
			),
		401 => array("id" => 401,
			"anzahl" => 1
			),
		406 => array("id" => 406,
			"anzahl" => 1
			)
		),
	);

$attackerTechnologies =
array("1" =>
	array("waffen" => 1,
		"schilde" => 2,
		"panzerung" => 3
		),
	"2" =>
	array("waffen" => 3,
		"schilde" => 2,
		"panzerung" => 1
		)
	);

$attackerData = array(1 => array("koords" => "1:1:1",
		"name" => "Test1",
		"id" => 1
		),
	2 => array("koords" => "1:1:2",
		"name" => "Test2",
		"id" => 2
		)
	);

$defenderData = array(1 => array("koords" => "1:1:3",
		"name" => "Test3",
		"id" => 1
		),
	2 => array("koords" => "1:1:4",
		"name" => "Test4",
		"id" => 2
		)
	);

$defenderTechnologies =
array("1" =>
	array("waffen" => 1,
		"schilde" => 2,
		"panzerung" => 3
		),
	"2" =>
	array("waffen" => 1,
		"schilde" => 2,
		"panzerung" => 3
		)
	);

$resources = array("metall" => 10010,
	"kristall" => 111,
	"deuterium" => 124);

$pricelist = array(

	1 => array('metal' => 60, 'crystal' => 15, 'deuterium' => 0, 'energy' => 0, 'factor' => 3 / 2),
	2 => array('metal' => 48, 'crystal' => 24, 'deuterium' => 0, 'energy' => 0, 'factor' => 1.6,),
	3 => array('metal' => 225, 'crystal' => 75, 'deuterium' => 0, 'energy' => 0, 'factor' => 3 / 2),
	4 => array('metal' => 75, 'crystal' => 30, 'deuterium' => 0, 'energy' => 0, 'factor' => 3 / 2),
	12 => array('metal' => 900, 'crystal' => 360, 'deuterium' => 180, 'energy' => 0, 'factor' => 1.8),
	14 => array('metal' => 400, 'crystal' => 120, 'deuterium' => 200, 'energy' => 0, 'factor' => 2),
	15 => array('metal' => 1000000, 'crystal' => 500000, 'deuterium' => 100000, 'energy' => 0, 'factor' => 2),
	21 => array('metal' => 400, 'crystal' => 200, 'deuterium' => 100, 'energy' => 0, 'factor' => 2),
	22 => array('metal' => 2000, 'crystal' => 0, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	23 => array('metal' => 2000, 'crystal' => 1000, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	24 => array('metal' => 2000, 'crystal' => 2000, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	31 => array('metal' => 200, 'crystal' => 400, 'deuterium' => 200, 'energy' => 0, 'factor' => 2),
	33 => array('metal' => 0, 'crystal' => 50000, 'deuterium' => 100000, 'energy' => 1000, 'factor' => 2),
	34 => array('metal' => 20000, 'crystal' => 40000, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	44 => array('metal' => 20000, 'crystal' => 20000, 'deuterium' => 1000, 'energy' => 0, 'factor' => 2),

	106 => array('metal' => 200, 'crystal' => 1000, 'deuterium' => 200, 'energy' => 0, 'factor' => 2),
	108 => array('metal' => 0, 'crystal' => 400, 'deuterium' => 600, 'energy' => 0, 'factor' => 2),
	109 => array('metal' => 800, 'crystal' => 200, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	110 => array('metal' => 200, 'crystal' => 600, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	111 => array('metal' => 1000, 'crystal' => 0, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	113 => array('metal' => 0, 'crystal' => 800, 'deuterium' => 400, 'energy' => 0, 'factor' => 2),
	114 => array('metal' => 0, 'crystal' => 4000, 'deuterium' => 2000, 'energy' => 0, 'factor' => 2),
	115 => array('metal' => 400, 'crystal' => 0, 'deuterium' => 600, 'energy' => 0, 'factor' => 2),
	117 => array('metal' => 2000, 'crystal' => 4000, 'deuterium' => 6000, 'energy' => 0, 'factor' => 2),
	118 => array('metal' => 10000, 'crystal' => 20000, 'deuterium' => 6000, 'energy' => 0, 'factor' => 2),
	120 => array('metal' => 200, 'crystal' => 100, 'deuterium' => 0, 'energy' => 0, 'factor' => 2),
	121 => array('metal' => 1000, 'crystal' => 300, 'deuterium' => 100, 'energy' => 0, 'factor' => 2),
	122 => array('metal' => 2000, 'crystal' => 4000, 'deuterium' => 1000, 'energy' => 0, 'factor' => 2),
	123 => array('metal' => 240000, 'crystal' => 400000, 'deuterium' => 160000, 'energy' => 0, 'factor' => 2),
	199 => array('metal' => 0, 'crystal' => 0, 'deuterium' => 0, 'energy_max' => 300000, 'factor' => 3),

	202 => array('metal' => 2000, 'crystal' => 2000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'consumption' => 20, 'speed' => 5000, 'capacity' => 5000, 'shield' => 10, 'attack' => 5, 'sd' => array(210 => 5, 212 => 5)),
	203 => array('metal' => 6000, 'crystal' => 6000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'consumption' => 50, 'speed' => 7500, 'capacity' => 25000, 'shield' => 25, 'attack' => 5, 'sd' => array(210 => 5, 212 => 5)),
	204 => array('metal' => 3000, 'crystal' => 1000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'consumption' => 20, 'speed' => 12500, 'capacity' => 50, 'shield' => 10, 'attack' => 50, 'sd' => array(210 => 5, 212 => 5)),
	205 => array('metal' => 6000, 'crystal' => 4000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'consumption' => 75, 'speed' => 10000, 'capacity' => 100, 'shield' => 25, 'attack' => 150, 'sd' => array(210 => 5, 212 => 5, 202 => 3)),
	206 => array('metal' => 20000, 'crystal' => 7000, 'deuterium' => 2000, 'energy' => 0, 'factor' => 1, 'consumption' => 300, 'speed' => 15000, 'capacity' => 800, 'shield' => 50, 'attack' => 400, 'sd' => array(210 => 5, 212 => 5, 204 => 6, 401 => 10)),
	207 => array('metal' => 45000, 'crystal' => 15000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'consumption' => 500, 'speed' => 10000, 'capacity' => 1500, 'shield' => 200, 'attack' => 1000, 'sd' => array(210 => 5, 212 => 5)),
	208 => array('metal' => 10000, 'crystal' => 20000, 'deuterium' => 10000, 'energy' => 0, 'factor' => 1, 'consumption' => 1000, 'speed' => 2500, 'capacity' => 7500, 'shield' => 100, 'attack' => 50, 'sd' => array(210 => 5, 212 => 5)),
	209 => array('metal' => 10000, 'crystal' => 6000, 'deuterium' => 2000, 'energy' => 0, 'factor' => 1, 'consumption' => 300, 'speed' => 2000, 'capacity' => 20000, 'shield' => 10, 'attack' => 1, 'sd' => array(210 => 5, 212 => 5)),
	210 => array('metal' => 0, 'crystal' => 1000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'consumption' => 1, 'speed' => 100000000, 'capacity' => 5, 'shield' => 0, 'attack' => 0, 'sd' => array(210 => 0)),
	211 => array('metal' => 50000, 'crystal' => 25000, 'deuterium' => 15000, 'energy' => 0, 'factor' => 1, 'consumption' => 1000, 'speed' => 4000, 'capacity' => 500, 'shield' => 500, 'attack' => 1000, 'sd' => array(210 => 5, 212 => 5, 401 => 20, 402 => 20, 403 => 10, 405 => 10)),
	212 => array('metal' => 0, 'crystal' => 2000, 'deuterium' => 500, 'energy' => 0, 'factor' => 1, 'shield' => 10, 'attack' => 5, 'attack' => 1, 'sd' => array(212 => 0)),
	213 => array('metal' => 60000, 'crystal' => 50000, 'deuterium' => 15000, 'energy' => 0, 'factor' => 1, 'consumption' => 1000, 'speed' => 5000, 'capacity' => 2000, 'shield' => 500, 'attack' => 2000, 'sd' => array(210 => 5, 212 => 5, 402 => 10, 215 => 2)),
	214 => array('metal' => 5000000, 'crystal' => 4000000, 'deuterium' => 1000000, 'energy' => 0, 'factor' => 1, 'consumption' => 100, 'speed' => 100, 'capacity' => 1000000, 'shield' => 50000, 'attack' => 200000, 'sd' => array(210 => 1250, 212 => 1250, 202 => 250, 203 => 250, 204 => 200, 205 => 100, 206 => 33, 207 => 30, 208 => 250, 209 => 250, 211 => 25, 215 => 15, 401 => 200, 402 => 200, 403 => 100, 404 => 50, 405 => 100)),
	215 => array('metal' => 30000, 'crystal' => 40000, 'deuterium' => 15000, 'energy' => 0, 'factor' => 1, 'consumption' => 250, 'speed' => 10000, 'capacity' => 750, 'shield' => 400, 'attack' => 700, 'sd' => array(210 => 5, 212 => 5, 202 => 3, 203 => 3, 205 => 4, 206 => 4, 207 => 7)),

	401 => array('metal' => 2000, 'crystal' => 0, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 20, 'attack' => 80, 'sd' => array(401 => 0)),
	402 => array('metal' => 1500, 'crystal' => 500, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 25, 'attack' => 100, 'sd' => array(402 => 0)),
	403 => array('metal' => 6000, 'crystal' => 2000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 100, 'attack' => 250, 'sd' => array(403 => 0)),
	404 => array('metal' => 20000, 'crystal' => 15000, 'deuterium' => 2000, 'energy' => 0, 'factor' => 1, 'shield' => 200, 'attack' => 1100, 'sd' => array(404 => 0)),
	405 => array('metal' => 2000, 'crystal' => 6000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 500, 'attack' => 150, 'sd' => array(405 => 0)),
	406 => array('metal' => 50000, 'crystal' => 50000, 'deuterium' => 30000, 'energy' => 0, 'factor' => 1, 'shield' => 300, 'attack' => 3000, 'sd' => array(406 => 0)),
	407 => array('metal' => 10000, 'crystal' => 10000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 2000, 'attack' => 1, 'sd' => array(407 => 0)),
	408 => array('metal' => 50000, 'crystal' => 50000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 2000, 'attack' => 1, 'sd' => array(408 => 0)),

	502 => array('metal' => 8000, 'crystal' => 2000, 'deuterium' => 0, 'energy' => 0, 'factor' => 1, 'shield' => 1, 'attack' => 1),
	503 => array('metal' => 12500, 'crystal' => 2500, 'deuterium' => 10000, 'energy' => 0, 'factor' => 1, 'shield' => 1, 'attack' => 12000),

	41 => array('metal' => 20000, 'crystal' => 40000, 'deuterium' => 20000, 'energy' => 0, 'factor' => 1),
	42 => array('metal' => 20000, 'crystal' => 40000, 'deuterium' => 20000, 'energy' => 0, 'factor' => 1),
	43 => array('metal' => 2000000, 'crystal' => 4000000, 'deuterium' => 2000000, 'energy' => 0, 'factor' => 1)

	);

$x = SimulateLegacyCombat($attackerData, $defenderData, $attackerShips, $defenderShips, $attackerTechnologies, $defenderTechnologies, $resources, $pricelist);

print_r($x);

/*
All rights reserved
Code by MoF
Open-Source
*/

?>
