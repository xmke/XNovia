<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Lobby;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Lobby administration: accounts, lobby bans (every universe) and lobby administrators.
 */
final class AccountsController implements \Xmke\Xnova\Http\Controller
{
    private const int PAGE_SIZE = 50;

    public function handle(): void
    {
        global $lang;

        Language::load('lobby');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $this->change();
        }

        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $pageNumber = max(1, (int) ($_GET['p'] ?? 1));
        $where = $search === '' ? '' : 'WHERE a.username LIKE ? OR a.email LIKE ?';
        $parameters = $search === '' ? [] : [Database::containsPattern($search), Database::containsPattern($search)];
        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}}accounts AS a {$where}", '', $parameters);
        $rows = [];
        $accounts = Database::fetchAll(
            "SELECT a.id, a.username, a.email, a.verified_email, a.register_time, a.last_login, a.last_ip,
                a.lobby_admin, a.banned, a.banned_until, a.ban_reason,
                (SELECT COUNT(*) FROM {{table}}users AS u WHERE u.account_id = a.id AND u.universe_id > 0) AS players
             FROM {{table}}accounts AS a {$where} ORDER BY a.id DESC LIMIT " . (($pageNumber - 1) * self::PAGE_SIZE) . ', ' . self::PAGE_SIZE,
            '', $parameters
        );
        foreach ($accounts as $row) {
            $rows[] = [
                'id' => $row['id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'verified' => $row['verified_email'] !== null,
                'register_time' => date('d/m/Y', (int) $row['register_time']),
                'last_login' => (int) $row['last_login'] > 0 ? date('d/m/Y H:i', (int) $row['last_login']) : '-',
                'last_ip' => $row['last_ip'],
                'players' => (int) $row['players'],
                'lobby_admin' => (int) $row['lobby_admin'] === 1,
                'banned' => (int) $row['banned'] === 1,
                'banned_until' => (int) $row['banned_until'] > 0 ? date('d/m/Y H:i', (int) $row['banned_until']) : $lang['lobby_ban_forever'],
                'ban_reason' => $row['ban_reason'],
                'self' => (int) $row['id'] === Account::id(),
            ];
        }
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = Template::render('lobby/accounts', $lang + [
            'accounts' => $rows,
            'search' => $search,
            'total' => $total,
            'page_number' => $pageNumber,
            'pages' => $pages,
            'previous' => $pageNumber > 1 ? $pageNumber - 1 : null,
            'next' => $pageNumber < $pages ? $pageNumber + 1 : null,
        ]);
        Page::display($page, $lang['lobby_accounts_title'], false);
    }

    /** Ban, lift a ban, or change the lobby administrator flag of one account (never one's own). */
    private function change(): never
    {
        $id = (int) ($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';
        if ($id > 0 && $id !== Account::id()) {
            if ($action === 'ban') {
                $days = max(0, min(3650, (int) ($_POST['days'] ?? 0)));
                $reason = mb_substr(is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '', 0, 255);
                Database::query(
                    'UPDATE {{table}} SET banned = 1, banned_until = ?, ban_reason = ? WHERE id = ?',
                    'accounts', [$days > 0 ? time() + $days * 86400 : 0, $reason, $id]
                );
                // The ban ends the sessions and remember-me cookies of the account.
                Database::query("DELETE FROM {{table}} WHERE account_id = ? AND purpose = 'remember'", 'auth_tokens', [$id]);
            } elseif ($action === 'unban') {
                Database::query("UPDATE {{table}} SET banned = 0, banned_until = 0, ban_reason = '' WHERE id = ?", 'accounts', [$id]);
            } elseif ($action === 'admin' || $action === 'unadmin') {
                Database::query('UPDATE {{table}} SET lobby_admin = ? WHERE id = ?', 'accounts', [(int) ($action === 'admin'), $id]);
            }
        }
        $query = array_filter(['search' => $_GET['search'] ?? null, 'p' => $_GET['p'] ?? null], 'is_string');
        header('Location: ' . Kernel::url('lobby/accounts', $query), true, 303);
        exit;
    }
}
