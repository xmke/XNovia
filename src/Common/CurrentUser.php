<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Common;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;

/**
 * The signed-in player: session or remember-me cookie, ban and maintenance checks.
 */
final class CurrentUser
{
    public static function fromSession($IsUserChecked)
    {
        global $lang, $game_config, $user;

        Language::load('cookies');
        
        // Technologies are joined in so that no page needs a second query for them.
        $qryless = \Xmke\Xnova\Http\Kernel::route()?->light ?? false;
        $fields = $qryless ? 'u.id, u.authlevel, u.banned, u.banned_until, u.password, u.lang' : 'u.*, t.*';
        $techJoin = $qryless ? '' : ' LEFT JOIN {{table}}users_tech AS t ON t.uid = u.id';
        $userData = null;
        if (isset($_SESSION['user_id'], $_SESSION['password_version'])) {
            $userData = Database::fetch("SELECT {$fields} FROM {{table}}users AS u{$techJoin} WHERE u.id = ?", '', [$_SESSION['user_id']]);
            if ($userData === null || !hash_equals(hash('sha256', $userData['password']), $_SESSION['password_version'])) {
                $userData = null;
                unset($_SESSION['user_id'], $_SESSION['password_version'], $_SESSION['csrf_token']);
            }
        } else {
            $token = $_COOKIE[Authentication::REMEMBER_COOKIE] ?? null;
            if (Authentication::validToken($token)) {
                $userData = Database::fetch(
                    "SELECT {$fields} FROM {{table}}auth_tokens AS a JOIN {{table}}users AS u ON u.id = a.user_id{$techJoin}
                     WHERE a.purpose = 'remember' AND a.token_hash = ? AND a.expires_at > ?
                     AND a.password_version = SHA2(u.password, 256)",
                    '', [hash('sha256', $token), time()]
                );
                if ($userData !== null) {
                    Authentication::startSession($userData);
                }
            }
        }

        if ($userData === null) {
            return ['state' => false, 'record' => []];
        }

        // Online status: written at most once per ONLINE_STATUS_INTERVAL seconds, or
        // when the address or browser changed (it used to be one UPDATE per page).
        if (!$qryless) { // the requested page handles the rest
            $now = time();
            $address = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            if ($now - (int) $userData['onlinetime'] >= ONLINE_STATUS_INTERVAL
                || (string) $userData['user_lastip'] !== $address || (string) $userData['user_agent'] !== $agent) {
                Database::query(
                    'UPDATE {{table}} SET `onlinetime` = ?, `current_page` = ?, `user_lastip` = ?, `user_agent` = ? WHERE `id` = ? LIMIT 1',
                    'users', [$now, (string) ($_SERVER['REQUEST_URI'] ?? ''), $address, $agent, $userData['id']]
                );
                $userData['onlinetime'] = $now;
            }
        }

        $IsUserChecked = true;

        return array(
            'state' => $IsUserChecked,
            'record' => $userData
            );
    }

    public static function check($IsUserChecked)
    {
        global $user, $MustacheEngine, $lang;
        Language::load('admin/interface');
        $Result        = CurrentUser::fromSession( $IsUserChecked );
        $IsUserChecked = $Result['state'];

        if ($Result['record'] != false) {
            $user = $Result['record'];
            if ($user['banned'] == "1" && (int) ($user['banned_until'] ?? 0) > 0 && (int) $user['banned_until'] <= time()) {
                Database::query('UPDATE {{table}} SET banned = 0, banned_until = 0 WHERE id = ?', 'users', [$user['id']]);
                $user['banned'] = 0;
            }
            if ($user['banned'] == "1") {
                Language::load('system');
                if ((int) ($user['banned_until'] ?? 0) > 0) {
                    $lang['banned_account_text'] = sprintf($lang['banned_account_until'], date('d/m/Y H:i', (int) $user['banned_until']));
                }
                http_response_code(403);
                die ($MustacheEngine->render(Template::get('usr_banned'), $lang));
            }
            $RetValue['record'] = $user;
            $RetValue['state']  = $IsUserChecked;
        } else {
            $RetValue['record'] = array();
            $RetValue['state']  = false;
        }

        return $RetValue;
    }
}
