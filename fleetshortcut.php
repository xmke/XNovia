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


$a = filter_var($_GET['a'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
/*
  Este script es original xD
  La funcion de este script es administrar una variable del $user
  Permite agregar y quitar arrays...
*/
//Lets start!
if(isset($_GET['mode'])){
	if($_POST){
		//Pegamos el texto :P
		if(($_POST["n"] ?? "") == ""){$_POST["n"] = "Unbenannt";}

		$r = strip_tags($_POST['n']).",".intval($_POST['g'] ?? 0).",".intval($_POST['s'] ?? 0).",".intval($_POST['p'] ?? 0).",".intval($_POST['t'] ?? 0)."\r\n";
		$user['fleet_shortcut'] .= $r;
		Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE id=?', "users", [$user['fleet_shortcut'], $user['id']]);
		message("Le raccourcis a &eacute;t&eacute; enregistr&eacute; !","Enregistrment","fleetshortcut.php");
	}
	$page = "<form method=POST><table border=0 cellpadding=0 cellspacing=1 width=519>
	<tr height=20>
	<td colspan=2 class=c>Nom [Galaxie/Syst&egrave;me solaire/Plan&egrave;te]</td>
	</tr><tr height=\"20\"><th>
	<input type=text name=n value=\"\" size=32 maxlength=32 title=\"Name\">
	<input type=text name=g value=\"\" size=3 maxlength=1 title=\"Galaxie\">
	<input type=text name=s value=\"\" size=3 maxlength=3 title=\"Sonnensystem\">
	<input type=text name=p value=\"\" size=3 maxlength=3 title=\"Planet\">
	 <select name=t>";
	$page .= '<option value="1"'." SELECTED".">Plan&egrave;te</option>";
	$page .= '<option value="2"'."".">D&eacute;bris</option>";
	$page .= '<option value="3"'."".">Lune</option>";
	$page .= "</select>
	</th></tr><tr>
	<th><input type=\"reset\" value=\"Zur&uuml;cksetzen\"> <input type=\"submit\" value=\"Enregistrer\">";
	//Mark moon and debris field destinations.
	$page .= "</th></tr>";
	$page .= '<tr><td colspan=2 class=c><a href=fleetshortcut.php>Effacer</a></td></tr></tr></table></form>';
}
elseif(isset($_GET['a'])){
	$scarray = explode("\r\n", $user['fleet_shortcut'] ?? '');
	if ($a === false || empty($scarray[$a]) || count(explode(',', $scarray[$a])) < 5) {
		http_response_code(404);
		exit;
	}
	if($_POST){
		//Armamos el array...
		$scarray = explode("\r\n",$user['fleet_shortcut']);
		if(!empty($_POST["delete"])){
			unset($scarray[$a]);
			$user['fleet_shortcut'] =  implode("\r\n",$scarray);
			Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE id=?', "users", [$user['fleet_shortcut'], $user['id']]);
			message("Shortcut wurde gel&ouml;scht","Gel&ouml;scht","fleetshortcut.php");
		}
		else{
			$r = explode(",",$scarray[$a]);
			$r[0] = strip_tags($_POST['n'] ?? '');
			$r[1] = intval($_POST['g'] ?? 0);
			$r[2] = intval($_POST['s'] ?? 0);
			$r[3] = intval($_POST['p'] ?? 0);
			$r[4] = intval($_POST['t'] ?? 0);
			$scarray[$a] = implode(",",$r);
			$user['fleet_shortcut'] =  implode("\r\n",$scarray);
			Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE id=?', "users", [$user['fleet_shortcut'], $user['id']]);
			message("Le raccourcis a &eacute;t&eacute; &eacute;dit&eacute; !.","Editer","fleetshortcut.php");
		}
	}
	if($user['fleet_shortcut']){

		$scarray = explode("\r\n",$user['fleet_shortcut']);
		$c = explode(',',$scarray[$a]);

		$page = "<form method=POST><table border=0 cellpadding=0 cellspacing=1 width=519>
	<tr height=20>
	<td colspan=2 class=c>Editer: {$c[0]} [{$c[1]}:{$c[2]}:{$c[3]}]</td>
	</tr>";
		//if($i==0){$page .= "";}
		$page .= "<tr height=\"20\"><th>
		<input type=hidden name=a value=$a>
		<input type=text name=n value=\"{$c[0]}\" size=32 maxlength=32>
		<input type=text name=g value=\"{$c[1]}\" size=3 maxlength=1>
		<input type=text name=s value=\"{$c[2]}\" size=3 maxlength=3>
		<input type=text name=p value=\"{$c[3]}\" size=3 maxlength=3>
		 <select name=t>";
		$page .= '<option value="1"'.(($c[4]==1)?" SELECTED":"").">Plan&egrave;te</option>";
		$page .= '<option value="2"'.(($c[4]==2)?" SELECTED":"").">D&eacute;bris</option>";
		$page .= '<option value="3"'.(($c[4]==3)?" SELECTED":"").">Lune</option>";
		$page .= "</select>
		</th></tr><tr>
		<th><input type=reset value=\"Reset\"> <input type=submit value=\"Enregistrer\"> <input type=submit name=delete value=\"Supprimer\">";
		$page .= "</th></tr>";

	}else{$page .= message("Le raccourcis a &eacute;t&eacute; enregistr&eacute; !","Enregistrer","fleetshortcut.php");}

	$page .= '<tr><td colspan=2 class=c><a href=fleetshortcut.php>Retour</a></td></tr></tr></table></form>';


}
else{

	$page = '<table border="0" cellpadding="0" cellspacing="1" width="519">
	<tr height="20">
	<td colspan="2" class="c">Raccourcis(<a href="?mode=add">Ajout</a>)</td>
	</tr>';

	if($user['fleet_shortcut']){
		/*
		  Dentro de fleet_shortcut, se pueden almacenar las diferentes direcciones
		  de acceso directo, el formato es el siguiente.
		  Nombre, Galaxia,Sistema,Planeta,Tipo
		*/
		$scarray = explode("\r\n",$user['fleet_shortcut']);
		$i=$e=0;
		foreach($scarray as $a => $b){
			if($b!=""){
			$c = explode(',', $b);
			if (count($c) < 5) { continue; }
			if($i==0){$page .= "<tr height=\"20\">";}
			$page .= "<th><a href=\"?a=".$e++."\">";
			$page .= "{$c[0]} {$c[1]}:{$c[2]}:{$c[3]}";
			//Mark moon and debris field destinations.
			if($c[4]==2){$page .= " (E)";}elseif($c[4]==3){$page .= " (L)";}
			$page .= "</a></th>";
			if($i==1){$page .= "</tr>";}
			if($i==1){$i=0;}else{$i=1;}
			}

		}
		if($i==1){$page .= "<th></th></tr>";}

	}else{$page .= "<th colspan=\"2\">Pas de Raccourcis</th>";}

	$page .= '<tr><td colspan=2 class=c><a href=fleet.php>Retour</a></td></tr></tr></table>';
}
display($page,"Shortcutmanager");

// Created by Perberos. All rights reversed (C) 2006