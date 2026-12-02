<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Admin\Tickets;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Support of the players: send a ticket to the staff (bug, report of a player, question...),
 * follow the answers and reply.
 */
final class SupportController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        Language::load('support');
        $userId = (int) $user['id'];
        $id = (int) ($_GET['id'] ?? 0);

        if (Request::isPost()) {
            if (!RateLimit::hit(['ticket:' . $userId => 10], 3600)) {
                RateLimit::refuse(3600);
            }
            $body = mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 5000);
            if ($body === '') {
                Page::message($lang['support_empty'], $lang['support_title']);
            }
            if ($id > 0) {
                $ticket = Database::fetch('SELECT id, status FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ?', 'tickets', [$id, $userId]);
                if ($ticket === null) {
                    http_response_code(404);
                    Page::message($lang['support_unknown'], $lang['support_title']);
                }
                Tickets::reply($id, $user, false, $body);
            } else {
                $category = in_array($_POST['category'] ?? '', Tickets::CATEGORIES, true) ? (string) $_POST['category'] : 'other';
                $subject = mb_substr(trim((string) ($_POST['subject'] ?? '')), 0, 120);
                $reported = 0;
                $reportedName = trim((string) ($_POST['reported'] ?? ''));
                if ($reportedName !== '') {
                    $reported = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [$reportedName]);
                }
                $id = Tickets::open($user, $category, $subject !== '' ? $subject : ($lang['support_cat_' . $category] ?? $category), $body, $reported);
            }
            header('Location: index.php?page=support&id=' . $id, true, 303);
            exit;
        }

        $data = $lang;
        if ($id > 0) {
            $ticket = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ?', 'tickets', [$id, $userId]);
            if ($ticket === null) {
                http_response_code(404);
                Page::message($lang['support_unknown'], $lang['support_title']);
            }
            $data += [
                'ticket' => true,
                'id' => $id,
                'subject' => $ticket['subject'],
                'category' => $lang['support_cat_' . $ticket['category']] ?? $ticket['category'],
                'status' => $lang['support_status_' . $ticket['status']] ?? $ticket['status'],
                'closed' => $ticket['status'] === 'closed',
                'messages' => array_map(static fn (array $m): array => [
                    'author' => (int) $m['from_staff'] === 1 ? $lang['support_staff'] : $m['author_name'],
                    'from_staff' => (int) $m['from_staff'] === 1,
                    'date' => date('d/m/Y H:i', (int) $m['created_at']),
                    'body' => nl2br(Html::escape((string) $m['body'])),
                ], Tickets::messages($id)),
            ];
        } else {
            $data += [
                'list' => array_map(static fn (array $t): array => [
                    'id' => (int) $t['id'],
                    'subject' => $t['subject'],
                    'category' => $lang['support_cat_' . $t['category']] ?? $t['category'],
                    'status' => $lang['support_status_' . $t['status']] ?? $t['status'],
                    'answered' => $t['status'] === 'answered',
                    'date' => date('d/m/Y H:i', (int) $t['updated_at']),
                ], Database::fetchAll('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? ORDER BY updated_at DESC LIMIT 50', 'tickets', [$userId])),
                'categories' => array_map(static fn (string $c): array => ['code' => $c, 'label' => $lang['support_cat_' . $c]], Tickets::CATEGORIES),
            ];
        }
        Page::display(Template::render('support', $data), $lang['support_title']);
    }
}
