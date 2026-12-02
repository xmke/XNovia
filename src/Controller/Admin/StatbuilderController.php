<?php

// Page code moved from admin/statbuilder.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Security\Csrf;

final class StatbuilderController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        // Points follow each game event; this tool rebuilds them from the game state
        // (after a manual database change) and refreshes the rankings.
        if (strtolower(substr(PHP_SAPI, 0, 3)) == 'cli' || in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        	Language::load('admin/interface');

        	if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        		Page::adminMessage('<form method="post" action="index.php?page=admin/statbuilder"><p>' . $lang['adm_stat_explain'] . '</p><input type="submit" class="adm-btn-primary" value="' . $lang['adm_stat_run'] . '"></form>', $lang['adm_stat_title'], 'blue');
        	}
        	if (PHP_SAPI !== 'cli') {
        		Csrf::requirePost();
        	}
        	set_time_limit(0);
        	if (PHP_SAPI === 'cli') {
        		// Command line: every universe that is not archived.
        		$players = 0;
        		foreach (\Xmke\Xnova\Lobby\Universes::all() as $universe) {
        			if (!\Xmke\Xnova\Lobby\Universes::isArchived($universe)) {
        				$players += \Xmke\Xnova\Core\Universe::within((int) $universe['id'], static fn (): int => \Xmke\Xnova\Game\Score\Scoreboard::recalculateAll());
        			}
        		}
        	} else {
        		$players = \Xmke\Xnova\Game\Score\Scoreboard::recalculateAll();
        	}

        	StaffLog::record('statbuilder', StaffLog::TARGET_UNIVERSE, 0, '', $players . ' players');
        	Page::adminMessage(sprintf($lang['adm_stat_done'], $players), $lang['adm_stat_title'], 'lime');
        } else {
        	Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        
    }
}
