<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use PDOException;
use RuntimeException;
use Xmke\Xnova\Admin\Announcements;
use Xmke\Xnova\Admin\GameEvents;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\DatabaseException;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Sales;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Install\Migrator;
use Xmke\Xnova\Lobby\UniverseSettings;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Version;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Life of the universe: news and maintenance, events, game features, sales and database migrations. */
final class UniverseController implements \Xmke\Xnova\Http\Controller
{
    private const string DATE_FORMAT = 'Y-m-d\TH:i';
    private const WEEKS = 5;

    public function handle(): void
    {
        $this->announcements();
    }

    /**
     * News banner of the game pages (write, schedule, delete) and scheduled maintenance (the game
     * closes to the players between two dates, announced in the banner beforehand).
     */
    public function announcements(): void
    {
        global $user, $lang, $game_config;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu', 'announcements');
        $isAdmin = (int) $user['authlevel'] >= LEVEL_ADMIN;
        $now = time();

        if (Request::isPost()) {
            Csrf::requirePost();
            $this->postNews($isAdmin, $lang);
        }

        $edit = isset($_GET['edit']) ? Database::fetch('SELECT id, title, body, level, starts_at, ends_at
             FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'news', [(int) $_GET['edit']]) : null;
        $news = array_map(static function (array $row) use ($now, $lang): array {
            $state = $row['ends_at'] <= $now ? 'over' : ($row['starts_at'] > $now ? 'planned' : 'running');
            return [
                'id' => (int) $row['id'], 'title' => $row['title'], 'body' => mb_strimwidth((string) $row['body'], 0, 140, '…'),
                'level' => $lang['gm_news_level_' . $row['level']] ?? $row['level'], 'starts' => GmView::date((int) $row['starts_at']),
                'ends' => GmView::date((int) $row['ends_at']), 'state' => $lang['gm_news_state_' . $state],
                'state_class' => ['running' => 'adm-yes', 'planned' => 'adm-gold', 'over' => 'adm-no'][$state], 'author' => $row['created_by'],
            ];
        }, Database::fetchAll('SELECT id, title, body, level, starts_at, ends_at, created_by
             FROM {{table}} WHERE universe_id = {{universe}} ORDER BY ends_at <= ' . $now . ', starts_at DESC LIMIT 50', 'news'));

        $start = (int) ($game_config['maintenance_start'] ?? 0);
        $end = (int) ($game_config['maintenance_end'] ?? 0);
        $form = $edit ?? ['id' => 0, 'title' => '', 'body' => '', 'level' => 'info', 'starts_at' => $now, 'ends_at' => $now + 7 * 86400];
        Page::display(Template::render('admin/announcements', [
            'csrf_token' => Csrf::token(), 'news' => $news, 'form_id' => (int) $form['id'], 'form_title' => $form['title'],
            'form_body' => $form['body'], 'form_starts' => date('Y-m-d\TH:i', (int) $form['starts_at']),
            'form_ends' => date('Y-m-d\TH:i', (int) $form['ends_at']),
            'levels' => array_map(static fn (string $code): array => ['code' => $code, 'label' => $lang['gm_news_level_' . $code], 'selected' => $code === $form['level']], Announcements::LEVELS),
            'preview' => Announcements::banner($game_config, $now), 'is_admin' => $isAdmin,
            'maintenance_start' => $start > 0 ? date('Y-m-d\TH:i', $start) : '', 'maintenance_end' => $end > 0 ? date('Y-m-d\TH:i', $end) : '',
            'maintenance_reason' => (string) ($game_config['maintenance_reason'] ?? ''),
            'maintenance_running' => Announcements::maintenanceRunning($game_config, $now), 'maintenance_planned' => $start > $now,
            'maintenance_label' => $start > 0 ? GmView::date($start) . ($end > 0 ? ' → ' . GmView::date($end) : '') : '',
        ] + $lang), $lang['adm_announcements'], false, true);
    }

    private function postNews(bool $isAdmin, array $lang): never
    {
        global $user;
        if (isset($_POST['delete'])) {
            $row = Database::fetch('SELECT title FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'news', [(int) $_POST['delete']]);
            if ($row !== null) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'news', [(int) $_POST['delete']]);
            \Xmke\Xnova\Core\Config::forgetCache(); // the pages read the schedule from the settings cache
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
            \Xmke\Xnova\Core\Config::forgetCache(); // the pages read the schedule from the settings cache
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
        Request::redirect('index.php?page=admin/announcements');
    }

    /** Unix time of a datetime-local field (0 when empty or invalid). */
    private static function time(mixed $value): int
    {
        $time = is_string($value) && $value !== '' ? strtotime($value) : false;
        return $time === false ? 0 : $time;
    }

    /**
     * Calendar of the events: production, fleet speed or construction speed bonuses between two
     * dates, shown on four weeks together with the running sales.
     */
    public function events(): void
    {
        global $user, $lang, $game_config;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::loadAll('admin/gm', 'leftmenu', 'announcements');

        if (Request::isPost()) {
            Csrf::requirePost();
            $this->postEvent($lang);
        }

        $now = time();
        $edit = isset($_GET['edit']) ? Database::fetch('SELECT id, title, type, factor, starts_at, ends_at
             FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'game_events', [(int) $_GET['edit']]) : null;
        $events = Database::fetchAll('SELECT id, title, type, factor, starts_at, ends_at, created_by
             FROM {{table}} WHERE universe_id = {{universe}} ORDER BY ends_at <= ' . $now . ', starts_at LIMIT 100', 'game_events');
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
                    'id' => (int) $event['id'], 'label' => self::label($event, $lang), 'title' => $event['title'],
                    'starts' => GmView::date((int) $event['starts_at']), 'ends' => GmView::date((int) $event['ends_at']),
                    'state' => $lang['gm_news_state_' . $state],
                    'state_class' => ['running' => 'adm-yes', 'planned' => 'adm-gold', 'over' => 'adm-no'][$state], 'author' => $event['created_by'],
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
                'code' => $type, 'label' => $lang['gm_event_type_' . $type], 'current' => $game_config[GameEvents::SETTINGS[$type]] ?? '',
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

    private function postEvent(array $lang): never
    {
        global $user;
        if (isset($_POST['delete'])) {
            $event = Database::fetch('SELECT id, title, type, factor
                 FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'game_events', [(int) $_POST['delete']]);
            if ($event !== null) {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'game_events', [(int) $event['id']]);
            \Xmke\Xnova\Core\Config::forgetCache(); // the pages read the schedule from the settings cache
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
                'type' => $type, 'factor' => GameEvents::clampFactor($_POST['factor'] ?? 1),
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
            \Xmke\Xnova\Core\Config::forgetCache(); // the pages read the schedule from the settings cache
            StaffLog::record($id > 0 ? 'event_edit' : 'event_add', StaffLog::TARGET_UNIVERSE, 0, '', self::label($event, $lang) . ' (' . date('d/m/Y H:i', $starts) . ' → ' . date('d/m/Y H:i', $ends) . ')');
        }
        Request::redirect('index.php?page=admin/events');
    }

    /**
     * Game features of the current universe: every setting of the fleet insurance, the fleet
     * commanders and the player market (Game\Features), for the operators and administrators.
     * The lobby administration sets the same values when it creates or changes a universe.
     */
    public function features(): void
    {
        global $user, $lang, $game_config;
        Page::requireLevel(LEVEL_OPERATOR, true);
        Language::loadAll('admin/interface', 'leftmenu', 'features');

        $error = '';
        $values = $game_config;
        if (Request::isPost()) {
            Csrf::requirePost();
            $reset = (string) ($_POST['reset'] ?? '');
            if ($reset !== '' && isset(Features::GROUPS[$reset])) {
                $changes = $this->save(array_intersect_key(Features::DEFAULTS, array_flip(Features::group($reset))));
                StaffLog::record('features', StaffLog::TARGET_UNIVERSE, 0, '', "reset {$reset}" . ($changes === '' ? '' : ": {$changes}"));
                $this->done();
            }
            [$posted, $error] = self::posted($lang);
            if ($error === '') {
                $changes = $this->save($posted);
                if ($changes !== '') {
                    StaffLog::record('features', StaffLog::TARGET_UNIVERSE, 0, '', mb_substr($changes, 0, 1000));
                }
                $this->done();
            }
            // Show the values typed, with the error.
            $values = array_merge($values, array_filter($_POST, 'is_string'));
            foreach (array_keys(array_filter(Features::EDITABLE, static fn (?array $range): bool => $range === null)) as $switch) {
                $values[$switch] = isset($_POST[$switch]) ? '1' : '0';
            }
        }

        $page = Template::render('admin/features', $lang + [
            'groups' => Features::formGroups($values, $lang), 'saved' => ($_GET['saved'] ?? '') === '1' && $error === '', 'error' => $error,
        ]);
        Page::display($page, $lang['adm_features'], false, true);
    }

    /**
     * Values of the form, checked: [values, error message].
     * @return array{array<string, string>, string}
     */
    private static function posted(array $lang): array
    {
        $values = [];
        foreach (Features::EDITABLE as $name => $range) {
            $value = UniverseSettings::clean($name, $_POST[$name] ?? '0');
            if ($value === null) {
                return [[], Language::format($lang['adm_features_invalid'], [
                    'setting' => $lang['feat_' . $name] ?? $name,
                    'minimum' => $range[0] ?? 0,
                    'maximum' => $range[1] ?? 1,
                ])];
            }
            $values[$name] = $value;
        }
        $inconsistent = Features::inconsistent($values);
        if ($inconsistent !== '') {
            return [[], Language::format($lang['feat_inconsistent'], ['setting' => $lang['feat_' . $inconsistent] ?? $inconsistent])];
        }
        return [$values, ''];
    }

    /**
     * Store the settings that changed; returns "name: old -> new" of each.
     * @param array<string, string> $values
     */
    private function save(array $values): string
    {
        global $game_config;
        $changes = [];
        foreach ($values as $name => $value) {
            $old = (string) ($game_config[$name] ?? Features::DEFAULTS[$name]);
            if ($old !== $value || !isset($game_config[$name])) {
                Config::set($name, $value);
                if ($old !== $value) {
                    $changes[] = "{$name}: {$old} -> {$value}";
                }
            }
        }
        Config::forgetCache();
        return implode(', ', $changes);
    }

    private function done(): never
    {
        Request::redirect('index.php?page=admin/features&saved=1');
    }

    /**
     * Sales of the universe: discount on the purchase price of each building, research, ship,
     * defense, on the merchant or on everything at once, until an end date (Game\Sales).
     */
    public function sales(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::load('admin/interface');

        $items = [Sales::ALL, Sales::MERCHANT];
        foreach (Sales::TYPES as $type) {
            array_push($items, ...GameData::elementsOfType($type));
        }

        $error = '';
        $typed = null;
        $typedEnd = null;
        if (Request::isPost()) { // the token is checked by the front controller
            $reset = isset($_POST['reset']);
            $typed = [];
            foreach ($items as $item) {
                $typed[$item] = $reset ? 0 : Sales::clamp(is_array($_POST['sale'] ?? null) ? ($_POST['sale'][$item] ?? 0) : 0);
            }
            $typedEnd = $reset ? '' : (is_string($_POST['ends_at'] ?? null) ? trim($_POST['ends_at']) : '');
            $endsAt = 0;
            if (max($typed) > 0) {
                // Sales always end: a date to come is required.
                $date = \DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, $typedEnd);
                if ($date === false || $date->getTimestamp() <= time()) {
                    $error = $lang['adm_sales_error_end'];
                } else {
                    $endsAt = $date->getTimestamp();
                }
            }
            if ($error === '') {
                Database::transaction(static function () use ($items, $typed, $endsAt): void {
                    $current = Config::all();
                    foreach ($items as $item) {
                        if ($typed[$item] !== Sales::clamp($current['sale_' . $item] ?? 0)) {
                            Config::set('sale_' . $item, $typed[$item]);
                        }
                    }
                    Config::set(Sales::ENDS_AT, $endsAt);
                });
                StaffLog::record('sales', StaffLog::TARGET_UNIVERSE, 0, '', $reset ? 'reset' : (count(array_filter($typed)) . ' discounts' . ($typedEnd !== '' ? ', until ' . $typedEnd : '')));
                Request::redirect('index.php?page=admin/sales&saved=1');
            }
        }

        $value = static fn (int|string $item): int => $typed[$item] ?? Sales::configured($item);
        $groups = [];
        foreach (Sales::TYPES as $type) {
            $rows = [];
            foreach (GameData::elementsOfType($type) as $element) {
                $rows[] = $this->row($element, (string) ($lang['tech'][$element] ?? $element), $value($element));
            }
            $groups[] = $this->group($type, $lang['adm_sales_type_' . $type] ?? $type, $rows);
        }
        $groups[] = $this->group('other', $lang['adm_sales_type_other'], [
            $this->row(Sales::MERCHANT, $lang['adm_sales_merchant'], $value(Sales::MERCHANT)),
        ]);

        $endsAt = Sales::endsAt();
        $configured = max(array_map($value, $items)) > 0;
        if (Sales::isRunning()) {
            $status = Language::format($lang['adm_sales_running'], ['endDate' => date('d/m/Y H:i', $endsAt)]);
        } elseif ($endsAt > 0 && $configured) {
            $status = Language::format($lang['adm_sales_ended'], ['endDate' => date('d/m/Y H:i', $endsAt)]);
        } else {
            $status = $lang['adm_sales_none'];
        }
        $active = array_sum(array_column($groups, 'active'));
        $page = Template::render('admin/sales', $lang + [
            'groups' => $groups, 'max' => Sales::MAX, 'explain' => Language::format($lang['adm_sales_explain'], ['maximum' => Sales::MAX]),
            'all_discount' => $value(Sales::ALL), 'all_active' => $value(Sales::ALL) > 0,
            'ends_at' => $typedEnd ?? ($endsAt > 0 ? date(self::DATE_FORMAT, $endsAt) : ''), 'min_date' => date(self::DATE_FORMAT, time() + 60),
            'status' => $status, 'running' => Sales::isRunning(), 'active_count' => $active,
            'active_label' => Language::format($lang['adm_sales_active'], ['count' => $active]), 'active_template' => $lang['adm_sales_active'],
            'saved' => ($_GET['saved'] ?? '') === '1' && $error === '', 'error' => $error,
        ]);
        Page::display($page, $lang['adm_sales_title'], false, true);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function group(string $type, string $title, array $rows): array
    {
        return ['type' => $type, 'title' => $title, 'rows' => $rows, 'active' => count(array_filter(array_column($rows, 'active')))];
    }

    /** @return array<string, mixed> one card of the page */
    private function row(int|string $item, string $name, int $discount): array
    {
        return [
            'key' => (string) $item,
            'name' => $name,
            'discount' => $discount,
            'active' => $discount > 0,
            // Same pictures as the construction pages (the merchant has its own).
            'image' => DEFAULT_SKINPATH . 'gebaeude/' . (is_int($item) ? $item . '.gif' : $item . '.svg'),
        ];
    }

    /** Code and database versions, applied and pending migrations, and applying them. */
    public function migrations(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::load('admin/interface');

        $installation = Config::installation()['global']['database'];
        $options = $installation['options'];
        $connection = Database::connect($options['hostname'], $options['username'], $options['password'], $options['database']);
        $migrator = new Migrator($connection, (string) $installation['table_prefix']);

        if (Request::isPost()) { // the token is checked by the front controller
            try {
                $applied = $migrator->migrate();
            } catch (PDOException | RuntimeException $exception) {
                // An SQL error is logged with its codes and statement; its message holds the reference.
                $error = DatabaseException::find($exception);
                if ($error === null) {
                    xnovia_log('XNovia migration failed: ' . $exception->getMessage());
                }
                Page::adminMessage(Language::format($lang['adm_mig_failed'], ['error' => Html::escape(($error ?? $exception)->getMessage())]), $lang['sys_error_title'] ?? 'Error');
            }
            StaffLog::record('migrations', StaffLog::TARGET_UNIVERSE, 0, '', implode(', ', array_map('strval', $applied)));
            Page::adminMessage(Language::format($lang['adm_mig_done'], [
                'migrations' => count($applied),
                'version' => Html::escape(Version::current()),
            ]), $lang['adm_done'], 'lime');
        }

        $done = $migrator->applied();
        $rows = [];
        foreach (Migrator::all() as $migration) {
            $rows[] = [
                'id' => $migration->id(), 'description' => $migration->description(),
                'status' => isset($done[$migration->id()]) ? date('d/m/Y H:i', $done[$migration->id()]) : $lang['adm_mig_pending'],
                'pending' => !isset($done[$migration->id()]),
            ];
        }
        $page = Template::render('admin/migrations', $lang + [
            'code_version' => Version::current(), 'database_version' => Config::all()['game_version'] ?? '-', 'migrations' => $rows,
            'has_pending' => $migrator->pending() !== [],
        ]);
        Page::display($page, $lang['adm_mig_title'], false, true);
    }
}
