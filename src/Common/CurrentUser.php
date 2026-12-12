<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Common;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\View\Template;

/**
 * The player of the signed-in account in the universe of the session: online status and ban.
 */
final class CurrentUser
{
    /**
     * Player row (with its technologies) of the signed-in account in the current universe,
     * or [] when the account has no player there.
     */
    public static function load(): array
    {
        $account = Account::current();
        if ($account === null) {
            return [];
        }
        $route = Kernel::route();
        $light = $route?->light ?? false;
        $fields = 'u.id, u.account_id, u.username, u.authlevel, u.banned, u.banned_until, u.lang, u.current_planet';
        $techJoin = '';
        if (!$light) {
            $fields .= ', u.user_lastip, u.user_agent, u.onlinetime';
        }
        // The administration loads the inspected player's data separately.
        if (!$light && !$route?->admin) {
            $fields .= ', u.id_planet, u.galaxy, u.system, u.planet, u.vacation_mode, u.vacation_until, u.delete_account,
                u.new_message, u.fleet_shortcut, u.b_tech_planet, u.ally_id, u.ally_name, u.ally_request, u.ally_rank_id,
                u.lvl_miner, u.lvl_raid, u.xp_raid, u.xp_miner, u.raids, u.raids_won, u.raids_lost, '
                . Player::researchColumns() . ', ' . implode(', ', [...Player::RPG, ...Player::SETTINGS]);
            $techJoin = ' LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = u.universe_id' . Player::JOIN;
        }
        $userData = Database::fetch(
            "SELECT {$fields} FROM {{table}}users AS u{$techJoin} WHERE u.account_id = ? AND u.universe_id = {{universe}}",
            '', [$account['id']]
        );
        if ($userData === null) {
            return [];
        }
        // Lobby administrators administer every universe they enter.
        if (Account::isLobbyAdmin()) {
            $userData['authlevel'] = max((int) $userData['authlevel'], LEVEL_ADMIN);
        }

        // Online status: written at most once per ONLINE_STATUS_INTERVAL seconds, or
        // when the address or browser changed (it used to be one UPDATE per page).
        if (!$light) { // the requested page handles the rest
            $now = time();
            $address = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            if ($now - (int) $userData['onlinetime'] >= ONLINE_STATUS_INTERVAL
                || (string) $userData['user_lastip'] !== $address || (string) $userData['user_agent'] !== $agent) {
                Database::query(
                    'UPDATE {{table}} SET `onlinetime` = ?, `current_page` = ?, `user_lastip` = ?, `user_agent` = ?
                     WHERE `id` = ? AND universe_id = {{universe}} LIMIT 1',
                    'users', [$now, (string) ($_SERVER['REQUEST_URI'] ?? ''), $address, $agent, $userData['id']]
                );
                \Xmke\Xnova\Admin\MultiAccounts::recordAddress((int) $userData['id'], $address, $now);
                $userData['onlinetime'] = $now;
            }
        }
        return $userData;
    }

    /**
     * The player, after the ban of the universe: an expired ban is lifted, a running one
     * ends the request with the ban page.
     */
    public static function check(): array
    {
        Language::load('admin/interface');
        $user = self::load();
        if ($user === []) {
            return [];
        }
        if ($user['banned'] == "1" && (int) ($user['banned_until'] ?? 0) > 0 && (int) $user['banned_until'] <= time()) {
            Database::query('UPDATE {{table}} SET banned = 0, banned_until = 0 WHERE id = ? AND universe_id = {{universe}}', 'users', [$user['id']]);
            Database::query('DELETE FROM {{table}} WHERE who = ? AND universe_id = {{universe}}', 'banned', [$user['username']]);
            $user['banned'] = 0;
        }
        if ($user['banned'] == "1") {
            self::bannedPage((int) ($user['banned_until'] ?? 0));
        }
        return $user;
    }

    /** Ban page (universe or lobby ban), then the request ends. */
    public static function bannedPage(int $until): never
    {
        global $lang;
        Language::load('system');
        if ($until > 0) {
            $lang['banned_account_text'] = Language::format($lang['banned_account_until'], ['endDate' => date('d/m/Y H:i', $until)]);
        }
        http_response_code(403);
        die(Template::render('usr_banned', $lang));
    }
}
