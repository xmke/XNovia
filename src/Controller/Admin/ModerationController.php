<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\CombatLog;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\Sanctions;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Admin\Tickets;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Score\Scoreboard;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Moderation: sanctions, tickets, restorations after a bug and the sheet of a player. */
final class ModerationController implements \Xmke\Xnova\Http\Controller
{
    private const SIDES = ['attacker', 'defender', 'both'];

    public function handle(): void
    {
        $this->sanctions();
    }

    /**
     * Sanctions: give a warning, mute the messaging or ban a player with a preset reason,
     * lift a running sanction, and the history of every sanction of the universe.
     */
    public function sanctions(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::loadAll('admin/gm', 'sanctions', 'leftmenu');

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
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}}sanctions AS s WHERE {$where}", '', $params));
        $rows = '';
        foreach (Database::fetchAll("SELECT s.id, s.user_id, s.type, s.reason_code, s.reason, s.staff_name, s.created_at, s.expires_at,
             s.lifted_at, s.lifted_by, u.username {$from}" . $list->orderBy() . $list->limit(), '', $params) as $row) {
            $rows .= self::row($row, (string) ($row['username'] ?? ''), true);
        }

        Page::display(Template::render('admin/sanctions', $list->view() + [
            'sanction_form' => self::form((string) ($_GET['player'] ?? ''), 0), 'rows' => $rows,
            'types' => array_map(static fn (string $code): array => ['code' => $code, 'label' => Sanctions::typeLabel($code), 'selected' => $code === $type], Sanctions::TYPES),
            'active_only' => $activeOnly,
        ] + $lang), $lang['adm_sanctions'], false, true);
    }

    /** Form of a new sanction ($return: player sheet to come back to). */
    public static function form(string $player, int $return): string
    {
        global $lang;
        Language::loadAll('admin/gm', 'sanctions');
        return Template::render('admin/sanction_form', [
            'csrf_token' => Csrf::token(), 'player' => $player, 'return' => $return,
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
        [$stateClass, $state] = (int) $row['lifted_at'] > 0
            ? ['adm-no', $lang['gm_sanction_lifted'] . ' (' . $row['lifted_by'] . ')']
            : ($running ? ['adm-bad', $lang['gm_sanction_running']] : ['adm-no', $lang['gm_sanction_over']]);
        return Template::render('admin/sanction_row', [
            'created' => GmView::date((int) $row['created_at']),
            'with_player' => $withPlayer,
            'player' => GmView::playerLink((int) $row['user_id'], $playerName),
            'type' => Sanctions::typeLabel((string) $row['type']),
            'reason_label' => Sanctions::label((string) $row['reason_code']),
            'reason' => (string) $row['reason'],
            'expires' => (int) $row['expires_at'] > 0 ? GmView::date((int) $row['expires_at']) : '-',
            'staff' => (string) $row['staff_name'],
            'state_class' => $stateClass,
            'state' => $state,
            // The lift button while the sanction runs.
            'running' => $running,
            'user_id' => (int) $row['user_id'],
            'id' => (int) $row['id'],
            'gm_sanction_lift' => $lang['gm_sanction_lift'],
        ]);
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
            Request::redirect($back);
        }
        if (isset($_POST['lift'])) {
            Sanctions::lift($user, (int) $_POST['lift']);
            Request::redirect($back);
        }

        $name = trim((string) ($_POST['player'] ?? ''));
        $player = Database::fetch('SELECT id, username, authlevel
             FROM {{table}} WHERE universe_id = {{universe}} AND (username = ? OR id = ?)', 'users', [$name, ctype_digit($name) ? (int) $name : 0]);
        if ($player === null) {
            Page::adminMessage($lang['gm_player_unknown'], $lang['adm_sanctions']);
        }
        if ((int) $player['authlevel'] >= (int) $user['authlevel']) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['adm_sanctions']);
        }
        $type = (string) ($_POST['type'] ?? '');
        if (!in_array($type, Sanctions::TYPES, true)) {
            Request::abort(400);
        }
        $seconds = max(0, (int) ($_POST['days'] ?? 0)) * 86400 + max(0, (int) ($_POST['hours'] ?? 0)) * 3600;
        if ($type !== Sanctions::WARNING && $seconds === 0) {
            Page::adminMessage($lang['gm_sanction_need_duration'], $lang['adm_sanctions']);
        }
        Sanctions::apply($user, $player, $type, (string) ($_POST['reason_code'] ?? ''), (string) ($_POST['reason'] ?? ''), $seconds);
        Request::redirect(($return > 0 ? $back : 'index.php?page=admin/sanctions&player=' . rawurlencode((string) $player['username'])));
    }

    /**
     * Tickets and reports sent by the players: list by state and category, answer (the player is
     * told by message), close or open again.
     */
    public function tickets(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::loadAll('admin/gm', 'leftmenu', 'support');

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
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}}tickets AS t WHERE {$where}", '', $params));
        $tickets = array_map(static fn (array $t): array => [
            'id' => (int) $t['id'], 'subject' => $t['subject'], 'player' => GmView::playerLink((int) $t['user_id'], (string) ($t['username'] ?? '')),
            'reported' => (int) $t['reported_user_id'] > 0 ? GmView::playerLink((int) $t['reported_user_id'], (string) ($t['reported_name'] ?? '')) : '',
            'category' => $lang['support_cat_' . $t['category']] ?? $t['category'],
            'status' => $lang['support_status_' . $t['status']] ?? $t['status'],
            'status_class' => ['open' => 'adm-bad', 'answered' => 'adm-gold', 'closed' => 'adm-no'][$t['status']] ?? '',
            'created' => GmView::date((int) $t['created_at']), 'updated' => GmView::date((int) $t['updated_at']),
        ], Database::fetchAll("SELECT t.id, t.user_id, t.reported_user_id, t.category, t.subject, t.status, t.created_at, t.updated_at,
             u.username, r.username AS reported_name {$from}" . $list->orderBy() . $list->limit(), '', $params));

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
            'SELECT t.user_id, t.reported_user_id, t.category, t.subject, t.status, t.created_at, u.username,
                 r.username AS reported_name
                 FROM {{table}}tickets AS t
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
                'from_staff' => (int) $m['from_staff'] === 1, 'date' => GmView::date((int) $m['created_at']),
                'body' => nl2br(Html::escape((string) $m['body'])),
            ], Tickets::messages($id)),
        ] + $lang), $lang['adm_tickets'] . ' #' . $id, false, true);
    }

    /**
     * Restoration after a bug: the attacks of the log (combat_log) with the ships lost on each
     * side; the staff gives them back to the attacker (on the planet the fleet left from), to the
     * defender (on the attacked planet) or to both, once per combat. The players are told by
     * message and their points are computed again.
     */
    public function restoration(): void
    {
        global $user, $lang;
        Page::requireLevel(LEVEL_ADMIN, true);
        Language::loadAll('admin/gm', 'leftmenu');

        if (Request::isPost()) {
            Csrf::requirePost();
            $this->restore((int) ($_POST['combat'] ?? 0), (string) ($_POST['side'] ?? ''), $lang);
        }

        $player = trim((string) ($_GET['player'] ?? ''));
        $where = 'c.universe_id = {{universe}}';
        $params = [];
        if ($player !== '') {
            $where .= ' AND (a.username = ? OR d.username = ?)';
            array_push($params, $player, $player);
        }
        if (($_GET['lost'] ?? '1') === '1') {
            $where .= " AND (c.attacker_lost <> '[]' OR c.defender_lost <> '[]')";
        }
        $list = new AdminList('admin/restore', ['fought_at' => ['c.fought_at', 'c.id']], 'fought_at', 'desc', array_filter(['player' => $player, 'lost' => $_GET['lost'] ?? '']));
        $players = ' LEFT JOIN {{table}}users AS a ON a.id = c.attacker_id AND a.universe_id = c.universe_id
                     LEFT JOIN {{table}}users AS d ON d.id = c.defender_id AND d.universe_id = c.universe_id';
        $from = "FROM {{table}}combat_log AS c{$players}
                 LEFT JOIN {{table}}planets AS p ON p.id = c.planet_id AND p.universe_id = c.universe_id WHERE {$where}";
        $list->setTotal((int) Database::fetchColumn(
            'SELECT COUNT(*) FROM {{table}}combat_log AS c' . ($player === '' ? '' : $players) . " WHERE {$where}", '', $params
        ));
        $combats = array_map(fn (array $c): array => [
            'id' => (int) $c['id'], 'date' => GmView::date((int) $c['fought_at']),
            'attacker' => GmView::playerLink((int) $c['attacker_id'], (string) ($c['attacker_name'] ?? '')),
            'defender' => GmView::playerLink((int) $c['defender_id'], (string) ($c['defender_name'] ?? '')),
            'planet' => (string) ($c['planet_name'] ?? '#' . $c['planet_id']) . ($c['galaxy'] !== null ? sprintf(' [%d:%d:%d]', $c['galaxy'], $c['system'], $c['planet']) : ''),
            'outcome' => $lang['gm_restore_outcome_' . $c['outcome']] ?? $c['outcome'],
            'attacker_lost' => self::ships(CombatLog::decode($c['attacker_lost'])),
            'defender_lost' => self::ships(CombatLog::decode($c['defender_lost'])), 'has_attacker' => CombatLog::decode($c['attacker_lost']) !== [],
            'has_defender' => CombatLog::decode($c['defender_lost']) !== [], 'restored' => (int) $c['restored_at'] > 0,
            'restored_label' => (int) $c['restored_at'] > 0 ? GmView::date((int) $c['restored_at']) . ' · ' . $c['restored_by'] : '',
            'report' => (string) $c['report_rid'],
        ], Database::fetchAll(
            "SELECT c.id, c.attacker_id, c.defender_id, c.attacker_lost, c.defender_lost, c.fought_at, c.outcome,
                 c.planet_id, c.report_rid, c.restored_at, c.restored_by, a.username AS attacker_name,
                 d.username AS defender_name, p.name AS planet_name, p.galaxy, p.system, p.planet {$from}" . $list->orderBy() . $list->limit(), '', $params
        ));

        Page::display(Template::render('admin/restore', $list->view() + [
            'csrf_token' => Csrf::token(), 'combats' => $combats, 'player' => $player, 'all' => ($_GET['lost'] ?? '1') !== '1',
        ] + $lang), $lang['adm_restore'], false, true);
    }

    /** "Light fighter ×12, Cruiser ×3" (HTML-safe). */
    private static function ships(array $ships): string
    {
        global $lang;
        $parts = [];
        foreach ($ships as $ship => $count) {
            $parts[] = Html::escape((string) ($lang['tech'][$ship] ?? $ship)) . ' ×' . Format::number($count);
        }
        return implode(', ', $parts);
    }

    private function restore(int $combatId, string $side, array $lang): never
    {
        global $user, $resource;
        $combat = Database::fetch('SELECT id, attacker_id, defender_id, attacker_lost, defender_lost, fought_at, planet_id, start_galaxy,
             start_system, start_planet, start_type
             FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND restored_at = 0', 'combat_log', [$combatId]);
        if ($combat === null || !in_array($side, self::SIDES, true)) {
            Page::adminMessage($lang['gm_restore_invalid'], $lang['adm_restore']);
        }
        $done = [];
        $targets = [];
        if ($side !== 'defender') {
            $planet = Database::fetch(
                'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND galaxy = ? AND `system` = ? AND planet = ? AND planet_type = ? AND id_owner = ?',
                'planets', [(int) $combat['start_galaxy'], (int) $combat['start_system'], (int) $combat['start_planet'], (int) $combat['start_type'], (int) $combat['attacker_id']]
            ) ?? Database::fetch('SELECT id_planet AS id FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [(int) $combat['attacker_id']]);
            $targets[] = [(int) $combat['attacker_id'], (int) ($planet['id'] ?? 0), CombatLog::decode($combat['attacker_lost'])];
        }
        if ($side !== 'attacker') {
            $owned = Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ?', 'planets', [(int) $combat['planet_id'], (int) $combat['defender_id']]);
            $planetId = $owned !== null ? (int) $combat['planet_id']
                : (int) Database::fetchColumn('SELECT id_planet FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [(int) $combat['defender_id']]);
            $targets[] = [(int) $combat['defender_id'], $planetId, CombatLog::decode($combat['defender_lost'])];
        }

        Database::transaction(static function () use ($targets, $combat, $user, $side, $resource, &$done): void {
            $claimed = Database::query('UPDATE {{table}} SET restored_at = ?, restored_by = ? WHERE universe_id = {{universe}} AND id = ? AND restored_at = 0',
                'combat_log', [time(), mb_substr($user['username'] . ' (' . $side . ')', 0, 64), (int) $combat['id']])->rowCount();
            if ($claimed !== 1) {
                return;
            }
            foreach ($targets as [$playerId, $planetId, $ships]) {
                if ($planetId <= 0 || $ships === []) {
                    continue;
                }
                $set = [];
                $params = [];
                $columns = [];
                foreach ($ships as $ship => $count) {
                    if (isset($resource[$ship])) {
                        $columns[] = $resource[$ship];
                        $column = Database::identifier($resource[$ship]);
                        $set[] = "{$column} = {$column} + ?";
                        $params[] = $count;
                    }
                }
                if ($set !== []) {
                    $params[] = $planetId;
                    // Ships in planets_ships, defenses in planets_defense.
                    Database::query('UPDATE ' . \Xmke\Xnova\Game\Planet\PlanetUnits::updateTarget($columns) . ' SET ' . implode(', ', $set) . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '', $params);
                    $done[] = [$playerId, $planetId, $ships];
                }
            }
        });

        foreach ($done as [$playerId, $planetId, $ships]) {
            Scoreboard::recalculatePlayer($playerId);
            self::notify($playerId, (int) $combat['fought_at'], $planetId, $ships);
            StaffLog::record('restore_ships', StaffLog::TARGET_PLAYER, $playerId, StaffLog::playerName($playerId),
                sprintf('#%d %s → %s: %s', $combat['id'], date('d/m/Y H:i', (int) $combat['fought_at']), StaffLog::planetLabel($planetId), strip_tags(self::ships($ships))));
        }
        Request::redirect('index.php?page=admin/restore');
    }

    /** Message to the player, in the player's language (planet names are stored escaped). */
    private static function notify(int $playerId, int $foughtAt, int $planetId, array $ships): void
    {
        $language = Database::fetchColumn(
            "SELECT COALESCE(NULLIF(a.lang, ''), u.lang) FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
             WHERE u.universe_id = {{universe}} AND u.id = ?", '', [$playerId]
        );
        $strings = Language::strings($language, ['restoration', 'tech']);
        $list = [];
        foreach ($ships as $ship => $count) {
            $list[] = Html::escape((string) ($strings['tech'][$ship] ?? $ship)) . ' ×' . Format::number($count);
        }
        Mailbox::send($playerId, 0, time(), 97, (string) ($strings['restore_notify_from'] ?? 'Staff'), (string) ($strings['restore_notify_subject'] ?? ''),
            Language::format((string) ($strings['restore_notify_text'] ?? '{date} {planet} {ships}'), [
                'date' => date('d/m/Y H:i', $foughtAt),
                'planet' => StaffLog::planetLabel($planetId),
                'ships' => implode(', ', $list),
            ], Language::resolve($language)));
    }

    /**
     * Sheet of a player: account, connection, planets and their resources, fleets in flight,
     * research, sanctions and staff actions, with quick actions (write, ban, credit).
     */
    public function player(): void
    {
        global $user, $lang, $resource;
        Page::requireLevel(LEVEL_MODERATOR, true);
        Language::loadAll('admin/gm', 'admin/interface');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0 && isset($_GET['name'])) {
            $id = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [(string) $_GET['name']]);
        }
        $player = $id > 0 ? Database::fetch(
            'SELECT u.username, u.authlevel, u.id_planet, u.register_time, u.onlinetime, u.user_lastip, u.user_agent,
                 u.ally_id, u.ally_name, u.vacation_mode, u.banned, u.banned_until, u.raids, u.raids_won, u.raids_lost,
                 a.email, a.verified_email
             FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
             WHERE u.universe_id = {{universe}} AND u.id = ?', '', [$id]
        ) : null;
        if ($player === null) {
            Page::adminMessage($lang['adm_no_user'] ?? $lang['gm_player_unknown'], $lang['gm_player_title']);
        }

        $level = (int) $user['authlevel'];
        $now = time();
        $points = Database::fetch(
            'SELECT total_points, total_rank, build_points, tech_points, fleet_points, defs_points FROM {{table}}
             WHERE universe_id = {{universe}} AND stat_type = 1 AND stat_code = 1 AND id_owner = ?', 'statpoints', [$id]
        ) ?? [];
        // Planets and moons with their resources.
        $planets = [];
        $totals = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0];
        foreach (Database::fetchAll('SELECT id, name, galaxy, `system`, planet, planet_type, metal, crystal, deuterium, energy_max, energy_used,
             field_current, field_max, last_update
             FROM {{table}} WHERE universe_id = {{universe}} AND id_owner = ? ORDER BY galaxy, `system`, planet, planet_type', 'planets', [$id]) as $planet) {
            foreach ($totals as $key => $sum) {
                $totals[$key] = $sum + (float) $planet[$key];
            }
            $planets[] = [
                'id' => (int) $planet['id'], 'name' => $planet['name'],
                'coords' => sprintf('%d:%d:%d', $planet['galaxy'], $planet['system'], $planet['planet']), 'galaxy' => (int) $planet['galaxy'],
                'system' => (int) $planet['system'], 'is_moon' => (int) $planet['planet_type'] === 3,
                'is_home' => (int) $planet['id'] === (int) $player['id_planet'],
                'fields' => (int) $planet['field_current'] . ' / ' . (int) $planet['field_max'], 'metal' => Format::number($planet['metal']),
                'crystal' => Format::number($planet['crystal']), 'deuterium' => Format::number($planet['deuterium']),
                'energy' => Format::number((float) $planet['energy_max'] - (float) $planet['energy_used']),
                'updated' => GmView::date((int) $planet['last_update']),
            ];
        }
        // Fleets of the player and fleets heading for the player.
        $fleets = [];
        foreach (Database::fetchAll(
            'SELECT f.fleet_id, f.fleet_owner, f.fleet_target_owner, f.fleet_mission, f.fleet_start_time,
                 f.fleet_resource_metal, f.fleet_resource_crystal, f.fleet_resource_deuterium, f.fleet_start_galaxy,
                 f.fleet_start_system, f.fleet_start_planet, f.fleet_end_galaxy, f.fleet_end_system, f.fleet_end_planet,
                 f.fleet_amount, f.fleet_end_time, f.fleet_mess, o.username AS owner_name, t.username AS target_name
                 FROM {{table}}fleets AS f
             LEFT JOIN {{table}}users AS o ON o.id = f.fleet_owner AND o.universe_id = f.universe_id
             LEFT JOIN {{table}}users AS t ON t.id = f.fleet_target_owner AND t.universe_id = f.universe_id
             WHERE f.universe_id = {{universe}} AND (f.fleet_owner = ? OR f.fleet_target_owner = ?) ORDER BY f.fleet_start_time',
            '', [$id, $id]
        ) as $fleet) {
            $outgoing = (int) $fleet['fleet_owner'] === $id;
            $fleets[] = [
                'id' => (int) $fleet['fleet_id'], 'outgoing' => $outgoing,
                'mission' => $lang['type_mission'][(int) $fleet['fleet_mission']] ?? (string) $fleet['fleet_mission'],
                'other' => GmView::playerLink((int) ($outgoing ? $fleet['fleet_target_owner'] : $fleet['fleet_owner']), (string) ($outgoing ? $fleet['target_name'] : $fleet['owner_name'])),
                'from' => sprintf('%d:%d:%d', $fleet['fleet_start_galaxy'], $fleet['fleet_start_system'], $fleet['fleet_start_planet']),
                'to' => sprintf('%d:%d:%d', $fleet['fleet_end_galaxy'], $fleet['fleet_end_system'], $fleet['fleet_end_planet']),
                'ships' => Format::number($fleet['fleet_amount']),
                'cargo' => Format::number((float) $fleet['fleet_resource_metal'] + (float) $fleet['fleet_resource_crystal'] + (float) $fleet['fleet_resource_deuterium']),
                'arrival' => GmView::date((int) ((int) $fleet['fleet_mess'] === 0 ? $fleet['fleet_start_time'] : $fleet['fleet_end_time'])),
                'returning' => (int) $fleet['fleet_mess'] !== 0,
            ];
        }
        // Research levels.
        $techRow = Database::fetch('SELECT ' . \Xmke\Xnova\Game\Player::researchColumns() . ' FROM {{table}} WHERE universe_id = {{universe}} AND uid = ?', 'users_tech', [$id]) ?? [];
        $research = [];
        foreach ($resource as $element => $column) {
            if ($element >= 100 && $element < 200 && isset($techRow[$column])) {
                $research[] = ['name' => $lang['tech'][$element] ?? $column, 'level' => (int) $techRow[$column]];
            }
        }
        // Players seen with the same address.
        $sameIp = [];
        if ((string) $player['user_lastip'] !== '') {
            foreach (Database::fetchAll('SELECT id, username FROM {{table}} WHERE universe_id = {{universe}} AND user_lastip = ? AND id <> ? ORDER BY username LIMIT 20', 'users', [$player['user_lastip'], $id]) as $other) {
                $sameIp[] = GmView::playerLink((int) $other['id'], (string) $other['username']);
            }
        }
        // Former bans (legacy ban list) and staff actions about the player.
        $bans = array_map(static fn (array $ban): array => [
            'date' => GmView::date((int) $ban['time']), 'until' => GmView::date((int) $ban['longer']), 'reason' => $ban['theme'],
            'author' => $ban['author'],
        ], Database::fetchAll('SELECT author, longer, theme, time
             FROM {{table}} WHERE universe_id = {{universe}} AND who2 = ? ORDER BY time DESC LIMIT 20', 'banned', [$player['username']]));
        $sanctions = '';
        foreach (\Xmke\Xnova\Admin\Sanctions::forPlayer($id) as $row) {
            $sanctions .= self::row($row, (string) $player['username'], false);
        }
        $log = '';
        foreach (StaffLog::forTarget(StaffLog::TARGET_PLAYER, $id, 30) as $row) {
            $log .= GmView::logRow($row, false);
        }

        $banned = (int) $player['banned'] === 1 && (int) $player['banned_until'] > $now;
        $page = Template::render('admin/player_sheet', [
            'csrf_token' => Csrf::token(), 'id' => $id, 'username' => $player['username'],
            'role' => $lang['adm_role_' . (int) $player['authlevel']] ?? $lang['gm_player_role_player'], 'email' => $player['email'] ?? '',
            'verified' => (string) ($player['verified_email'] ?? '') !== '', 'registered' => GmView::date((int) $player['register_time']),
            'online' => GmView::date((int) $player['onlinetime']), 'online_ago' => Format::duration(max(0, $now - (int) $player['onlinetime'])),
            'is_online' => $now - (int) $player['onlinetime'] < 900, 'ip' => $player['user_lastip'], 'agent' => $player['user_agent'],
            'alliance' => $player['ally_name'], 'alliance_id' => (int) $player['ally_id'], 'vacation' => (int) $player['vacation_mode'] === 1,
            'banned' => $banned, 'banned_until' => GmView::date((int) $player['banned_until']),
            'muted' => ($mutedUntil = \Xmke\Xnova\Admin\Sanctions::mutedUntil($id)) > 0, 'muted_until' => GmView::date($mutedUntil),
            'total_points' => Format::number($points['total_points'] ?? 0), 'rank' => (int) ($points['total_rank'] ?? 0),
            'points_detail' => sprintf('%s / %s / %s / %s', Format::number($points['build_points'] ?? 0), Format::number($points['tech_points'] ?? 0), Format::number($points['fleet_points'] ?? 0), Format::number($points['defs_points'] ?? 0)),
            'raids' => sprintf('%d / %d / %d', $player['raids'] ?? 0, $player['raids_won'] ?? 0, $player['raids_lost'] ?? 0), 'planets' => $planets,
            'planet_count' => count($planets), 'total_metal' => Format::number($totals['metal']),
            'total_crystal' => Format::number($totals['crystal']), 'total_deuterium' => Format::number($totals['deuterium']), 'fleets' => $fleets,
            'research' => $research, 'same_ip' => implode(', ', $sameIp), 'bans' => $bans, 'sanctions' => $sanctions,
            'sanction_form' => (int) $player['authlevel'] < $level ? self::form((string) $player['username'], $id) : '', 'staff_log' => $log,
            'can_credit' => $level >= LEVEL_OPERATOR, 'can_ban' => (int) $player['authlevel'] < $level, 'can_edit' => $level >= LEVEL_ADMIN,
            'can_level' => (int) $player['authlevel'] < $level,
        ] + $lang);
        Page::display($page, $lang['gm_player_title'] . ' ' . Html::escape((string) $player['username']), false, true);
    }
}
