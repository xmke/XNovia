<?php

// Mailbox: categories, messages of a category, deletion and private messages. Values come from
// requests and the database as strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Admin\Sanctions;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;

final class MessagesController implements \Xmke\Xnova\Http\Controller
{
    private const array TYPES = [100, 0, 1, 2, 3, 4, 5, 15, 99, 97];
    /** Background of a message by type when every category is shown. */
    private const array BACKGROUND = [0 => '#663366', 1 => '#336666', 2 => '#000099', 3 => '#666666', 4 => '#999999', 5 => '#999999', 15 => '#999999', 99 => '#999999', 100 => '#999999', 97 => '#999999'];
    private const string COLUMNS = 'SELECT message_id, message_time, message_from, message_subject, message_type, message_sender, message_text FROM {{table}} WHERE universe_id = {{universe}} AND `message_owner` = ?';

    public function handle(): void
    {
        global $user, $lang, $messfields;
        if (!isset($user['authlevel'])) {
            header('Location: index.php?page=login');
        }
        Language::load('messages');
        $ownerId = $_GET['id'] ?? '';
        $mode = isset($_GET['mode']) ? (string) $_GET['mode'] : '';
        // Message types only: the category is written back into the page and used as a column key.
        $category = static fn (mixed $value): int => in_array((int) $value, self::TYPES, true) && is_numeric($value) ? (int) $value : 100;
        $MessCategory = isset($_GET['messcat']) ? (string) $_GET['messcat'] : '';
        if ($MessCategory !== '') {
            $MessCategory = $category($MessCategory);
        }
        // Unread counters per type (users_mnl): read by this page only.
        $user += Database::fetch('SELECT ' . implode(', ', \Xmke\Xnova\Game\Player::MNL) . ' FROM {{table}} WHERE player_id = ?', 'users_mnl', [$user['id']]) ?? [];
        $waiting = [];
        $totals = [];
        foreach (self::TYPES as $type) {
            $waiting[$type] = $user[$messfields[$type]];
            $totals[$type] = 0;
        }
        if ($mode !== 'write') {
            foreach (Database::fetchAll('SELECT message_type, COUNT(*) AS total FROM {{table}} WHERE universe_id = {{universe}} AND message_owner = ? GROUP BY message_type', 'messages', [$user['id']]) as $row) {
                $totals[$row['message_type']] = ($totals[$row['message_type']] ?? 0) + (int) $row['total'];
                $totals[100] += (int) $row['total'];
            }
        }

        if ($mode === 'write') {
            $page = $this->write($ownerId);
        } elseif ($mode === 'delete' || $mode === 'show') {
            if ($mode === 'delete') {
                $this->delete($_POST['deletemessages'] ?? '');
                $MessCategory = $category($_POST['category'] ?? 100);
            }
            if ($MessCategory == 100) {
                $messages = Database::query(self::COLUMNS . ' ORDER BY `message_time` DESC;', 'messages', [$user['id']]);
                // Counters of users_mnl and their total (new_message) of users.
                $reset = [];
                for ($type = 0; $type < 101; $type++) {
                    if (in_array($type, self::TYPES)) {
                        $reset[] = Database::identifier($messfields[$type]) . ' = 0';
                    }
                }
                Database::query("UPDATE {{table}}users AS u JOIN {{table}}users_mnl AS um ON um.player_id = u.id SET " . implode(', ', $reset) . ' WHERE u.universe_id = {{universe}} AND u.id = ?', '', [$user['id']]);
            } else {
                $messages = Database::query(self::COLUMNS . ' AND `message_type` = ? ORDER BY `message_time` DESC;', 'messages', [$user['id'], $MessCategory]);
                if ($waiting[$MessCategory] != '') {
                    $total = Database::identifier($messfields[100]);
                    Database::query("UPDATE {{table}}users AS u JOIN {{table}}users_mnl AS um ON um.player_id = u.id SET " . Database::identifier($messfields[$MessCategory]) . " = 0, {$total} = GREATEST(0, {$total} - ?) WHERE u.universe_id = {{universe}} AND u.id = ?", '', [$waiting[$MessCategory], $user['id']]);
                }
            }
            $list = [];
            foreach ($messages->fetchAll(\PDO::FETCH_ASSOC) as $message) {
                $list[] = [
                    'id' => (int) $message['message_id'],
                    'date' => date('m-d H:i:s O', $message['message_time']),
                    'from' => stripslashes($message['message_from'] ?? ''),
                    'subject' => stripslashes($message['message_subject'] ?? ''),
                    'sender' => $message['message_sender'],
                    // Players' messages can be answered.
                    'answer' => $message['message_type'] == 1 ? $lang['mess_answer_prefix'] . $message['message_subject'] : false,
                    // Every category together: coloured by type.
                    'background' => $MessCategory == 100 ? self::BACKGROUND[$message['message_type']] : false,
                    'text' => UserText::message($message),
                ];
            }
            $page = Template::render('messages_list', array_replace($lang, ['category' => $MessCategory, 'messages' => $list]));
        } else {
            $categories = array_map(static fn (int $type): array => ['type' => $type, 'label' => $lang['type'][$type], 'waiting' => $waiting[$type], 'total' => $totals[$type]], self::TYPES);
            $page = Template::render('messages_overview', array_replace($lang, ['categories' => $categories]));
        }
        Page::display($page, $lang['mess_pagetitle']);
    }

    /** Private message to a player. */
    private function write($ownerId): string
    {
        global $user, $lang;
        if (!is_numeric($ownerId)) {
            Page::message($lang['mess_no_ownerid'], $lang['mess_error']);
        }
        $owner = Database::fetch(
            'SELECT u.username, g.id_planet, g.galaxy, g.system, g.planet
                 FROM {{table}}users AS u
                 LEFT JOIN {{table}}galaxy AS g ON g.id_planet = u.id_planet AND g.universe_id = {{universe}}
                 WHERE u.universe_id = {{universe}} AND u.id = ? LIMIT 1',
            '', [(int) $ownerId]
        );
        if ($owner === null) {
            Page::message($lang['mess_no_owner'], $lang['mess_error']);
        }
        if ($owner['id_planet'] === null) {
            Page::message($lang['mess_no_ownerpl'], $lang['mess_error']);
        }
        $errorLabel = '';
        $sent = false;
        $error = 0;
        if ($_POST) {
            if (!$_POST['subject']) {
                $error++;
                $errorLabel = $lang['mess_no_subject'];
            }
            if (!$_POST['text']) {
                $error++;
                $errorLabel = $lang['mess_no_text'];
            }
            // Messaging muted by a sanction of the staff.
            $mutedUntil = $error == 0 ? Sanctions::mutedUntil((int) $user['id']) : 0;
            if ($mutedUntil > 0) {
                Language::load('sanctions');
                $error++;
                $errorLabel = Language::format($lang['sanction_muted'], ['endDate' => date('d/m/Y H:i', $mutedUntil)]);
            }
            if ($error == 0 && !RateLimit::hit(['message:' . (int) $user['id'] => 30], 600)) {
                RateLimit::refuse(600);
            }
            if ($error == 0) {
                $subject = $_POST['subject'];
                Mailbox::send($ownerId, $user['id'], '', 1, $user['username'] . ' [' . $user['galaxy'] . ':' . $user['system'] . ':' . $user['planet'] . ']', $subject, trim($_POST['text']));
                $sent = true;
            }
        }
        return Template::render('messages_pm_form', [
            'error_label' => $errorLabel, 'message_sent' => $sent, 'message_sent_label' => $lang['mess_sended'], 'error_occured' => $error > 0,
            'Send_message' => $lang['mess_pagetitle'], 'Recipient' => $lang['mess_recipient'], 'Subject' => $lang['mess_subject'],
            'Message' => $lang['mess_message'], 'characters' => $lang['mess_characters'], 'Envoyer' => $lang['mess_envoyer'], 'id' => $ownerId,
            'to' => $owner['username'] . ' [' . $owner['galaxy'] . ':' . $owner['system'] . ':' . $owner['planet'] . ']',
            'subject' => $subject ?? $lang['mess_no_subject'],
        ]);
    }

    /** Deletes every message, the marked ones or the unmarked ones shown. */
    private function delete($what): void
    {
        global $user;
        if ($what === 'deleteall') {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND message_owner = ?', 'messages', [$user['id']]);
        } elseif ($what === 'deletemarked' || $what === 'deleteunmarked') {
            $ids = [];
            foreach ($_POST as $field => $answer) {
                if ($what === 'deletemarked' && $answer === 'on' && preg_match('/^delmes([0-9]+)$/D', $field, $match)) {
                    $ids[] = (int) $match[1];
                } elseif ($what === 'deleteunmarked' && preg_match('/^showmes([0-9]+)$/D', $field, $match) && !isset($_POST['delmes' . $match[1]])) {
                    $ids[] = (int) $match[1];
                }
            }
            if ($ids !== []) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND message_owner = ? AND message_id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', 'messages', [$user['id'], ...$ids]);
            }
        }
    }
}
