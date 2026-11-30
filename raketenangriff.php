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

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

if (!isset($_GET['galaxy'], $_GET['system'], $_GET['planet'], $_POST['SendMI']) || (int) $_POST['SendMI'] < 1) {
    http_response_code(400);
    exit;
}


$planet    = Database::fetch('SELECT * FROM {{table}} WHERE `id` = ?;', 'planets', [$user['current_planet']]);
$user = MergeUserTechnology($user);
$iraks = $planet['interplanetary_misil'];



$g = intval($_GET['galaxy']);
$s = intval($_GET['system']);
$i = intval($_GET['planet']);
$anz = intval($_POST['SendMI']);
$primaryTargetId = $_POST['Target'] ?? 'all';


$currentplanet = Database::fetch('SELECT * FROM {{table}} WHERE id=?', 'planets', [$user['current_planet']]);

$tempvar1 = (($s-$currentplanet['system'])*-1);
$tempvar2 = ($user['impulse_motor_tech'] * 2) - 1;
$tempvar3 = Database::query('SELECT * FROM {{table}} WHERE galaxy = ? AND
			system = ? AND
			planet = ? AND
			planet_type = 1', 'planets', [$g, $s, $i]);



if ($planet['silo'] < 4) {
	$error = 1;

}
elseif ($user['impulse_motor_tech'] == 0) {;
	$error = 1;

}
elseif ($tempvar1 >= $tempvar2 || $g != $currentplanet['galaxy']) {
	$error = 1;
}
elseif ($tempvar3->rowCount() != 1) {
	$error = 1;
}
elseif ($anz > $iraks) {
	$error = 1;
}
elseif ((!is_numeric($primaryTargetId) && $primaryTargetId != "all") OR ($primaryTargetId < 0 && $primaryTargetId > 7 && $primaryTargetId != "all")) {
	$error = 1;
}



if ($error == 1) {
	message('Du hast entweder zu wenig Interplanetarraketen, der Planet auf den zu schiessen willst existiert nicht oder du hast nicht die n&ouml;tige Reichweite oder Technik.', 'Fehler');
	exit();
}

$missileCount = $iraks;

if ($primaryTargetId == "all")
	$primaryTargetId = 0;
else
	$primaryTargetId = intval($primaryTargetId);



$planet = Database::fetch('SELECT * FROM {{table}} WHERE galaxy = ? AND
			system = ? AND
			planet = ? AND
			planet_type = 1', 'planets', [$g, $s, $i]);

$targetId = $planet['id_owner'];

$select = Database::fetch('SELECT * FROM {{table}} WHERE id = ?', 'users', [$targetId]);
$select = MergeUserTechnology($select);



 $defenderArmor = $select['defence_tech'];
 $attackerWeapons = $user['military_tech'];
 $primaryTarget = $primaryTargetId;
 $iraks = $anz;
 $def =
		array(
			0 => $planet['misil_launcher'], // Raketenwerfer
			1 => $planet['small_laser'], // Leichtes Lasergeschütz
			2 => $planet['big_laser'], // Schweres Lasergeschütz
			3 => $planet['gauss_canyon'], // Gaußkanone
			4 => $planet['ionic_canyon'], // Ionengeschütz
			5 => $planet['buster_canyon'], // Plasmawerfer
			6 => $planet['small_protection_shield'], // Kleine Schildkuppel
			7 => $planet['big_protection_shield'], // Große Schildkuppel
			8 => $planet['interplanetary_misil'], // Interplanetarrakete
			9 => $planet['interceptor_misil'], // Abfangrakete

		);

 $lang =
	array(
        0 => "Lanceur Missile",
		1 => "Canon Magn&eacute;tique",
		2 => "Batterie Electromagn&eacute;tique",
		3 => "Canon de Gauss",
		4 => "Lanceur Ionique",
		5 => "Lanceur de plasma",
		6 => "Petit bouclier",
		7 => "Grand bouclier",
		8 => "Missiles Intercepteur",
		9 => "Missiles Interplanetaire",
		10 => "Missiles Intercepteur"

 	);







$flightTime = round(((30 + (60 * $tempvar1)) * 2500) / $game_config['game_speed']);





Database::query('INSERT INTO {{table}} SET
		`zeit` = ?,
		`galaxy` = ?,
		`system` = ?,
		`planet` = ?,
		`galaxy_angreifer` = ?,
		`system_angreifer` = ?,
		`planet_angreifer` = ?,
		`owner` = ?,
		`zielid` = ?,
		`anzahl` = ?,
		`primaer` = ?', 'iraks', [((time() + $flightTime)), $g, $s, $i, $currentplanet['galaxy'], $currentplanet['system'], $currentplanet['planet'], $user['id'], $targetId, $anz, $primaryTarget]);


Database::query('UPDATE {{table}} SET interplanetary_misil = ? WHERE id = ?', 'planets', [(($missileCount - $anz)), $user['current_planet']]);


if ($anz == 1)
	$n = "";
else
	$n = "n";


?>
<html>
<head>
<title>Attaque par missiles interplanetaire</title>
<link rel="SHORTCUT ICON" href="favicon.ico">
<link rel="stylesheet" type="text/css" href="skins/epicblue/formate.css" />
<meta http-equiv="refresh" content="3; URL=galaxy.php?mode=3&galaxy=<?php echo $g; ?>&system=<?php echo $s; ?>&target=<?php echo $i; ?>">


</head>
<body>
<br><br><br>
  <center>

<table border="0">
  <tbody><tr>
    <td>
      <table>
        <tbody>
        <tr>
         <td class="c" colspan="1">Attaque par missiles interplanetaire</td>
	</tr>
        <tr>
	<td class="l"><?php echo "<b>".$anz."</b> missiles interplanetaire ".$n." sont".$n." partit !"; ?>
        </tr>
       </tbody></table>
      </td>
      </tr>
     </tbody></table>

</form>


 </body></html>
<?php


// Copyright (c) 2007 by -= MoF =- for Deutsches UGamela Forum
// 05.12.2007 - 11:45
// Open Source