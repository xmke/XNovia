<?php

// Page code moved from fleetshortcut.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;

final class FleetshortcutController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        Language::load('fleet');

        $a = filter_var($_GET['a'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        /* Manages the fleet shortcuts stored in $user['fleet_shortcut'] (add, edit, remove). */
        //Lets start!
        if(isset($_GET['mode'])){
        	if($_POST){
        		// Append the new shortcut
        		if(($_POST["n"] ?? "") == ""){$_POST["n"] = "Unbenannt";}

        		$r = strip_tags($_POST['n']).",".intval($_POST['g'] ?? 0).",".intval($_POST['s'] ?? 0).",".intval($_POST['p'] ?? 0).",".intval($_POST['t'] ?? 0)."\r\n";
        		$user['fleet_shortcut'] .= $r;
        		Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE universe_id = {{universe}} AND id=?', "users", [$user['fleet_shortcut'], $user['id']]);
        		Page::message($lang['shortcut_saved'], $lang['shortcut_save']);
        	}
        	$page = "<form method=POST><table border=0 cellpadding=0 cellspacing=1 width=519>
	<tr height=20>
	<td colspan=2 class=c>{$lang['shortcut_header']}</td>
	</tr><tr height=\"20\"><th>
	<input type=text name=n value=\"\" size=32 maxlength=32 title=\"Name\">
	<input type=text name=g value=\"\" size=3 maxlength=1 title=\"Galaxie\">
	<input type=text name=s value=\"\" size=3 maxlength=3 title=\"Sonnensystem\">
	<input type=text name=p value=\"\" size=3 maxlength=3 title=\"Planet\">
	 <select name=t>";
        	$page .= '<option value="1"'." SELECTED".">" . $lang['fl_planet'] . "</option>";
        	$page .= '<option value="2"'."".">" . $lang['fl_ruins'] . "</option>";
        	$page .= '<option value="3"'."".">Lune</option>";
        	$page .= "</select>
	</th></tr><tr>
	<th><input type=\"reset\" value=\"Zur&uuml;cksetzen\"> <input type=\"submit\" value=\"Enregistrer\">";
        	//Mark moon and debris field destinations.
        	$page .= "</th></tr>";
        	$page .= '<tr><td colspan=2 class=c><a href=index.php?page=fleetshortcut>' . $lang['shortcut_delete'] . '</a></td></tr></tr></table></form>';
        }
        elseif(isset($_GET['a'])){
        	$shortcuts = explode("\r\n", $user['fleet_shortcut'] ?? '');
        	if ($a === false || empty($shortcuts[$a]) || count(explode(',', $shortcuts[$a])) < 5) {
        		http_response_code(404);
        		exit;
        	}
        	if($_POST){
        		// Rebuild the shortcut list
        		$shortcuts = explode("\r\n",$user['fleet_shortcut']);
        		if(!empty($_POST["delete"])){
        			unset($shortcuts[$a]);
        			$user['fleet_shortcut'] =  implode("\r\n",$shortcuts);
        			Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE universe_id = {{universe}} AND id=?', "users", [$user['fleet_shortcut'], $user['id']]);
        			Page::message($lang['shortcut_deleted'], $lang['shortcut_delete']);
        		}
        		else{
        			$r = explode(",",$shortcuts[$a]);
        			$r[0] = strip_tags($_POST['n'] ?? '');
        			$r[1] = intval($_POST['g'] ?? 0);
        			$r[2] = intval($_POST['s'] ?? 0);
        			$r[3] = intval($_POST['p'] ?? 0);
        			$r[4] = intval($_POST['t'] ?? 0);
        			$shortcuts[$a] = implode(",",$r);
        			$user['fleet_shortcut'] =  implode("\r\n",$shortcuts);
        			Database::query('UPDATE {{table}} SET fleet_shortcut=? WHERE universe_id = {{universe}} AND id=?', "users", [$user['fleet_shortcut'], $user['id']]);
        			Page::message($lang['shortcut_edited'], $lang['shortcut_edit']);
        		}
        	}
        	if($user['fleet_shortcut']){

        		$shortcuts = explode("\r\n",$user['fleet_shortcut']);
        		$c = explode(',',$shortcuts[$a]);

        		$page = "<form method=POST><table border=0 cellpadding=0 cellspacing=1 width=519>
	<tr height=20>
	<td colspan=2 class=c>Editer: " . Html::escape($c[0]) . " [" . (int) $c[1] . ":" . (int) $c[2] . ":" . (int) $c[3] . "]</td>
	</tr>";
        		//if($i==0){$page .= "";}
        		$page .= "<tr height=\"20\"><th>
		<input type=hidden name=a value=" . (int) $a . ">
		<input type=text name=n value=\"" . Html::escape($c[0]) . "\" size=32 maxlength=32>
		<input type=text name=g value=\"" . (int) $c[1] . "\" size=3 maxlength=1>
		<input type=text name=s value=\"" . (int) $c[2] . "\" size=3 maxlength=3>
		<input type=text name=p value=\"" . (int) $c[3] . "\" size=3 maxlength=3>
		 <select name=t>";
        		$page .= '<option value="1"'.(($c[4]==1)?" SELECTED":"").">" . $lang['fl_planet'] . "</option>";
        		$page .= '<option value="2"'.(($c[4]==2)?" SELECTED":"").">" . $lang['fl_ruins'] . "</option>";
        		$page .= '<option value="3"'.(($c[4]==3)?" SELECTED":"").">Lune</option>";
        		$page .= "</select>
		</th></tr><tr>
		<th><input type=reset value=\"{$lang['sys_reset']}\"> <input type=submit value=\"{$lang['sys_save']}\"> <input type=submit name=delete value=\"{$lang['sys_delete']}\">";
        		$page .= "</th></tr>";

        	}else{Page::message($lang['shortcut_saved'], $lang['shortcut_save']);}

        	$page .= '<tr><td colspan=2 class=c><a href=index.php?page=fleetshortcut>' . $lang['sys_back'] . '</a></td></tr></tr></table></form>';

        }
        else{

        	$page = '<table border="0" cellpadding="0" cellspacing="1" width="519">
	<tr height="20">
	<td colspan="2" class="c">' . $lang['shortcut_title'] . ' (<a href="index.php?page=fleetshortcut&mode=add">' . $lang['shortcut_add'] . '</a>)</td>
	</tr>';

        	if($user['fleet_shortcut']){
        		/* fleet_shortcut stores one shortcut per line: name,galaxy,system,planet,type */
        		$shortcuts = explode("\r\n",$user['fleet_shortcut']);
        		$i=$e=0;
        		foreach($shortcuts as $a => $b){
        			if($b!=""){
        			$c = explode(',', $b);
        			if (count($c) < 5) { continue; }
        			if($i==0){$page .= "<tr height=\"20\">";}
        			$page .= "<th><a href=\"index.php?page=fleetshortcut&a=".$e++."\">";
        			$page .= Html::escape($c[0]) . " " . (int) $c[1] . ":" . (int) $c[2] . ":" . (int) $c[3];
        			//Mark moon and debris field destinations.
        			if($c[4]==2){$page .= " (E)";}elseif($c[4]==3){$page .= " (L)";}
        			$page .= "</a></th>";
        			if($i==1){$page .= "</tr>";}
        			if($i==1){$i=0;}else{$i=1;}
        			}

        		}
        		if($i==1){$page .= "<th></th></tr>";}

        	}else{$page .= "<th colspan=\"2\">" . $lang['shortcut_none'] . "</th>";}

        	$page .= '<tr><td colspan=2 class=c><a href=index.php?page=fleet>' . $lang['sys_back'] . '</a></td></tr></tr></table>';
        }
        Page::display($page,"Shortcutmanager");

        // Created by Perberos. All rights reversed (C) 2006
    }
}
