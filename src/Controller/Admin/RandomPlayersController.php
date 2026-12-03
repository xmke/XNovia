<?php

// Page code moved from admin/random_players.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Admin\PlayerProfile;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Template;

final class RandomPlayersController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        /**
         * Admin tool: create random players (planets, buildings, research, fleets, defenses).
         */



        if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }

        Language::load('admin/randomplayers');

        $parse = $lang;
        $parse['max_players'] = RandomPlayerGenerator::MAX_PER_RUN;
        $parse['default_profile'] = array_search(PlayerProfile::Random, PlayerProfile::SLIDER, true);
        $parse['profile_labels'] = implode('|', array_map(
            static fn (PlayerProfile $profile): string => $lang['rnd_profile_' . $profile->value],
            PlayerProfile::SLIDER,
        ));

        if (Request::isPost()) {
            $count = (int) ($_POST['count'] ?? 0);
            $profile = PlayerProfile::fromSlider((int) ($_POST['profile'] ?? -1));
            if ($count < 1 || $count > RandomPlayerGenerator::MAX_PER_RUN) {
                Page::adminMessage(sprintf($lang['rnd_bad_count'], RandomPlayerGenerator::MAX_PER_RUN), $lang['rnd_title']);
            }

            set_time_limit(0);
            $started = microtime(true);
            $created = (new RandomPlayerGenerator())->generate($count, $profile);
            $lines = [sprintf($lang['rnd_done'], $created, $lang['rnd_profile_' . $profile->value], microtime(true) - $started)];
            if ($created < $count) {
                $lines[] = $lang['rnd_universe_full'];
            }
            $lines[] = $lang['rnd_update_stats'];
            StaffLog::record('random_players', StaffLog::TARGET_UNIVERSE, 0, '', $created . ' players');
            Page::adminMessage(\Xmke\Xnova\View\Template::render('admin/lines', ['lines' => $lines]), $lang['rnd_title'], 'lime');
        }

        Page::display($MustacheEngine->render(Template::get('admin/random_players'), $parse), $lang['rnd_title'], false, true);
        
    }
}
