<?php

declare(strict_types=1);

/**
 * Admin tool: create random players (planets, buildings, research, fleets, defenses).
 */

use Xmke\Xnova\Admin\PlayerProfile;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Template;

define('INSIDE', true);
define('INSTALL', false);
define('IN_ADMIN', true);
require_once dirname(__DIR__) . '/common.php';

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
    $message = sprintf($lang['rnd_done'], $created, $lang['rnd_profile_' . $profile->value], microtime(true) - $started);
    if ($created < $count) {
        $message .= '<br>' . $lang['rnd_universe_full'];
    }
    Page::adminMessage($message . '<br>' . $lang['rnd_update_stats'], $lang['rnd_title'], 'lime');
}

Page::display($MustacheEngine->render(Template::get('admin/random_players'), $parse), $lang['rnd_title'], false, true);
