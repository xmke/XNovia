<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Common;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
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
        // Technologies are joined in so that no page needs a second query for them.
        $light = \Xmke\Xnova\Http\Kernel::route()?->light ?? false;
        // Officers and settings too (one primary key lookup per table).
        $fields = $light ? 'u.id, u.account_id, u.username, u.authlevel, u.banned, u.banned_until, u.lang, u.current_planet' : 'u.*, t.*, ur.*, us.*';
        $techJoin = $light ? '' : ' LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id AND t.universe_id = {{universe}}' . \Xmke\Xnova\Game\Player::JOIN;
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
