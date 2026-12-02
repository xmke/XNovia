<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GameEvents;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Sales;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Calendar of the events: production, fleet speed or construction speed bonuses between two
 * dates, shown on four weeks together with the running sales.
 */
final class EventsController implements \Xmke\Xnova\Http\Controller
{
    private const WEEKS = 5;

    public function handle(): void
    {
        global $user, $lang, $game_config;

        if ((int) $user['authlevel'] < LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');
        Language::load('announcements');

        if (Request::isPost()) {
            Csrf::requirePost();
            $this->post($lang);
        }

        $now = time();
        $edit = isset($_GET['edit']) ? Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'game_events', [(int) $_GET['edit']]) : null;
        $events = Database::fetchAll('SELECT * FROM {{table}} WHERE universe_id = {{universe}} ORDER BY ends_at <= ' . $now . ', starts_at LIMIT 100', 'game_events');

        // Calendar: weeks from the Monday of this week, with the events and the sales of each day.
        $monday = strtotime('monday this week', $now);
        $salesEnd = Sales::anyActive($now) ? Sales::endsAt() : 0;
        $weeks = [];
        for ($w = 0; $w < self::WEEKS; $w++) {
            $days = [];
            for ($d = 0; $d < 7; $d++) {
                $dayStart = strtotime('+' . ($w * 7 + $d) . ' days', $monday);
                $dayEnd = strtotime('+1 day', $dayStart);
                $items = [];
                foreach ($events as $event) {
                    if ((int) $event['starts_at'] < $dayEnd && (int) $event['ends_at'] > $dayStart) {
                        $items[] = ['label' => self::label($event, $lang), 'class' => 'is-' . $event['type']];
                    }
                }
                if ($salesEnd > $dayStart && $now < $dayEnd) {
                    $items[] = ['label' => $lang['adm_sales'], 'class' => 'is-sales'];
                }
                $days[] = ['day' => date('d/m', $dayStart), 'today' => $now >= $dayStart && $now < $dayEnd, 'past' => $dayEnd <= $now, 'items' => $items];
            }
            $weeks[] = ['days' => $days];
        }

        $form = $edit ?? ['id' => 0, 'type' => 'production', 'factor' => '2.00', 'title' => '', 'starts_at' => $now, 'ends_at' => $now + 86400];
        Page::display(Template::render('admin/events', [
            'csrf_token' => Csrf::token(),
            'weekdays' => array_map(static fn (int $d): array => ['name' => $lang['gm_event_day_' . $d]], range(1, 7)),
            'weeks' => $weeks,
            'events' => array_map(static function (array $event) use ($now, $lang): array {
                $state = $event['ends_at'] <= $now ? 'over' : ($event['starts_at'] > $now ? 'planned' : 'running');
                return [
                    'id' => (int) $event['id'],
                    'label' => self::label($event, $lang),
                    'title' => $event['title'],
                    'starts' => GmView::date((int) $event['starts_at']),
                    'ends' => GmView::date((int) $event['ends_at']),
                    'state' => $lang['gm_news_state_' . $state],
                    'state_class' => ['running' => 'adm-yes', 'planned' => 'adm-gold', 'over' => 'adm-no'][$state],
                    'author' => $event['created_by'],
                ];
            }, $events),
            'sales_running' => $salesEnd > 0,
            'sales_until' => GmView::date($salesEnd),
            'form_id' => (int) $form['id'],
            'form_title' => $form['title'],
            'form_factor' => rtrim(rtrim((string) $form['factor'], '0'), '.'),
            'form_starts' => date('Y-m-d\TH:i', (int) $form['starts_at']),
            'form_ends' => date('Y-m-d\TH:i', (int) $form['ends_at']),
            'types' => array_map(static fn (string $type): array => [
                'code' => $type,
                'label' => $lang['gm_event_type_' . $type],
                'current' => $game_config[GameEvents::SETTINGS[$type]] ?? '',
                'selected' => $type === $form['type'],
            ], array_keys(GameEvents::SETTINGS)),
            'min' => GameEvents::MIN_FACTOR,
            'max' => GameEvents::MAX_FACTOR,
        ] + $lang), $lang['adm_events'], false, true);
    }

    /** "Production ×2" */
    private static function label(array $event, array $lang): string
    {
        return ($lang['gm_event_type_' . $event['type']] ?? $event['type']) . ' ×' . rtrim(rtrim(number_format((float) $event['factor'], 2, ',', ''), '0'), ',');
    }

    private function post(array $lang): never
    {
        global $user;

        if (isset($_POST['delete'])) {
            $event = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'game_events', [(int) $_POST['delete']]);
            if ($event !== null) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'game_events', [(int) $event['id']]);
                StaffLog::record('event_delete', StaffLog::TARGET_UNIVERSE, 0, '', self::label($event, $lang));
            }
        } else {
            $type = array_key_exists($_POST['type'] ?? '', GameEvents::SETTINGS) ? (string) $_POST['type'] : '';
            $starts = strtotime((string) ($_POST['starts_at'] ?? '')) ?: 0;
            $ends = strtotime((string) ($_POST['ends_at'] ?? '')) ?: 0;
            if ($type === '' || $starts === 0 || $ends <= $starts) {
                Page::adminMessage($lang['gm_event_invalid'], $lang['adm_events']);
            }
            $event = [
                'type' => $type,
                'factor' => GameEvents::clampFactor($_POST['factor'] ?? 1),
                'title' => mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 120),
            ];
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                Database::query('UPDATE {{table}} SET type = ?, factor = ?, title = ?, starts_at = ?, ends_at = ? WHERE universe_id = {{universe}} AND id = ?',
                    'game_events', [$event['type'], $event['factor'], $event['title'], $starts, $ends, $id]);
            } else {
                Database::query('INSERT INTO {{table}} (universe_id, type, factor, title, starts_at, ends_at, created_by, created_at) VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?)',
                    'game_events', [$event['type'], $event['factor'], $event['title'], $starts, $ends, (string) $user['username'], time()]);
            }
            StaffLog::record($id > 0 ? 'event_edit' : 'event_add', StaffLog::TARGET_UNIVERSE, 0, '', self::label($event, $lang) . ' (' . date('d/m/Y H:i', $starts) . ' → ' . date('d/m/Y H:i', $ends) . ')');
        }
        header('Location: index.php?page=admin/events', true, 303);
        exit;
    }
}
