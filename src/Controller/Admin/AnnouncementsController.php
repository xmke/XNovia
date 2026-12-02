<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\Announcements;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * News banner of the game pages (write, schedule, delete) and scheduled maintenance (the game
 * closes to the players between two dates, announced in the banner beforehand).
 */
final class AnnouncementsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $game_config;

        if ((int) $user['authlevel'] < LEVEL_OPERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');
        Language::load('announcements');
        $isAdmin = (int) $user['authlevel'] >= LEVEL_ADMIN;
        $now = time();

        if (Request::isPost()) {
            Csrf::requirePost();
            $this->post($isAdmin, $lang);
        }

        $edit = isset($_GET['edit']) ? Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'news', [(int) $_GET['edit']]) : null;
        $news = array_map(static function (array $row) use ($now, $lang): array {
            $state = $row['ends_at'] <= $now ? 'over' : ($row['starts_at'] > $now ? 'planned' : 'running');
            return [
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'body' => mb_strimwidth((string) $row['body'], 0, 140, '…'),
                'level' => $lang['gm_news_level_' . $row['level']] ?? $row['level'],
                'starts' => GmView::date((int) $row['starts_at']),
                'ends' => GmView::date((int) $row['ends_at']),
                'state' => $lang['gm_news_state_' . $state],
                'state_class' => ['running' => 'adm-yes', 'planned' => 'adm-gold', 'over' => 'adm-no'][$state],
                'author' => $row['created_by'],
            ];
        }, Database::fetchAll('SELECT * FROM {{table}} WHERE universe_id = {{universe}} ORDER BY ends_at <= ' . $now . ', starts_at DESC LIMIT 50', 'news'));

        $start = (int) ($game_config['maintenance_start'] ?? 0);
        $end = (int) ($game_config['maintenance_end'] ?? 0);
        $form = $edit ?? ['id' => 0, 'title' => '', 'body' => '', 'level' => 'info', 'starts_at' => $now, 'ends_at' => $now + 7 * 86400];
        Page::display(Template::render('admin/announcements', [
            'csrf_token' => Csrf::token(),
            'news' => $news,
            'form_id' => (int) $form['id'],
            'form_title' => $form['title'],
            'form_body' => $form['body'],
            'form_starts' => date('Y-m-d\TH:i', (int) $form['starts_at']),
            'form_ends' => date('Y-m-d\TH:i', (int) $form['ends_at']),
            'levels' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang['gm_news_level_' . $code], 'selected' => $code === $form['level']], Announcements::LEVELS),
            'preview' => Announcements::banner($game_config, $now),
            'is_admin' => $isAdmin,
            'maintenance_start' => $start > 0 ? date('Y-m-d\TH:i', $start) : '',
            'maintenance_end' => $end > 0 ? date('Y-m-d\TH:i', $end) : '',
            'maintenance_reason' => (string) ($game_config['maintenance_reason'] ?? ''),
            'maintenance_running' => Announcements::maintenanceRunning($game_config, $now),
            'maintenance_planned' => $start > $now,
            'maintenance_label' => $start > 0 ? GmView::date($start) . ($end > 0 ? ' → ' . GmView::date($end) : '') : '',
        ] + $lang), $lang['adm_announcements'], false, true);
    }

    private function post(bool $isAdmin, array $lang): never
    {
        global $user;

        if (isset($_POST['delete'])) {
            $row = Database::fetch('SELECT title FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'news', [(int) $_POST['delete']]);
            if ($row !== null) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'news', [(int) $_POST['delete']]);
                StaffLog::record('news_delete', StaffLog::TARGET_UNIVERSE, 0, '', (string) $row['title']);
            }
        } elseif (isset($_POST['save_news'])) {
            $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 120);
            $body = mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 2000);
            $level = in_array($_POST['level'] ?? '', Announcements::LEVELS, true) ? (string) $_POST['level'] : 'info';
            $starts = self::time($_POST['starts_at'] ?? '') ?: time();
            $ends = self::time($_POST['ends_at'] ?? '');
            if (($title === '' && $body === '') || $ends <= $starts) {
                Page::adminMessage($lang['gm_news_invalid'], $lang['adm_announcements']);
            }
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                Database::query('UPDATE {{table}} SET title = ?, body = ?, level = ?, starts_at = ?, ends_at = ? WHERE universe_id = {{universe}} AND id = ?', 'news', [$title, $body, $level, $starts, $ends, $id]);
            } else {
                Database::query('INSERT INTO {{table}} (universe_id, title, body, level, starts_at, ends_at, created_by, created_at) VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?)',
                    'news', [$title, $body, $level, $starts, $ends, (string) $user['username'], time()]);
            }
            StaffLog::record($id > 0 ? 'news_edit' : 'news_add', StaffLog::TARGET_UNIVERSE, 0, '', $title . ' (' . date('d/m/Y H:i', $starts) . ' → ' . date('d/m/Y H:i', $ends) . ')');
        } elseif ($isAdmin && isset($_POST['save_maintenance'])) {
            $start = self::time($_POST['maintenance_start'] ?? '');
            $end = self::time($_POST['maintenance_end'] ?? '');
            if ($start === 0 || ($end !== 0 && $end <= $start)) {
                Page::adminMessage($lang['gm_maint_invalid'], $lang['adm_announcements']);
            }
            Config::set('maintenance_start', $start);
            Config::set('maintenance_end', $end);
            Config::set('maintenance_reason', mb_substr(trim((string) ($_POST['maintenance_reason'] ?? '')), 0, 500));
            Config::forgetCache();
            StaffLog::record('maintenance', StaffLog::TARGET_UNIVERSE, 0, '', date('d/m/Y H:i', $start) . ($end > 0 ? ' → ' . date('d/m/Y H:i', $end) : ''));
        } elseif ($isAdmin && isset($_POST['cancel_maintenance'])) {
            Config::set('maintenance_start', 0);
            Config::set('maintenance_end', 0);
            Config::forgetCache();
            StaffLog::record('maintenance_cancel', StaffLog::TARGET_UNIVERSE);
        }
        header('Location: index.php?page=admin/announcements', true, 303);
        exit;
    }

    /** Unix time of a datetime-local field (0 when empty or invalid). */
    private static function time(mixed $value): int
    {
        $time = is_string($value) && $value !== '' ? strtotime($value) : false;
        return $time === false ? 0 : $time;
    }
}
