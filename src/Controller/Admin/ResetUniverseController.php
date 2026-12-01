<?php

// Page code moved from admin/reset_universe.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Planet\PlanetFactory;

final class ResetUniverseController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        Language::load('admin/interface');



        	$PageTpl   = Template::get("admin/reset_body");
        	$parse     = $lang;
        	$parse['csrf_token'] = Csrf::token();

        	if (($_POST['mode'] ?? '') === 'reset') {
        		Csrf::requirePost();
        		self::ResetUniverse ( $user );
        	} else {
        		$Page = $MustacheEngine->render($PageTpl, $parse);
        		Page::display($Page, $lang['adm_rz_ttle'], false, true);
        	}
        
    }

    private static function ResetUniverse( $CurrentUser ) {
    	global $lang;

    	if ((int) $CurrentUser['authlevel'] !== LEVEL_ADMIN) {
    		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
    	}

    	// Keep every account that was active during the last 15 days, with its home planet name.
    	$activeSince = time() - 15 * 24 * 60 * 60;
    	$keptUsers = Database::query(
    		'SELECT u.username, u.password, u.email, u.authlevel, u.galaxy, u.`system`, u.planet, u.register_time, p.name AS planet_name
		 FROM {{table}}users AS u JOIN {{table}}planets AS p ON p.id = u.id_planet
		 WHERE u.onlinetime > ? AND p.name <> \'\'',
    		'', [$activeSince]
    	)->fetchAll(PDO::FETCH_ASSOC);

    	// Deleting the accounts fires the triggers that remove their planets, statistics and technologies.
    	Database::query('DELETE FROM {{table}}', 'users');
    	foreach (['fleet_groups', 'alliance', 'announcements', 'banned', 'buddy', 'galaxy', 'errors', 'fleets', 'missile_attacks', 'moons', 'messages', 'notes', 'combat_reports', 'statpoints', 'planets', 'multi', 'declared'] as $table) {
    		Database::query('DELETE FROM {{table}}', $table);
    	}

    	foreach ($keptUsers as $keptUser) {
    		Database::query(
    			'INSERT INTO {{table}} SET `username` = ?, `email` = ?, `id_planet` = 0, `authlevel` = ?, `galaxy` = ?, `system` = ?, `planet` = ?, `register_time` = ?, `password` = ?;',
    			'users',
    			[$keptUser['username'], $keptUser['email'], $keptUser['authlevel'], $keptUser['galaxy'], $keptUser['system'], $keptUser['planet'], $keptUser['register_time'], $keptUser['password']]
    		);
    		$newUserId = Database::lastInsertId();
    		PlanetFactory::createPlanet($keptUser['galaxy'], $keptUser['system'], $keptUser['planet'], $newUserId, $keptUser['planet_name'], true);
    		$planet = Database::fetch('SELECT `id` FROM {{table}} WHERE `id_owner` = ? LIMIT 1;', 'planets', [$newUserId]);
    		Database::query('UPDATE {{table}} SET `id_planet` = ?, `current_planet` = ? WHERE `id` = ?;', 'users', [$planet['id'], $planet['id'], $newUserId]);
    	}
    	Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'users_amount\' LIMIT 1;', 'config', [count($keptUsers)]);

    	Page::adminMessage(count($keptUsers) . $lang['adm_rz_done'], $lang['adm_rz_ttle']);
    }
}
