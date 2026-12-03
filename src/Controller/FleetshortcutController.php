<?php

// Page code moved from fleetshortcut.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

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
        	$data = ['form' => ['edit' => false, 'name' => '', 'galaxy' => '', 'system' => '', 'planet' => '', 'type_planet' => true, 'type_debris' => false, 'type_moon' => false]];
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
        	if(!$user['fleet_shortcut']){
        		Page::message($lang['shortcut_saved'], $lang['shortcut_save']);
        	}
        	$c = explode(',', explode("\r\n", $user['fleet_shortcut'])[$a]);
        	$data = ['form' => [
        		'edit' => true,
        		'index' => (int) $a,
        		'name' => $c[0],
        		'galaxy' => (int) $c[1],
        		'system' => (int) $c[2],
        		'planet' => (int) $c[3],
        		'type_planet' => $c[4] == 1,
        		'type_debris' => $c[4] == 2,
        		'type_moon' => $c[4] == 3,
        	]];
        }
        else{
        	/* fleet_shortcut stores one shortcut per line: name,galaxy,system,planet,type */
        	$cells = [];
        	foreach (explode("\r\n", (string) $user['fleet_shortcut']) as $b) {
        		$c = explode(',', $b);
        		if ($b == "" || count($c) < 5) {
        			continue;
        		}
        		$cells[] = [
        			'index' => count($cells),
        			'name' => $c[0],
        			'galaxy' => (int) $c[1],
        			'system' => (int) $c[2],
        			'planet' => (int) $c[3],
        			// Moon and debris field destinations.
        			'suffix' => $c[4] == 2 ? ' (E)' : ($c[4] == 3 ? ' (L)' : ''),
        		];
        	}
        	$rows = array_map(static fn (array $pair): array => ['cells' => $pair, 'pad' => count($pair) === 1], array_chunk($cells, 2));
        	$data = ['list' => ['has_shortcuts' => (bool) $user['fleet_shortcut'], 'rows' => $rows]];
        }
        Page::display(Template::render('fleetshortcut', $lang + $data), "Shortcutmanager");

        // Created by Perberos. All rights reversed (C) 2006
    }
}
