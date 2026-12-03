<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\Sanctions;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Sanctions: give a warning, mute the messaging or ban a player with a preset reason,
 * lift a running sanction, and the history of every sanction of the universe.
 */
final class SanctionsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_MODERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('sanctions');
        Language::load('leftmenu');

        if (Request::isPost()) {
            Csrf::requirePost();
            $this->post($user, $lang);
        }

        $type = in_array($_GET['type'] ?? '', Sanctions::TYPES, true) ? (string) $_GET['type'] : '';
        $activeOnly = ($_GET['active'] ?? '') === '1';
        $where = 's.universe_id = {{universe}}';
        $params = [];
        if ($type !== '') {
            $where .= ' AND s.type = ?';
            $params[] = $type;
        }
        if ($activeOnly) {
            $where .= ' AND s.lifted_at = 0 AND s.expires_at > ?';
            $params[] = time();
        }
        $list = new AdminList('admin/sanctions', ['created_at' => ['s.created_at', 's.id'], 'expires_at' => ['s.expires_at', 's.id'], 'player' => ['u.username', 's.id']],
            'created_at', 'desc', array_filter(['type' => $type, 'active' => $activeOnly ? '1' : '']));
        $from = "FROM {{table}}sanctions AS s LEFT JOIN {{table}}users AS u ON u.id = s.user_id AND u.universe_id = s.universe_id WHERE {$where}";
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) {$from}", '', $params));
        $rows = '';
        foreach (Database::fetchAll("SELECT s.*, u.username {$from}" . $list->orderBy() . $list->limit(), '', $params) as $row) {
            $rows .= self::row($row, (string) ($row['username'] ?? ''), true);
        }

        Page::display(Template::render('admin/sanctions', $list->view() + [
            'sanction_form' => self::form((string) ($_GET['player'] ?? ''), 0),
            'rows' => $rows,
            'types' => array_map(static fn (string $code): array => ['code' => $code, 'label' => Sanctions::typeLabel($code), 'selected' => $code === $type], Sanctions::TYPES),
            'active_only' => $activeOnly,
        ] + $lang), $lang['adm_sanctions'], false, true);
    }

    /** Form of a new sanction ($return: player sheet to come back to). */
    public static function form(string $player, int $return): string
    {
        global $lang;

        Language::load('admin/gm');
        Language::load('sanctions');
        return Template::render('admin/sanction_form', [
            'csrf_token' => Csrf::token(),
            'player' => $player,
            'return' => $return,
            'types' => array_map(static fn (string $code): array => ['code' => $code, 'label' => Sanctions::typeLabel($code)], Sanctions::TYPES),
            'reasons' => array_map(static fn (string $code): array => ['code' => $code, 'label' => Sanctions::label($code)], Sanctions::REASONS),
        ] + $lang);
    }

    /** HTML row of a sanction (lift button while it runs). */
    public static function row(array $row, string $playerName, bool $withPlayer): string
    {
        global $lang;

        $now = time();
        $running = (int) $row['lifted_at'] === 0 && (int) $row['expires_at'] > $now;
        $state = (int) $row['lifted_at'] > 0
            ? '<span class="adm-no">' . Html::escape($lang['gm_sanction_lifted'] . ' (' . $row['lifted_by'] . ')') . '</span>'
            : ($running ? '<span class="adm-bad">' . Html::escape($lang['gm_sanction_running']) . '</span>' : '<span class="adm-no">' . Html::escape($lang['gm_sanction_over']) . '</span>');
        $lift = $running
            ? '<form method="post" action="index.php?page=admin/sanctions"><input type="hidden" name="csrf_token" value="' . Csrf::token() . '"><input type="hidden" name="return" value="' . (int) $row['user_id'] . '">'
                . '<button type="submit" name="lift" value="' . (int) $row['id'] . '">' . Html::escape($lang['gm_sanction_lift']) . '</button></form>'
            : '';
        return '<tr><td class="adm-nowrap">' . GmView::date((int) $row['created_at']) . '</td>'
            . ($withPlayer ? '<td class="adm-left">' . GmView::playerLink((int) $row['user_id'], $playerName) . '</td>' : '')
            . '<td class="adm-gold">' . Html::escape(Sanctions::typeLabel((string) $row['type'])) . '</td>'
            . '<td class="adm-left">' . Html::escape(Sanctions::label((string) $row['reason_code'])) . ((string) $row['reason'] !== '' ? '<br><span class="adm-muted">' . Html::escape((string) $row['reason']) . '</span>' : '') . '</td>'
            . '<td class="adm-nowrap">' . ((int) $row['expires_at'] > 0 ? GmView::date((int) $row['expires_at']) : '-') . '</td>'
            . '<td>' . Html::escape((string) $row['staff_name']) . '</td>'
            . '<td>' . $state . '</td><td>' . $lift . '</td></tr>';
    }

    private function post(array $user, array $lang): never
    {
        $return = (int) ($_POST['return'] ?? 0);
        $back = $return > 0 ? 'index.php?page=admin/player&id=' . $return : 'index.php?page=admin/sanctions';

        if (isset($_POST['lift_all'])) {
            $target = Database::fetch('SELECT authlevel FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$return]);
            if ($target === null || (int) $target['authlevel'] >= (int) $user['authlevel']) {
                Page::adminMessage($lang['sys_noalloaw'], $lang['adm_sanctions']);
            }
            Sanctions::liftAll($user, $return, (string) $_POST['lift_all']);
            header('Location: ' . $back, true, 303);
            exit;
        }
        if (isset($_POST['lift'])) {
            Sanctions::lift($user, (int) $_POST['lift']);
            header('Location: ' . $back, true, 303);
            exit;
        }

        $name = trim((string) ($_POST['player'] ?? ''));
        $player = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND (username = ? OR id = ?)', 'users', [$name, ctype_digit($name) ? (int) $name : 0]);
        if ($player === null) {
            Page::adminMessage($lang['gm_player_unknown'], $lang['adm_sanctions']);
        }
        if ((int) $player['authlevel'] >= (int) $user['authlevel']) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['adm_sanctions']);
        }
        $type = (string) ($_POST['type'] ?? '');
        if (!in_array($type, Sanctions::TYPES, true)) {
            http_response_code(400);
            exit;
        }
        $seconds = max(0, (int) ($_POST['days'] ?? 0)) * 86400 + max(0, (int) ($_POST['hours'] ?? 0)) * 3600;
        if ($type !== Sanctions::WARNING && $seconds === 0) {
            Page::adminMessage($lang['gm_sanction_need_duration'], $lang['adm_sanctions']);
        }
        Sanctions::apply($user, $player, $type, (string) ($_POST['reason_code'] ?? ''), (string) ($_POST['reason'] ?? ''), $seconds);
        header('Location: ' . ($return > 0 ? $back : 'index.php?page=admin/sanctions&player=' . rawurlencode((string) $player['username'])), true, 303);
        exit;
    }
}
