<?php

// Staff actions on players: resources, moons, bans, passwords and messages. Values come from
// requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\Sanctions;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;

final class PlayerToolsController implements \Xmke\Xnova\Http\Controller
{
    private const string USER_ID = 'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?';

    public function handle(): void
    {
        $this->messages();
    }

    public function addMoney(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::load('admin/interface');
        if (($_POST['mode'] ?? '') == 'addit') {
            $id = Request::int('id', 0, 'post');
            $metal = Request::int('metal', 0, 'post');
            $crystalAmount = Request::int('crystal_amount', 0, 'post');
            $deuteriumAmount = Request::int('deut', 0, 'post');
            if (Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'planets', [$id]) === null) {
                Page::adminMessage($lang['adm_am_ttle'] . ': #' . $id . ' ?', $lang['adm_am_ttle']);
            }
            Database::query('UPDATE {{table}} SET `metal` = GREATEST(`metal` + ?, 0), `crystal` = GREATEST(`crystal` + ?, 0), `deuterium` = GREATEST(`deuterium` + ?, 0) WHERE universe_id = {{universe}} AND `id` = ? ', 'planets', [$metal, $crystalAmount, $deuteriumAmount, $id]);
            StaffLog::record('credit', StaffLog::TARGET_PLANET, $id, StaffLog::planetLabel($id), sprintf('metal %+d, crystal %+d, deuterium %+d', $metal, $crystalAmount, $deuteriumAmount));
            Page::adminMessage($lang['adm_am_done'], $lang['adm_am_ttle'], 'lime');
        }
        Page::display(Template::render('admin/add_money', $lang), $lang['adm_am_ttle'], false, true);
    }

    public function addMoon(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::load('admin/addmoon');
        if (($_POST['mode'] ?? '') == 'addit') {
            $moonName = $_POST['name'];
            $planet = Database::fetch('SELECT galaxy, `system`, planet, id_owner FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$_POST['user']]);
            [$galaxy, $system, $position, $owner] = [$planet['galaxy'], $planet['system'], $planet['planet'], $planet['id_owner']];
            PlanetFactory::createMoon($galaxy, $system, $position, $owner, time(), $moonName, 20);
            StaffLog::record('add_moon', StaffLog::TARGET_PLAYER, (int) $owner, StaffLog::playerName((int) $owner), sprintf('%s [%d:%d:%d]', $moonName, $galaxy, $system, $position));
            Page::adminMessage($lang['addm_done'], $lang['addm_title'], 'lime');
        }
        Page::display(Template::render('admin/add_moon', $lang), $lang['addm_title'], false, true);
    }

    public function ban(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::load('admin/interface');
        if (($_POST['mode'] ?? '') == 'banit') {
            Csrf::requirePost();
            [$name, $banReason] = [$_POST['name'], $_POST['why']];
            $now = time();
            $bannedUntil = $now + ($_POST['days'] * 86400 + $_POST['hour'] * 3600 + $_POST['mins'] * 60 + $_POST['secs']);
            $mail = (string) (Account::current()['email'] ?? '');
            Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, `who` = ?, `theme` = ?, `who2` = ?, `time` = ?, `longer` = ?, `author` = ?, `email` = ?;', 'banned', [$name, $banReason, $name, $now, $bannedUntil, $user['username'], $mail]);
            Database::query("UPDATE {{table}} SET `banned` = '1', `banned_until` = ? WHERE universe_id = {{universe}} AND `username` = ?;", 'users', [$bannedUntil, $name]);
            $targetId = (int) Database::fetchColumn(self::USER_ID, 'users', [$name]);
            StaffLog::record('ban', StaffLog::TARGET_PLAYER, $targetId, (string) $name, trim($banReason . ' (' . date('d/m/Y H:i', (int) $bannedUntil) . ')'));
            if ($targetId > 0) {
                Sanctions::notifyBan($targetId, (string) $banReason, (int) $bannedUntil);
            }
            Page::adminMessage(Html::escape($lang['adm_bn_thpl'] . ' ' . $name . ' ' . $lang['adm_bn_isbn']), $lang['adm_bn_ttle'], 'lime');
        }
        Page::display(Template::render('admin/banned', $lang + ['csrf_token' => Csrf::token()]), $lang['adm_bn_ttle'], false, true);
    }

    public function unban(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        $parse = $lang + ['csrf_token' => Csrf::token()];
        if (($_GET['mode'] ?? '') != 'change') {
            $parse['Name'] = $lang['adm_player_name'];
        } else {
            Csrf::requirePost();
            $playerName = is_string($_POST['nam'] ?? null) ? trim($_POST['nam']) : '';
            if ($playerName === '') {
                Page::adminMessage($lang['adm_player_name'], $lang['sys_error_title'] ?? 'Error');
            }
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND who2=?', 'banned', [$playerName]);
            Database::query('UPDATE {{table}} SET banned=0, banned_until=0 WHERE universe_id = {{universe}} AND username=?', 'users', [$playerName]);
            $targetId = (int) Database::fetchColumn(self::USER_ID, 'users', [$playerName]);
            StaffLog::record('unban', StaffLog::TARGET_PLAYER, $targetId, $playerName);
            if ($targetId > 0) {
                Sanctions::notifyLift($targetId, 'ban');
            }
            Page::adminMessage(Language::format($lang['adm_unban_done'], ['player' => Html::escape($playerName)]), 'Information', 'lime');
        }
        Page::display(Template::render('admin/unbanned', $parse), 'Overview', false, true);
    }

    public function changePassword(): void
    {
        global $user, $lang;
        if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
            http_response_code(403);
            Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/change_password');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
        }
        if (is_string($_POST['md5q'] ?? null) && $_POST['md5q'] !== '' && is_string($_POST['user'] ?? null)) {
            // The password is the one of the player's lobby account (every universe of the account);
            // lobby administrators and staff of the universe are out of reach.
            $result = Database::query(
                'UPDATE {{table}}accounts AS a JOIN {{table}}users AS u ON u.account_id = a.id
                 SET a.password = ?
                 WHERE u.universe_id = {{universe}} AND u.username = ? AND u.authlevel < ? AND a.lobby_admin = 0',
                '', [Authentication::hash($_POST['md5q']), $_POST['user'], LEVEL_ADMIN]
            );
            if ($result->rowCount() === 0) {
                http_response_code(403);
                Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
            }
            StaffLog::record('password', StaffLog::TARGET_PLAYER, (int) Database::fetchColumn(self::USER_ID, 'users', [$_POST['user']]), (string) $_POST['user']);
            Page::adminMessage('OK !', 'Information', 'lime');
        }
        Page::display(Template::render('admin/change_password', $lang + ['csrf_token' => Csrf::token()]), $lang['md5_title'], false, true);
    }

    public function massMessage(): void
    {
        global $user, $lang, $game_config;
        Page::requireLevel(LEVEL_MODERATOR);
        if (!$_POST) {
            $parse = $lang + $game_config;
            $parse['debug'] = ($game_config['debug'] == 1) ? " checked='checked'/" : '';
            Page::display(Template::render('admin/mass_message_body', $parse), '', false, true);
        }
        if (($_GET['mode'] ?? null) != 'change') {
            return;
        }
        foreach (['message_text', 'message_subject'] as $field) {
            if (isset($_POST[$field]) && $_POST[$field] != '') {
                $game_config[$field] = $_POST[$field];
            }
        }
        [$senderColor, $rankLabel] = [LEVEL_ADMIN => ['red', 'Administrator'], LEVEL_OPERATOR => ['skyblue', 'Operator'], LEVEL_MODERATOR => ['yellow', 'Moderator']][(int) $user['authlevel']];
        if ($game_config['message_text'] != '' and $game_config['message_subject']) {
            // Sender and subject are shown as text (48 characters at most); the text is escaped so
            // that a moderator cannot put markup into every mailbox, administrators' included.
            $time = time();
            $from = mb_substr($rankLabel . ' ' . $user['username'], 0, 48);
            $subject = mb_substr((string) $game_config['message_subject'], 0, 48);
            $message = Template::render('admin/mass_message', ['color' => $senderColor, 'lines' => Html::lines((string) $game_config['message_text'])]);
            foreach (Database::fetchAll('SELECT `id` FROM {{table}} WHERE universe_id = {{universe}}', 'users') as $u) {
                Mailbox::send($u['id'], $user['id'], $time, 97, $from, $subject, $message);
            }
            StaffLog::record('mass_message', StaffLog::TARGET_UNIVERSE, 0, '', $subject);
            Page::adminMessage('OK !', 'Complete', 'lime');
        }
    }

    /** Messages of every player, by type, 25 by page. */
    public function messages(): void
    {
        global $lang;
        Page::requireLevel(LEVEL_OPERATOR);
        Language::load('admin/messagelist');
        $currPage = !empty($_POST['curr']) ? max(1, (int) $_POST['curr']) : 1;
        $selected = (int) ($_POST['selected_type'] ?? 0);
        if (!empty($_POST['delsel']) || !empty($_POST['deldat']) || isset($_POST['delit'])) {
            Csrf::requirePost();
        }
        $selType = (int) ($_POST['type'] ?? $selected);
        $selPage = max(1, (int) ($_POST['page'] ?? 1));
        $pageCount = static fn (): float => ceil(Database::fetch('SELECT COUNT(*) AS `max` FROM {{table}} WHERE universe_id = {{universe}} AND `message_type` = ?;', 'messages', [$selected])['max'] / 25);

        $viewPage = 1;
        if ($selected != $selType) {
            $selected = $selType;
        } elseif ($currPage != $selPage) {
            $viewPage = $selPage;
        }
        if (!empty($_POST['prev'])) {
            $viewPage = max(1, $currPage - 1);
        } elseif (!empty($_POST['next'])) {
            $viewPage = min($currPage + 1, $pageCount());
        } elseif (!empty($_POST['delsel'])) {
            foreach ((array) ($_POST['sele'] ?? []) as $messageId => $value) {
                if ($value === 'on' && filter_var($messageId, FILTER_VALIDATE_INT)) {
                    Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `message_id` = ?;', 'messages', [$messageId]);
                }
            }
        } elseif (!empty($_POST['deldat'])) {
            $limitDate = mktime(0, 0, 0, $_POST['selmonth'], $_POST['selday'], $_POST['selyear']);
            if ($limitDate != false) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `message_time` <= ?;', 'messages', [$limitDate]);
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `time` <= ?;', 'combat_reports', [$limitDate]);
            }
        }
        if (isset($_POST['delit'])) {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `message_id` = ?;', 'messages', [$_POST['delit']]);
            Page::adminMessage($lang['mlst_mess_del'] . ' ( ' . (int) $_POST['delit'] . ' )', $lang['mlst_title'], 'lime');
        }
        $maxPage = $pageCount();

        $parse = ['mlst_data_page' => $viewPage, 'mlst_data_pagemax' => $maxPage, 'mlst_data_sele' => $selected, 'mlst_types' => [], 'mlst_pages' => [], 'mlst_data_rows' => ''] + $lang + ['csrf_token' => Csrf::token()];
        foreach ([0, 1, 2, 3, 4, 5, 15, 99] as $type) {
            $parse['mlst_types'][] = ['value' => $type, 'label' => $lang[str_replace(' ', '_', sprintf('mlst_mess_typ_%2s', $type))], 'selected' => $selected == $type];
        }
        for ($page = 1; $page <= $maxPage; $page++) {
            $parse['mlst_pages'][] = ['value' => $page, 'max' => $maxPage, 'selected' => $viewPage == $page];
        }
        $rows = Database::fetchAll('SELECT m.`message_id`, m.`message_from`, m.`message_owner`, m.`message_type`, m.`message_text`,
             m.`message_time`, u.`username` AS owner_name
             FROM {{table}}messages AS m LEFT JOIN {{table}}users AS u ON u.`id` = m.`message_owner` AND u.universe_id = m.universe_id WHERE m.universe_id = {{universe}} AND m.`message_type` = ? ORDER BY m.`message_time` DESC LIMIT ?,25;', '', [$selected, max(0, ($viewPage - 1) * 25)]);
        foreach ($rows as $row) {
            $parse['mlst_data_rows'] .= Template::render('admin/messagelist_table_rows', [
                'mlst_id' => $row['message_id'],
                'mlst_from' => $row['message_from'],
                'mlst_to' => ($row['owner_name'] ?? '') . ' ID:' . $row['message_owner'],
                // Same rendering as the mailbox: player text escaped, game messages formatted.
                'mlst_text' => UserText::message($row),
                'mlst_time' => gmdate('d. M Y H:i:s', $row['message_time']),
            ]);
        }
        Page::display(Template::render('admin/messagelist_body', $parse), $lang['mlst_title'], false, true);
    }
}
