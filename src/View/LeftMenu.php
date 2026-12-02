<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Common\Language;

/**
 * Navigation column shown on the left of every in-game and administration page.
 */
final class LeftMenu
{
    /** @param array<string, mixed> $user */
    public static function game(array $user): string
    {
        global $lang, $game_config;

        Language::load('leftmenu');

        return Template::render('left_menu', [
            'lm_tx_serv' => $game_config['resource_multiplier'],
            'lm_tx_energy' => $game_config['energy_multiplier'] ?? 1,
            'lm_tx_game' => $game_config['game_speed'] / 2500,
            'lm_tx_fleet' => $game_config['fleet_speed'] / 2500,
            'lm_tx_queue' => MAX_FLEET_OR_DEFS_PER_ROW,
            'XNovaRelease' => VERSION,
            'servername' => $game_config['game_name'],
            'forum_url' => $game_config['forum_url'],
            'userIsAdmin' => (int) ($user['authlevel'] ?? 0) > 0,
            'link_enable' => $game_config['link_enable'] == 1,
            'link_url' => $game_config['link_enable'] == 1 ? $game_config['link_url'] : '',
            'link_name' => $game_config['link_enable'] == 1 ? $game_config['link_name'] : '',
            'enable_announces' => $game_config['enable_announces'] == 1,
            'enable_marchand' => $game_config['enable_marchand'] == 1,
            'enable_notes' => $game_config['enable_notes'] == 1,
            'enable_officers' => ($game_config['enable_officers'] ?? '1') == 1,
            'enable_stock' => ($game_config['stock_enabled'] ?? '0') === '1',
            'logout_query' => Csrf::query(),
        ] + $lang);
    }

    /** @param array<string, mixed> $user */
    public static function admin(array $user): string
    {
        global $lang, $game_config;

        Language::load('leftmenu');

        return Template::render('admin/left_menu', [
            'XNovaRelease' => VERSION,
            'servername' => $game_config['game_name'],
            'isAdminLevel' => (int) ($user['authlevel'] ?? 0) === LEVEL_ADMIN,
        ] + $lang);
    }
}
