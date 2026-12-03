<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Sheet of a player: account, connection, planets and their resources, fleets in flight,
 * research, sanctions and staff actions, with quick actions (write, ban, credit).
 */
final class PlayerSheetController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $resource;

        if ((int) $user['authlevel'] < LEVEL_MODERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('admin/interface');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0 && isset($_GET['name'])) {
            $id = (int) Database::fetchColumn('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND username = ?', 'users', [(string) $_GET['name']]);
        }
        $player = $id > 0 ? Database::fetch(
            'SELECT u.*, a.email, a.username AS account_name, a.verified_email, a.last_login, a.banned AS account_banned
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
        foreach (Database::fetchAll('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id_owner = ? ORDER BY galaxy, `system`, planet, planet_type', 'planets', [$id]) as $planet) {
            foreach ($totals as $key => $sum) {
                $totals[$key] = $sum + (float) $planet[$key];
            }
            $planets[] = [
                'id' => (int) $planet['id'],
                'name' => $planet['name'],
                'coords' => sprintf('%d:%d:%d', $planet['galaxy'], $planet['system'], $planet['planet']),
                'galaxy' => (int) $planet['galaxy'],
                'system' => (int) $planet['system'],
                'is_moon' => (int) $planet['planet_type'] === 3,
                'is_home' => (int) $planet['id'] === (int) $player['id_planet'],
                'fields' => (int) $planet['field_current'] . ' / ' . (int) $planet['field_max'],
                'metal' => Format::number($planet['metal']),
                'crystal' => Format::number($planet['crystal']),
                'deuterium' => Format::number($planet['deuterium']),
                'energy' => Format::number((float) $planet['energy_max'] - (float) $planet['energy_used']),
                'updated' => GmView::date((int) $planet['last_update']),
            ];
        }

        // Fleets of the player and fleets heading for the player.
        $fleets = [];
        foreach (Database::fetchAll(
            'SELECT f.*, o.username AS owner_name, t.username AS target_name FROM {{table}}fleets AS f
             LEFT JOIN {{table}}users AS o ON o.id = f.fleet_owner AND o.universe_id = f.universe_id
             LEFT JOIN {{table}}users AS t ON t.id = f.fleet_target_owner AND t.universe_id = f.universe_id
             WHERE f.universe_id = {{universe}} AND (f.fleet_owner = ? OR f.fleet_target_owner = ?) ORDER BY f.fleet_start_time',
            '', [$id, $id]
        ) as $fleet) {
            $outgoing = (int) $fleet['fleet_owner'] === $id;
            $fleets[] = [
                'id' => (int) $fleet['fleet_id'],
                'outgoing' => $outgoing,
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
        $techRow = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND uid = ?', 'users_tech', [$id]) ?? [];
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
            'date' => GmView::date((int) $ban['time']),
            'until' => GmView::date((int) $ban['longer']),
            'reason' => $ban['theme'],
            'author' => $ban['author'],
        ], Database::fetchAll('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND who2 = ? ORDER BY time DESC LIMIT 20', 'banned', [$player['username']]));
        $sanctions = '';
        foreach (\Xmke\Xnova\Admin\Sanctions::forPlayer($id) as $row) {
            $sanctions .= SanctionsController::row($row, (string) $player['username'], false);
        }
        $log = '';
        foreach (StaffLog::forTarget(StaffLog::TARGET_PLAYER, $id, 30) as $row) {
            $log .= GmView::logRow($row, false);
        }

        $banned = (int) $player['banned'] === 1 && (int) $player['banned_until'] > $now;
        $page = Template::render('admin/player_sheet', [
            'csrf_token' => Csrf::token(),
            'id' => $id,
            'username' => $player['username'],
            'role' => $lang['adm_role_' . (int) $player['authlevel']] ?? $lang['gm_player_role_player'],
            'email' => $player['email'] ?? '',
            'verified' => (string) ($player['verified_email'] ?? '') !== '',
            'registered' => GmView::date((int) $player['register_time']),
            'online' => GmView::date((int) $player['onlinetime']),
            'online_ago' => Format::duration(max(0, $now - (int) $player['onlinetime'])),
            'is_online' => $now - (int) $player['onlinetime'] < 900,
            'ip' => $player['user_lastip'],
            'agent' => $player['user_agent'],
            'alliance' => $player['ally_name'],
            'alliance_id' => (int) $player['ally_id'],
            'vacation' => (int) $player['vacation_mode'] === 1,
            'banned' => $banned,
            'banned_until' => GmView::date((int) $player['banned_until']),
            'muted' => ($mutedUntil = \Xmke\Xnova\Admin\Sanctions::mutedUntil($id)) > 0,
            'muted_until' => GmView::date($mutedUntil),
            'total_points' => Format::number($points['total_points'] ?? 0),
            'rank' => (int) ($points['total_rank'] ?? 0),
            'points_detail' => sprintf('%s / %s / %s / %s', Format::number($points['build_points'] ?? 0), Format::number($points['tech_points'] ?? 0), Format::number($points['fleet_points'] ?? 0), Format::number($points['defs_points'] ?? 0)),
            'raids' => sprintf('%d / %d / %d', $player['raids'] ?? 0, $player['raids_won'] ?? 0, $player['raids_lost'] ?? 0),
            'planets' => $planets,
            'planet_count' => count($planets),
            'total_metal' => Format::number($totals['metal']),
            'total_crystal' => Format::number($totals['crystal']),
            'total_deuterium' => Format::number($totals['deuterium']),
            'fleets' => $fleets,
            'research' => $research,
            'same_ip' => implode(', ', $sameIp),
            'bans' => $bans,
            'sanctions' => $sanctions,
            'sanction_form' => (int) $player['authlevel'] < $level ? SanctionsController::form((string) $player['username'], $id) : '',
            'staff_log' => $log,
            'can_credit' => $level >= LEVEL_OPERATOR,
            'can_ban' => (int) $player['authlevel'] < $level,
            'can_edit' => $level >= LEVEL_ADMIN,
            'can_level' => (int) $player['authlevel'] < $level,
        ] + $lang);
        Page::display($page, $lang['gm_player_title'] . ' ' . Html::escape((string) $player['username']), false, true);
    }
}
