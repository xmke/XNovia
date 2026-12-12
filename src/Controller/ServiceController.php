<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Admin\Tickets;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Support tickets, live resources and CSP reports. */
final class ServiceController implements \Xmke\Xnova\Http\Controller
{
    private const MAX_BODY = 8192;
    private const MAX_PER_SESSION = 20;

    public function handle(): void
    {
        $this->support();
    }

    /**
     * Support of the players: send a ticket to the staff (bug, report of a player, question...),
     * follow the answers and reply.
     */
    public function support(): void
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
            $ticket = Database::fetch('SELECT category, subject, status
                 FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user_id = ?', 'tickets', [$id, $userId]);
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
                    'from_staff' => (int) $m['from_staff'] === 1, 'date' => date('d/m/Y H:i', (int) $m['created_at']),
                    'body' => nl2br(Html::escape((string) $m['body'])),
                ], Tickets::messages($id)),
            ];
        } else {
            $data += [
                'list' => array_map(static fn (array $t): array => [
                    'id' => (int) $t['id'], 'subject' => $t['subject'], 'category' => $lang['support_cat_' . $t['category']] ?? $t['category'],
                    'status' => $lang['support_status_' . $t['status']] ?? $t['status'], 'answered' => $t['status'] === 'answered',
                    'date' => date('d/m/Y H:i', (int) $t['updated_at']),
                ], Database::fetchAll('SELECT id, category, subject, status, updated_at
                     FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? ORDER BY updated_at DESC LIMIT 50', 'tickets', [$userId])),
                'categories' => array_map(static fn (string $c): array => ['code' => $c, 'label' => $lang['support_cat_' . $c]], Tickets::CATEGORIES),
            ];
        }
        Page::display(Template::render('support', $data), $lang['support_title']);
    }

    /**
     * Resources of the current planet as JSON, read every 30 seconds by scripts/resources.js
     * to refresh the resource bar (the script estimates the gains in between). Only reads the
     * values the background worker stored (Game\Planet\ResourceWorker): no computation here.
     * age: seconds since the worker counted them, for the estimate.
     */
    public function resourcesJson(): void
    {
        global $user;
        // Light route: only the columns of the current planet the bar shows, one primary key lookup.
        $planetrow = Database::fetch(
            'SELECT id, metal, crystal, deuterium, metal_max, crystal_max, deuterium_max, metal_rate, crystal_rate, deuterium_rate,
                produced_at, energy_used, energy_max
             FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0',
            'planets', [(int) ($user['current_planet'] ?? 0), (int) ($user['id'] ?? 0)]
        );
        if ($planetrow === null) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'planet' => (int) $planetrow['id'], 'resources' => ResourceUpdate::rates($planetrow), 'age' => round(ResourceUpdate::age($planetrow), 3),
            'energy' => ['available' => (float) $planetrow['energy_max'] + (float) $planetrow['energy_used'], 'max' => (float) $planetrow['energy_max']],
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * Receives the Content-Security-Policy violation reports of the browsers and writes them to the
     * PHP error log (one line each, at most 20 per session).
     */
    public function cspReport(): void
    {
        http_response_code(204);
        if (!Request::isPost()) {
            exit;
        }
        $count = (int) ($_SESSION['csp_reports'] ?? 0);
        if ($count >= self::MAX_PER_SESSION) {
            exit;
        }
        $_SESSION['csp_reports'] = $count + 1;

        $body = (string) file_get_contents('php://input', length: self::MAX_BODY);
        $report = json_decode($body, true, 4)['csp-report'] ?? null;
        if (!is_array($report)) {
            exit;
        }
        $field = static fn (string $name): string => substr(preg_replace('/[^\x20-\x7E]/', '?', (string) ($report[$name] ?? '')), 0, 200);
        xnovia_log(sprintf(
            'CSP violation: %s blocked %s on %s (%s:%s) sample "%s"',
            $field('effective-directive') ?: $field('violated-directive'),
            $field('blocked-uri'),
            preg_replace('/csrf_token=[^&]*/', 'csrf_token=...', $field('document-uri')),
            $field('source-file'),
            $field('line-number'),
            $field('script-sample')
        ));
        exit;
    }
}
