<?php

// Alliance page: values come from requests and the database as strings, so the file keeps PHP's
// coercive typing mode. Three parts: the alliance information (anyone), the pages of the players
// without an alliance and the pages of the members. Every page ends the request.

namespace Xmke\Xnova\Controller;

use PDO;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\SerializedArray;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\MessageBox;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;

final class AllianceController implements \Xmke\Xnova\Http\Controller
{
    /** Sizes of alliance.ally_name and alliance.ally_tag. */
    private const int NAME_LENGTH = 32;
    private const int TAG_LENGTH = 8;
    /** Rights of a rank, in the column order of the rights table (check box u<rank>r<index>). */
    private const array RIGHTS = ['disband', 'kick', 'view_applications', 'member_list', 'manage_applications', 'administer', 'online_status', 'circular_mail', 'edit_rights'];

    private const string MEMBERS = 'SELECT u.id, u.username, u.galaxy, u.system, u.planet, u.ally_rank_id, u.ally_register_time, u.onlinetime,
                    (SELECT s.total_points FROM {{table}}statpoints AS s
                     WHERE s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = u.id LIMIT 1) AS total_points
             FROM {{table}}users AS u WHERE u.universe_id = {{universe}} AND u.ally_id = ?';

    /** @var array<string, mixed> alliance of the member */
    private array $ally = [];

    /** @var array<int, array<string, mixed>> ranks of the alliance */
    private array $ranks = [];

    /** @var array<string, mixed> rank of the member */
    private array $rank = [];

    public function handle(): void
    {
        global $user;
        if (empty($user['id'])) {
            echo Template::render('parent_redirect');
            exit;
        }
        $mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : '';
        $edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
        if ($mode === 'admin' && in_array($edit, ['ally', 'give', 'members', 'requests'], true)) {
            if (isset($_GET['kick'])) {
                http_response_code(405);
                header('Allow: POST');
                exit;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                Csrf::requirePost();
            }
        }
        Language::load('alliance');

        if ($mode === 'ainfo') {
            $this->information();
        }
        if ($user['ally_id'] == 0) {
            $this->withoutAlliance($mode);
        } elseif ($user['ally_request'] == 0) {
            $this->member($mode, $edit);
        }
    }

    /** Public information of an alliance, by tag or id. */
    private function information(): never
    {
        global $user, $lang;
        $a = intval($_GET['a'] ?? 0);
        $lang['Alliance_information'] = $lang['ally_info_title'];
        $columns = 'SELECT id, ally_name, ally_tag, ally_members, ally_image, ally_description, ally_web FROM {{table}} WHERE universe_id = {{universe}} AND ';
        if (isset($_GET['tag'])) {
            $allyrow = Database::fetch($columns . 'ally_tag=?', 'alliance', [$_GET['tag'] ?? '']);
        } elseif ($a != 0) {
            $allyrow = Database::fetch($columns . 'id=?', 'alliance', [$a]);
        } else {
            Page::message($lang['ally_not_found'], $lang['ally_info_title']);
        }
        if (!$allyrow) {
            Page::message($lang['ally_not_found'], $lang['ally_info_title']);
        }
        Page::display(Template::render('alliance_ainfo', array_replace($lang, [
            'id' => (int) $allyrow['id'], 'image' => UserText::url($allyrow['ally_image'] ?? ''), 'tag' => $allyrow['ally_tag'],
            'name' => $allyrow['ally_name'], 'members' => $allyrow['ally_members'],
            'description' => UserText::alliance($allyrow['ally_description'] ?? ''), 'web' => UserText::url($allyrow['ally_web'] ?? ''),
            'can_apply' => $user['ally_id'] == 0,
        ])), Language::format($lang['Info_of_Alliance'], ['alliance' => htmlspecialchars((string) $allyrow['ally_name'])]));
    }

    /** Create, search or apply to an alliance; an application waiting for an answer. */
    private function withoutAlliance(string $mode): never
    {
        global $user, $lang;
        if ($user['ally_request'] == 0) {
            match ($mode) {
                'make' => $this->create(),
                'search' => $this->search(),
                'apply' => $this->apply(intval($_GET['allyid'] ?? 0)),
                default => null,
            };
            Page::display(Template::render('alliance_defaultmenu', $lang), $lang['alliance']);
        }
        // The alliance may have been disbanded since the application (fetch() returns null).
        $allyTag = htmlspecialchars((string) (Database::fetch('SELECT ally_tag FROM {{table}} WHERE universe_id = {{universe}} AND id=? ORDER BY `id`', 'alliance', [intval($user['ally_request'])])['ally_tag'] ?? ''));
        if (!empty($_POST['bcancel'])) {
            Database::query('UPDATE {{table}} SET `ally_request`=0 WHERE universe_id = {{universe}} AND `id`=?', 'users', [$user['id']]);
            [$lang['request_text'], $lang['button_text']] = [Language::format($lang['Canceled_a_request_text'], ['alliance' => $allyTag]), $lang['Ok']];
        } else {
            [$lang['request_text'], $lang['button_text']] = [Language::format($lang['Waiting_a_request_text'], ['alliance' => $allyTag]), $lang['Delete_apply']];
        }
        Page::display(Template::render('alliance_apply_waitform', $lang), $lang['Your_request']);
    }

    private function create(): never
    {
        global $user, $lang;
        if (($_GET['yes'] ?? '') != 1 || !$_POST) {
            Page::display(Template::render('alliance_make', $lang), $lang['make_alliance']);
        }
        $newTag = self::allianceText($_POST['atag'] ?? null, self::TAG_LENGTH);
        $newName = self::allianceText($_POST['aname'] ?? null, self::NAME_LENGTH);
        if ($newTag === '') {
            Page::message($lang['have_not_tag'], $lang['make_alliance']);
        }
        if ($newName === '') {
            Page::message($lang['have_not_name'], $lang['make_alliance']);
        }
        if (self::tagTaken($newTag)) {
            Page::message(Language::format($lang['always_exist'], ['alliance' => htmlspecialchars($newTag)]), $lang['make_alliance']);
        }
        // The founder must still be without alliance (a second request may have created one).
        $created = Database::transaction(static function () use ($newName, $newTag, $user): bool {
            Database::query("INSERT INTO {{table}} SET universe_id = {{universe}}, `ally_name`=?, `ally_tag`=?, `ally_owner`=?, `ally_owner_range`='Leader', `ally_members`='1', `ally_register_time`=?", 'alliance', [$newName, $newTag, $user['id'], time()]);
            $allianceId = Database::lastInsertId();
            $joined = Database::query('UPDATE {{table}} SET `ally_id`=?, `ally_name`=?, `ally_register_time`=? WHERE universe_id = {{universe}} AND `id`=? AND ally_id = 0 AND ally_request = 0', 'users', [$allianceId, $newName, time(), $user['id']]);
            if ($joined->rowCount() !== 1) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$allianceId]);
                return false;
            }
            return true;
        });
        if (!$created) {
            Page::message($lang['it_is_not_posible_to_apply'], $lang['make_alliance']);
        }
        $tag = htmlspecialchars($newTag);
        Page::display(MessageBox::form(Language::format($lang['ally_maked'], ['alliance' => $tag]), Language::format($lang['alliance_has_been_maked'], ['alliance' => $tag]), '', $lang['Ok'], true), $lang['make_alliance']);
    }

    /** Same search as index.php?page=search. */
    private function search(): never
    {
        global $lang;
        $parse = $lang;
        $lang['searchtext'] = Html::escape($_POST['searchtext'] ?? '');
        $page = Template::render('alliance_searchform', $lang);
        if ($_POST) {
            $pattern = Database::containsPattern((string) ($_POST['searchtext'] ?? ''));
            $results = Database::fetchAll('SELECT id, ally_name, ally_tag, ally_members FROM {{table}} WHERE universe_id = {{universe}} AND (ally_name LIKE ? or ally_tag LIKE ?) LIMIT 30', 'alliance', [$pattern, $pattern]);
            if ($results !== []) {
                $parse['results'] = array_map(static fn (array $s): array => ['id' => (int) $s['id'], 'tag' => $s['ally_tag'], 'name' => $s['ally_name'], 'members' => $s['ally_members']], $results);
                $page .= Template::render('alliance_searchresult_table', $parse);
            }
        }
        Page::display($page, $lang['search_alliance']);
    }

    private function apply(int $allyid): never
    {
        global $user, $lang;
        if (!is_numeric($_GET['allyid'] ?? null) || $allyid <= 0 || $user['ally_request'] != 0 || $user['ally_id'] != 0) {
            Page::message($lang['it_is_not_posible_to_apply'], $lang['it_is_not_posible_to_apply']);
        }
        $allyrow = Database::fetch('SELECT ally_tag,ally_request,ally_request_notallow FROM {{table}} WHERE universe_id = {{universe}} AND id=?', 'alliance', [$allyid]);
        if (!$allyrow) {
            Page::message($lang['it_is_not_posible_to_apply'], $lang['it_is_not_posible_to_apply']);
        }
        // Alliance closed to applications by its administrators.
        if ((int) $allyrow['ally_request_notallow'] === 1) {
            Page::message($lang['No_allow_request'], $lang['it_is_not_posible_to_apply']);
        }
        if (($_POST['further'] ?? '') == $lang['Send']) {
            $applicationText = is_string($_POST['text'] ?? null) ? mb_substr(strip_tags($_POST['text']), 0, 5000) : '';
            Database::query('UPDATE {{table}} SET `ally_request`=?, ally_request_text=?, ally_register_time=? WHERE universe_id = {{universe}} AND `id`=? AND ally_id = 0 AND ally_request = 0', 'users', [$allyid, $applicationText, time(), $user['id']]);
            Page::message($lang['apply_registered'], $lang['your_apply']);
        }
        $textApply = $allyrow['ally_request'] ?: $lang['There_is_no_a_text_apply'];
        Page::display(Template::render('alliance_applyform', [
            'allyid' => $allyid, 'chars_count' => mb_strlen($textApply, 'UTF-8'), 'text_apply' => Html::escape($textApply),
            'Write_to_alliance' => Language::format($lang['Write_to_alliance'], ['alliance' => htmlspecialchars((string) $allyrow['ally_tag'])]),
        ] + $lang), $lang['Write_to_alliance']);
    }

    /** Pages of the members, by mode (and edit for the administration). */
    private function member(string $mode, string $edit): never
    {
        global $user, $lang;
        // The number of pending applications comes with the alliance row.
        $ally = Database::fetch(
            'SELECT a.id, a.ally_description, a.ally_image, a.ally_members, a.ally_name, a.ally_owner, a.ally_owner_range, a.ally_ranks, a.ally_request, a.ally_request_notallow, a.ally_tag, a.ally_text, a.ally_web, (SELECT COUNT(*) FROM {{table}}users AS r WHERE r.universe_id = {{universe}} AND r.ally_request = a.id) AS request_count
		 FROM {{table}}alliance AS a WHERE a.universe_id = {{universe}} AND a.id = ?',
            '', [$user['ally_id']]
        );
        if ($ally === null) {
            // The alliance no longer exists: detach the player.
            Database::query("UPDATE {{table}} SET `ally_id` = 0, `ally_name` = '', `ally_rank_id` = 0, `ally_request` = 0 WHERE universe_id = {{universe}} AND `id` = ?", 'users', [$user['id']]);
            Page::message($lang['ally_notexist'], $lang['your_alliance']);
        }
        $this->ally = $ally;
        $this->ranks = SerializedArray::decode($ally['ally_ranks'] ?? null);
        $this->rank = $this->ranks[(int) $user['ally_rank_id'] - 1] ?? [];

        match ($mode === 'admin' ? 'admin/' . $edit : $mode) {
            'exit' => $this->leave(),
            'memberslist' => $this->membersList(),
            'circular' => $this->circular(),
            'admin/rights' => $this->rights(),
            'admin/ally' => $this->settings(),
            'admin/give' => $this->give(),
            'admin/members' => $this->members(),
            'admin/requests' => $this->requests(),
            'admin/name' => $this->rename('newname', 'ally_name', self::NAME_LENGTH),
            'admin/tag' => $this->rename('newtag', 'ally_tag', self::TAG_LENGTH),
            'admin/exit' => $this->disband(),
            default => null,
        };

        if ($this->isOwner()) {
            $range = $ally['ally_owner_range'] != '' ? $ally['ally_owner_range'] : $lang['Founder'];
        } elseif ($user['ally_rank_id'] != 0 && isset($this->ranks[$user['ally_rank_id'] - 1]['name'])) {
            $range = $this->ranks[$user['ally_rank_id'] - 1]['name'];
        } else {
            $range = $lang['member'];
        }
        Page::display(Template::render('alliance_frontpage', array_replace($lang, [
            'can_see_members' => $this->can('member_list'),
            'can_admin' => $this->can('administer'),
            'can_mail' => $this->can('circular_mail'),
            // Pending membership applications.
            'requests' => $this->can('view_applications') ? (int) $ally['request_count'] : 0,
            'leave_form' => !$this->isOwner() ? MessageBox::form($lang['Exit_of_this_alliance'], '', 'index.php?page=alliance&mode=exit', $lang['Continue']) : '',
            'image' => UserText::url($ally['ally_image'] ?? ''),
            'range' => $range,
            'description' => UserText::alliance($ally['ally_description'] ?? ''),
            'text' => UserText::alliance($ally['ally_text'] ?? ''),
            'web' => UserText::url($ally['ally_web'] ?? ''),
            'tag' => $ally['ally_tag'],
            'members' => $ally['ally_members'],
            'name' => $ally['ally_name'],
        ])), $lang['your_alliance']);
    }

    private function isOwner(): bool
    {
        global $user;
        return $this->ally['ally_owner'] == $user['id'];
    }

    /** The founder has every right; the other members those of their rank. */
    private function can(string $right): bool
    {
        return $this->isOwner() || (int) ($this->rank[$right] ?? 0) === 1;
    }

    private function denyUnless(bool $allowed, string $title, bool $forbidden = false): void
    {
        global $lang;
        if (!$allowed) {
            if ($forbidden) {
                http_response_code(403);
            }
            Page::message($lang['Denied_access'], $title);
        }
    }

    private function leave(): never
    {
        global $user, $lang;
        if ($this->isOwner()) {
            Page::message($lang['Owner_cant_go_out'], $lang['Alliance']);
        }
        $allianceName = htmlspecialchars($this->ally['ally_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        if (($_GET['yes'] ?? '') == 1 && Request::isPost()) {
            $allyId = $this->ally['id'];
            Database::transaction(static function () use ($user, $allyId): void {
                Database::query("UPDATE {{table}} SET `ally_id` = 0, `ally_name` = '', `ally_rank_id` = 0 WHERE universe_id = {{universe}} AND `id` = ?", 'users', [$user['id']]);
                Database::query('UPDATE {{table}} SET `ally_members` = GREATEST(`ally_members` - 1, 0) WHERE universe_id = {{universe}} AND `id` = ?', 'alliance', [$allyId]);
            });
            $lang['Go_out_welldone'] = Language::format($lang['Go_out_welldone'], ['alliance' => $allianceName]);
            Page::display(MessageBox::form($lang['Go_out_welldone'], '', 'index.php?page=alliance', $lang['Ok'], true));
        }
        $lang['Want_go_out'] = Language::format($lang['Want_go_out'], ['alliance' => $allianceName]);
        Page::display(MessageBox::form($lang['Want_go_out'], '', 'index.php?page=alliance&mode=exit&yes=1', $lang['sys_yes'], true));
    }

    /** Members of the alliance, sorted by the sort1 column in the sort2 direction. */
    private function memberRows(): \PDOStatement
    {
        global $user;
        $sort1 = intval($_GET['sort1'] ?? 0);
        $sort2 = intval($_GET['sort2'] ?? 0);
        $order = $sort2 ? ' ORDER BY `' . match ($sort1) { 1, 2 => 'username', 4 => 'ally_register_time', 5 => 'onlinetime', default => 'id' } . '`' . ([1 => ' DESC;', 2 => ' ASC;'][$sort2] ?? '') : '';
        return Database::query(self::MEMBERS . $order, '', [$user['ally_id']]);
    }

    /** Stores the number of members counted, then the parameters of the sort link. */
    private function countedMembers(int $count): int
    {
        if ($count != $this->ally['ally_members']) {
            Database::query('UPDATE {{table}} SET `ally_members`=? WHERE universe_id = {{universe}} AND `id`=?', 'alliance', [$count, $this->ally['id']]);
        }
        return intval($_GET['sort2'] ?? 0) == 1 ? 2 : 1;
    }

    private function membersList(): never
    {
        global $lang;
        $this->denyUnless($this->can('member_list'), $lang['Members_list']);
        $showStatus = $this->can('online_status');
        $list = '';
        $i = 0;
        $rows = $this->memberRows();
        while ($u = $rows->fetch(PDO::FETCH_BOTH)) {
            $u['i'] = ++$i;
            if (!$showStatus) {
                [$u['online_color'], $u['online_text']] = ['orange', '-'];
            } elseif ($u['onlinetime'] + 60 * 10 >= time()) {
                [$u['online_color'], $u['online_text']] = ['lime', $lang['On']];
            } elseif ($u['onlinetime'] + 60 * 20 >= time()) {
                [$u['online_color'], $u['online_text']] = ['yellow', $lang['15_min']];
            } else {
                [$u['online_color'], $u['online_text']] = ['red', $lang['Off']];
            }
            if ($this->ally['ally_owner'] == $u['id']) {
                $u['ally_range'] = $this->ally['ally_owner_range'] == '' ? 'Leader' : $this->ally['ally_owner_range'];
            } else {
                // Rank ids start at 1 (0: no rank), the ranks list at 0.
                $u['ally_range'] = $this->ranks[(int) $u['ally_rank_id'] - 1]['name'] ?? $lang['Novate'];
            }
            $u['points'] = Format::number($u['total_points'] ?? 0);
            $u['ally_register_time'] = $u['ally_register_time'] > 0 ? date('Y-m-d H:i:s', $u['ally_register_time']) : '-';
            $list .= Template::render('alliance_memberslist_row', $u);
        }
        $s = $this->countedMembers($i);
        Page::display(Template::render('alliance_memberslist_table', ['i' => $i, 's' => $s, 'list' => $list] + $lang), $lang['Members_list']);
    }

    /** Message to every member or to the members of a rank. */
    private function circular(): never
    {
        global $user, $lang;
        $this->denyUnless($this->can('circular_mail'), $lang['Send_circular_mail']);
        if (intval($_GET['sendmail'] ?? 0) == 1) {
            $mutedUntil = \Xmke\Xnova\Admin\Sanctions::mutedUntil((int) $user['id']);
            if ($mutedUntil > 0) {
                Language::load('sanctions');
                Page::message(Language::format($lang['sanction_muted'], ['endDate' => date('d/m/Y H:i', $mutedUntil)]), $lang['Send_circular_mail']);
            }
            $_POST['r'] = intval($_POST['r']);
            $_POST['text'] = strip_tags($_POST['text']);
            $recipients = $_POST['r'] == 0
                ? Database::fetchAll('SELECT id,username FROM {{table}} WHERE universe_id = {{universe}} AND ally_id=?', 'users', [$user['ally_id']])
                : Database::fetchAll('SELECT id,username FROM {{table}} WHERE universe_id = {{universe}} AND ally_id=? AND ally_rank_id=?', 'users', [$user['ally_id'], $_POST['r']]);
            $names = [];
            foreach ($recipients as $u) {
                Database::query("INSERT INTO {{table}} SET universe_id = {{universe}}, `message_owner`=?, `message_sender`=?, `message_time`=?, `message_type`='2', `message_from`=?, `message_subject`=?, `message_text`=?", 'messages', [$u['id'], $user['id'], time(), $this->ally['ally_tag'], $user['username'], $_POST['text']]);
                $names[] = $u['username'];
            }
            // Unread counters of the same recipients: every member (rank 0) or those of the rank.
            Database::query(
                'UPDATE {{table}}users AS u JOIN {{table}}users_mnl AS um ON um.player_id = u.id
                 SET u.new_message = u.new_message + 1, um.mnl_alliance = um.mnl_alliance + 1
                 WHERE u.universe_id = {{universe}} AND u.ally_id = ?' . ($_POST['r'] == 0 ? '' : ' AND u.ally_rank_id = ?'),
                '', $_POST['r'] == 0 ? [$user['ally_id']] : [$user['ally_id'], $_POST['r']]
            );
            Page::display(MessageBox::form($lang['Circular_sended'], Template::render('alliance_circular_recipients', ['ally_circular_recipients' => $lang['ally_circular_recipients'], 'names' => $names]), 'index.php?page=alliance', $lang['Ok'], true), $lang['Send_circular_mail']);
        }
        $ranks = [];
        foreach ($this->ranks ?: [] as $id => $rank) {
            $ranks[] = ['value' => $id + 1, 'name' => $rank['name']];
        }
        Page::display(Template::render('alliance_circular', array_replace($lang, ['ranks' => $ranks])), $lang['Send_circular_mail']);
    }

    /** Ranks of the alliance and their rights: add, change, delete. */
    private function rights(): never
    {
        global $lang;
        $ranks = $this->ranks;
        $d = isset($_GET['d']) && is_numeric($_GET['d']) ? (int) $_GET['d'] : null;
        $this->denyUnless($this->can('edit_rights'), $lang['Members_list']);
        if (!empty($_POST['newrangname']) || (isset($_POST['id']) && is_array($_POST['id']))) {
            if (!empty($_POST['newrangname'])) {
                $ranks[] = ['name' => strip_tags($_POST['newrangname']), 'circular_mail' => 0, 'disband' => 0, 'kick' => 0, 'view_applications' => 0,
                    'administer' => 0, 'manage_applications' => 0, 'member_list' => 0, 'online_status' => 0, 'edit_rights' => 0];
            } else {
                $changed = [];
                foreach ($_POST['id'] as $id) {
                    if (!isset($ranks[$id]['name'])) {
                        continue; // unknown rank
                    }
                    $changed[$id]['name'] = $ranks[$id]['name'];
                    foreach (self::RIGHTS as $index => $right) {
                        // Only the founder gives the right to expel.
                        $changed[$id][$right] = isset($_POST['u' . $id . 'r' . $index]) && ($right !== 'kick' || $this->isOwner()) ? 1 : 0;
                    }
                }
                $ranks = $changed;
            }
            Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE universe_id = {{universe}} AND `id`=?', 'alliance', [serialize($ranks), $this->ally['id']]);
            header('Location: index.php?' . ($_SERVER['QUERY_STRING'] ?? 'page=alliance'));
            exit();
        }
        if (isset($d) && isset($ranks[$d])) {
            Csrf::requireToken();
            unset($ranks[$d]);
            $allyId = $this->ally['id'];
            Database::transaction(static function () use ($ranks, $d, $allyId): void {
                Database::query('UPDATE {{table}} SET `ally_ranks`=? WHERE universe_id = {{universe}} AND `id`=?', 'alliance', [serialize($ranks), $allyId]);
                // Its members lose the rank: a rank created later at the same place would give them its rights.
                Database::query('UPDATE {{table}} SET ally_rank_id = 0 WHERE universe_id = {{universe}} AND ally_id = ? AND ally_rank_id = ?', 'users', [$allyId, $d + 1]);
            });
        }
        $rows = [];
        foreach ($ranks as $a => $rank) {
            $rights = [];
            foreach (self::RIGHTS as $index => $right) {
                // Only the founder can give the right to disband.
                $rights[] = ['index' => $index, 'checked' => ($rank[$right] ?? 0) == 1, 'locked' => $index === 0 && !$this->isOwner()];
            }
            $rows[] = ['a' => $a, 'name' => $rank['name'], 'rights' => $rights];
        }
        Page::display(Template::render('alliance_admin_laws', array_replace($lang, [
            'has_ranks' => !empty($ranks), 'ranks' => $rows, 'csrf_query' => Csrf::query(), 'delete_alt' => strip_tags($lang['Delete_range']),
        ])), $lang['Law_settings']);
    }

    /** Options and texts of the alliance (t: 1 public text, 2 internal text, 3 application text). */
    private function settings(): never
    {
        global $lang;
        $this->denyUnless($this->can('administer'), $lang['Alliance_admin'], true);
        $ally = $this->ally;
        $t = $_GET['t'] ?? '';
        if ($t != 1 && $t != 2 && $t != 3) {
            $t = 1;
        }
        $textColumn = match ((int) $t) { 2 => 'ally_text', 3 => 'ally_request', default => 'ally_description' };
        if (!empty($_POST['options'])) {
            foreach (['ally_owner_range' => 'owner_range', 'ally_web' => 'web', 'ally_image' => 'image'] as $column => $field) {
                $ally[$column] = htmlspecialchars(strip_tags($_POST[$field]));
            }
            $ally['ally_request_notallow'] = intval($_POST['request_notallow']);
            if ($ally['ally_request_notallow'] != 0 && $ally['ally_request_notallow'] != 1) {
                Page::message($lang['ally_choose_application_option'], $lang['sys_error_title']);
            }
            Database::query('UPDATE {{table}} SET `ally_owner_range`=?, `ally_image`=?, `ally_web`=?, `ally_request_notallow`=? WHERE universe_id = {{universe}} AND `id`=?', 'alliance', [$ally['ally_owner_range'], $ally['ally_image'], $ally['ally_web'], $ally['ally_request_notallow'], $ally['id']]);
        } elseif (!empty($_POST['t'])) {
            $ally[$textColumn] = strip_tags($_POST['text']);
            Database::query("UPDATE {{table}} SET `{$textColumn}`=? WHERE universe_id = {{universe}} AND `id`=?", 'alliance', [$ally[$textColumn], $ally['id']]);
        }
        $lang['request_type'] = $lang[match ((int) $t) { 3 => 'Show_of_request_text', 2 => 'Internal_text_of_alliance', default => 'Public_text_of_alliance' }];
        $lang['text'] = htmlspecialchars($ally[$textColumn] ?? '');
        $lang['t'] = $t;
        $lang['ally_web'] = UserText::url($ally['ally_web'] ?? '');
        $lang['ally_image'] = UserText::url($ally['ally_image'] ?? '');
        $lang['ally_request_notallow_0'] = $ally['ally_request_notallow'] == 1 ? ' SELECTED' : '';
        $lang['ally_request_notallow_1'] = $ally['ally_request_notallow'] == 0 ? ' SELECTED' : '';
        $lang['csrf_token'] = Csrf::token();
        $lang['ally_owner_range'] = htmlspecialchars($ally['ally_owner_range'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        $lang['Transfer_alliance'] = MessageBox::form($lang['ally_transfer_title'], '', 'index.php?page=alliance&mode=admin&edit=give', $lang['Continue']);
        $lang['Disolve_alliance'] = MessageBox::form("Dissoudre L'alliance", '', 'index.php?page=alliance&mode=admin&edit=exit', $lang['Continue']);
        Page::display(Template::render('alliance_admin', $lang), $lang['Alliance_admin']);
    }

    /** Gives the leadership to another member. */
    private function give(): never
    {
        global $user, $lang;
        $this->denyUnless($this->isOwner(), $lang['Alliance_admin'], true);
        if (isset($_POST['id'])) {
            $successor = filter_var($_POST['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $transfer = Database::query(
                'UPDATE {{table}}alliance AS a JOIN {{table}}users AS u ON u.ally_id = a.id
                 SET a.ally_owner = u.id WHERE a.universe_id = {{universe}} AND u.universe_id = {{universe}} AND a.id = ? AND a.ally_owner = ? AND u.id = ? AND u.ally_request = 0',
                '', [$this->ally['id'], $user['id'], $successor ?: 0]
            );
            $this->denyUnless($transfer->rowCount() !== 0, $lang['Alliance_admin'], true);
            header('Location: index.php?page=alliance');
            exit;
        }
        $members = Database::fetchAll('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND ally_id = ? AND ally_request = 0 AND id <> ?', 'users', [$this->ally['id'], $user['id']]);
        Page::display(Template::render('alliance_give', ['members' => $members]), $lang['Alliance_admin']);
    }

    /** Members with their actions: expel, give a rank (the rank parameter opens the rank form of a member). */
    private function members(): never
    {
        global $lang;
        $ally = $this->ally;
        $this->denyUnless($this->can('kick'), $lang['Members_list']);
        $rank = intval($_GET['rank'] ?? 0);
        $kick = intval($_POST['kick'] ?? 0);
        if ($kick !== 0) {
            Database::query("UPDATE {{table}} SET ally_id = 0, ally_name = '', ally_rank_id = 0 WHERE universe_id = {{universe}} AND id = ? AND ally_id = ? AND id <> ?", 'users', [$kick, $ally['id'], $ally['ally_owner']]);
        } elseif (isset($_POST['newrang'])) {
            $rank = filter_var($_POST['newrang'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $this->denyUnless($this->isOwner() && $rank !== false && ($rank === 0 || isset($this->ranks[$rank - 1])), $lang['Members_list'], true);
            Database::query('UPDATE {{table}} SET ally_rank_id = ? WHERE universe_id = {{universe}} AND id = ? AND ally_id = ? AND id <> ?', 'users', [$rank, intval($_GET['id'] ?? 0), $ally['id'], $ally['ally_owner']]);
        }
        $rows = $this->memberRows();
        $lang['memberzahl'] = $rows->rowCount();
        $list = '';
        $i = 0;
        while ($u = $rows->fetch(PDO::FETCH_BOTH)) {
            $u['i'] = ++$i;
            $u['points'] = Format::number($u['total_points'] ?? 0);
            // Days since the last activity.
            $u['onlinetime'] = intdiv(max(0, time() - (int) $u['onlinetime']), 86400) . ' d';
            if ($ally['ally_owner'] == $u['id']) {
                $range = $ally['ally_owner_range'] == '' ? $lang['Founder'] : $ally['ally_owner_range'];
            } elseif ($u['ally_rank_id'] == 0 || !isset($this->ranks[$u['ally_rank_id'] - 1]['name'])) {
                $range = $lang['Novate'];
            } else {
                $range = $this->ranks[$u['ally_rank_id'] - 1]['name'];
            }
            $u['functions'] = $ally['ally_owner'] == $u['id'] || $rank == $u['id'] || !$this->can('kick') ? '' : Template::render('alliance_admin_members_function', [
                'Expel_user' => $lang['Expel_user'], 'Set_range' => $lang['Set_range'],
                'You_are_sure_want_kick_to' => Language::format($lang['You_are_sure_want_kick_to'], ['username' => (string) $u['username']]), 'id' => $u['id'],
                'csrf_token' => Csrf::token(),
            ]);
            $u['ally_range'] = $rank != $u['id'] ? $range : '';
            $u['ally_register_time'] = date('Y-m-d H:i:s', $u['ally_register_time']);
            $list .= Template::render('alliance_admin_members_row', $u);
            if ($rank == $u['id']) {
                $ranks = [];
                foreach ($this->ranks as $a => $b) {
                    $ranks[] = ['value' => $a + 1, 'name' => $b['name'], 'selected' => $u['ally_rank_id'] - 1 == $a];
                }
                $list .= Template::render('alliance_admin_members_row_edit', [
                    'Rank_for' => Language::format($lang['Rank_for'], ['username' => Html::escape($u['username'])]), 'ranks' => $ranks, 'id' => $u['id'],
                    'Save' => $lang['Save'], 'Novate' => $lang['Novate'], 'csrf_token' => Csrf::token(),
                ]);
            }
        }
        $lang['s'] = $this->countedMembers($i);
        $lang['memberslist'] = $list;
        Page::display(Template::render('alliance_admin_members_table', $lang), $lang['Members_administrate']);
    }

    /** Applications: read one (show parameter), accept or refuse it. */
    private function requests(): never
    {
        global $user, $lang;
        $ally = $this->ally;
        $show = intval($_GET['show'] ?? 0);
        $this->denyUnless($this->can('manage_applications'), $lang['Check_the_requests']);
        $action = $_POST['action'] ?? '';
        if ($action === 'Accepter' || $action === 'Refuser') {
            $accept = $action === 'Accepter';
            $application = Database::query(
                "UPDATE {{table}} SET ally_name = ?, ally_id = ?, ally_rank_id = 0, ally_request = 0, ally_request_text = ''
                 WHERE universe_id = {{universe}} AND id = ? AND ally_request = ? AND ally_id = 0",
                'users', [$accept ? $ally['ally_name'] : '', $accept ? $ally['id'] : 0, $show, $ally['id']]
            );
            $this->denyUnless($application->rowCount() === 1, $lang['Check_the_requests'], true);
            if ($accept) {
                Database::query('UPDATE {{table}} SET ally_members = ally_members + 1 WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$ally['id']]);
            }
            $subject = $accept ? 'vous a acceptee!' : 'vous a refuse!';
            $reason = is_string($_POST['text'] ?? null) ? strip_tags($_POST['text']) : '';
            Mailbox::send($show, $user['id'], time(), 2, $ally['ally_tag'], '[' . $ally['ally_name'] . '] ' . $subject,
                Template::render('alliance_application_mail', ['name' => $ally['ally_name'], 'subject' => $subject, 'reason' => $reason]));
            header('Location: index.php?page=alliance&mode=admin&edit=requests');
            exit;
        }
        $parse = $lang;
        $applications = Database::fetchAll('SELECT id,username,ally_request_text,ally_register_time FROM {{table}} WHERE universe_id = {{universe}} AND ally_request=?', 'users', [$ally['id']]);
        foreach ($applications as $r) {
            if ($show !== 0 && $r['id'] == $show) {
                $s = ['username' => Html::escape($r['username']), 'ally_request_text' => nl2br(htmlspecialchars($r['ally_request_text'])), 'id' => $r['id']];
            }
            $parse['list'] .= Template::render('alliance_admin_request_row', ['time' => date('Y-m-d H:i:s', $r['ally_register_time']), 'username' => Html::escape($r['username'])] + $r);
        }
        if ($show !== 0) {
            $s['Request_from'] = Language::format($lang['Request_from'], ['username' => $s['username']]);
            $parse['request'] = Template::render('alliance_admin_request_form', $s + ['csrf_token' => Csrf::token()] + $lang);
        } else {
            $parse['request'] = '';
        }
        $parse['ally_tag'] = htmlspecialchars($ally['ally_tag']);
        $parse['There_is_hanging_request'] = str_replace('%n', count($applications), $lang['There_is_hanging_request']);
        Page::display(Template::render('alliance_admin_request_table', $parse), $lang['Check_the_requests']);
    }

    /** New name (ally_name) or tag (ally_tag) of the alliance. */
    private function rename(string $field, string $column, int $maxLength): never
    {
        global $user, $lang;
        $this->denyUnless($this->can('administer'), $lang['Members_list']);
        $value = self::allianceText($_POST[$field] ?? null, $maxLength);
        if ($column === 'ally_tag' && $value !== '' && $value !== $this->ally['ally_tag'] && self::tagTaken($value, (int) $this->ally['id'])) {
            Page::message(Language::format($lang['always_exist'], ['alliance' => htmlspecialchars($value)]), $lang['Alliance_admin']);
        }
        if ($value !== '') {
            $this->ally[$column] = $value;
            Database::query("UPDATE {{table}} SET `{$column}` = ? WHERE universe_id = {{universe}} AND `id` = ?;", 'alliance', [$value, $user['ally_id']]);
            if ($column === 'ally_name') {
                Database::query('UPDATE {{table}} SET `ally_name` = ? WHERE universe_id = {{universe}} AND `ally_id` = ?;', 'users', [$value, $this->ally['id']]);
            }
        }
        Page::display(Template::render('alliance_admin_rename', [
            'question' => $lang['How_you_will_call_the_alliance_in_the_future'],
            'New_name' => $lang['New_name'], 'Change' => $lang['Change'], 'name' => $field, 'Return_to_overview' => $lang['Return_to_overview'],
        ]), $lang['Alliance_admin']);
    }

    /** Disbanding is confirmed by the POST form. */
    private function disband(): never
    {
        global $lang;
        $this->denyUnless($this->can('disband'), $lang['Members_list']);
        if (!Request::isPost()) {
            header('Location: index.php?page=alliance&mode=admin&edit=ally');
            exit;
        }
        $allyId = $this->ally['id'];
        Database::transaction(static function () use ($allyId): void {
            Database::query("UPDATE {{table}} SET `ally_id` = 0, `ally_name` = '', `ally_rank_id` = 0 WHERE universe_id = {{universe}} AND `ally_id` = ?", 'users', [$allyId]);
            Database::query("UPDATE {{table}} SET `ally_request` = 0, `ally_request_text` = '' WHERE universe_id = {{universe}} AND `ally_request` = ?", 'users', [$allyId]);
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `stat_type` = 2 AND `id_owner` = ?', 'statpoints', [$allyId]);
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'alliance', [$allyId]);
        });
        header('Location: index.php?page=alliance');
        exit;
    }

    /** Alliance name or tag typed by a player, or '' when missing, not text or too long. */
    private static function allianceText(mixed $value, int $maxLength): string
    {
        if (!is_string($value)) {
            return '';
        }
        $text = trim(strip_tags($value));
        return mb_strlen($text, 'UTF-8') <= $maxLength ? $text : '';
    }

    /** Whether another alliance of the universe uses this tag. */
    private static function tagTaken(string $tag, int $exceptAlliance = 0): bool
    {
        return Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND ally_tag = ? AND id <> ? LIMIT 1', 'alliance', [$tag, $exceptAlliance]) !== null;
    }
}
