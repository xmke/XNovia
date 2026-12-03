<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Admin\Tickets;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Tickets and reports sent by the players: list by state and category, answer (the player is
 * told by message), close or open again.
 */
final class TicketsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_MODERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');
        Language::load('support');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->ticket($id);
        }

        $status = in_array($_GET['status'] ?? 'open', array_merge(Tickets::STATUSES, ['all']), true) ? (string) ($_GET['status'] ?? 'open') : 'open';
        $category = in_array($_GET['category'] ?? '', Tickets::CATEGORIES, true) ? (string) $_GET['category'] : '';
        $where = 't.universe_id = {{universe}}';
        $params = [];
        if ($status !== 'all') {
            $where .= ' AND t.status = ?';
            $params[] = $status;
        }
        if ($category !== '') {
            $where .= ' AND t.category = ?';
            $params[] = $category;
        }
        $list = new AdminList('admin/tickets', ['updated_at' => ['t.updated_at', 't.id'], 'created_at' => ['t.created_at', 't.id']], 'updated_at', $status === 'open' ? 'asc' : 'desc',
            array_filter(['status' => $status, 'category' => $category]));
        $from = "FROM {{table}}tickets AS t LEFT JOIN {{table}}users AS u ON u.id = t.user_id AND u.universe_id = t.universe_id
                 LEFT JOIN {{table}}users AS r ON r.id = t.reported_user_id AND r.universe_id = t.universe_id WHERE {$where}";
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) {$from}", '', $params));
        $tickets = array_map(static fn (array $t): array => [
            'id' => (int) $t['id'],
            'subject' => $t['subject'],
            'player' => GmView::playerLink((int) $t['user_id'], (string) ($t['username'] ?? '')),
            'reported' => (int) $t['reported_user_id'] > 0 ? GmView::playerLink((int) $t['reported_user_id'], (string) ($t['reported_name'] ?? '')) : '',
            'category' => $lang['support_cat_' . $t['category']] ?? $t['category'],
            'status' => $lang['support_status_' . $t['status']] ?? $t['status'],
            'status_class' => ['open' => 'adm-bad', 'answered' => 'adm-gold', 'closed' => 'adm-no'][$t['status']] ?? '',
            'created' => GmView::date((int) $t['created_at']),
            'updated' => GmView::date((int) $t['updated_at']),
        ], Database::fetchAll("SELECT t.*, u.username, r.username AS reported_name {$from}" . $list->orderBy() . $list->limit(), '', $params));

        Page::display(Template::render('admin/tickets', $list->view() + [
            'tickets' => $tickets,
            'statuses' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang['support_status_' . $code] ?? $lang['gm_ticket_all'], 'selected' => $code === $status], array_merge(Tickets::STATUSES, ['all'])),
            'categories' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang['support_cat_' . $code], 'selected' => $code === $category], Tickets::CATEGORIES),
            'open_count' => Tickets::openCount(),
        ] + $lang), $lang['adm_tickets'], false, true);
    }

    private function ticket(int $id): never
    {
        global $user, $lang;

        $ticket = Database::fetch(
            'SELECT t.*, u.username, r.username AS reported_name FROM {{table}}tickets AS t
             LEFT JOIN {{table}}users AS u ON u.id = t.user_id AND u.universe_id = t.universe_id
             LEFT JOIN {{table}}users AS r ON r.id = t.reported_user_id AND r.universe_id = t.universe_id
             WHERE t.universe_id = {{universe}} AND t.id = ?', '', [$id]
        );
        if ($ticket === null) {
            Page::adminMessage($lang['support_unknown'], $lang['adm_tickets']);
        }
        if (Request::isPost()) {
            Csrf::requirePost();
            $body = mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 5000);
            if ($body !== '') {
                Tickets::reply($id, $user, true, $body);
                StaffLog::record('ticket_reply', StaffLog::TARGET_PLAYER, (int) $ticket['user_id'], (string) ($ticket['username'] ?? ''), '#' . $id . ' ' . $ticket['subject']);
            }
            if (isset($_POST['close'])) {
                Tickets::setStatus($id, 'closed');
                StaffLog::record('ticket_close', StaffLog::TARGET_PLAYER, (int) $ticket['user_id'], (string) ($ticket['username'] ?? ''), '#' . $id . ' ' . $ticket['subject']);
            } elseif (isset($_POST['reopen'])) {
                Tickets::setStatus($id, 'open');
            }
            header('Location: index.php?page=admin/tickets&id=' . $id, true, 303);
            exit;
        }
        Page::display(Template::render('admin/ticket', [
            'csrf_token' => Csrf::token(),
            'id' => $id,
            'subject' => $ticket['subject'],
            'player' => GmView::playerLink((int) $ticket['user_id'], (string) ($ticket['username'] ?? '')),
            'reported' => (int) $ticket['reported_user_id'] > 0 ? GmView::playerLink((int) $ticket['reported_user_id'], (string) ($ticket['reported_name'] ?? '')) : '',
            'category' => $lang['support_cat_' . $ticket['category']] ?? $ticket['category'],
            'status' => $lang['support_status_' . $ticket['status']] ?? $ticket['status'],
            'closed' => $ticket['status'] === 'closed',
            'created' => GmView::date((int) $ticket['created_at']),
            'messages' => array_map(static fn (array $m): array => [
                'author' => (int) $m['from_staff'] === 1 ? Html::escape((string) $m['author_name']) : GmView::playerLink((int) $m['author_id'], (string) $m['author_name']),
                'from_staff' => (int) $m['from_staff'] === 1,
                'date' => GmView::date((int) $m['created_at']),
                'body' => nl2br(Html::escape((string) $m['body'])),
            ], Tickets::messages($id)),
        ] + $lang), $lang['adm_tickets'] . ' #' . $id, false, true);
    }
}
