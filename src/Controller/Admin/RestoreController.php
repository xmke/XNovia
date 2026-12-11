<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\AdminList;
use Xmke\Xnova\Admin\CombatLog;
use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Admin\StaffLog;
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

/**
 * Restoration after a bug: the attacks of the log (combat_log) with the ships lost on each
 * side; the staff gives them back to the attacker (on the planet the fleet left from), to the
 * defender (on the attacked planet) or to both, once per combat. The players are told by
 * message and their points are computed again.
 */
final class RestoreController implements \Xmke\Xnova\Http\Controller
{
    private const SIDES = ['attacker', 'defender', 'both'];

    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');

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
        $from = "FROM {{table}}combat_log AS c
                 LEFT JOIN {{table}}users AS a ON a.id = c.attacker_id AND a.universe_id = c.universe_id
                 LEFT JOIN {{table}}users AS d ON d.id = c.defender_id AND d.universe_id = c.universe_id
                 LEFT JOIN {{table}}planets AS p ON p.id = c.planet_id AND p.universe_id = c.universe_id WHERE {$where}";
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) {$from}", '', $params));
        $combats = array_map(fn (array $c): array => [
            'id' => (int) $c['id'],
            'date' => GmView::date((int) $c['fought_at']),
            'attacker' => GmView::playerLink((int) $c['attacker_id'], (string) ($c['attacker_name'] ?? '')),
            'defender' => GmView::playerLink((int) $c['defender_id'], (string) ($c['defender_name'] ?? '')),
            'planet' => (string) ($c['planet_name'] ?? '#' . $c['planet_id']) . ($c['galaxy'] !== null ? sprintf(' [%d:%d:%d]', $c['galaxy'], $c['system'], $c['planet']) : ''),
            'outcome' => $lang['gm_restore_outcome_' . $c['outcome']] ?? $c['outcome'],
            'attacker_lost' => self::ships(CombatLog::decode($c['attacker_lost'])),
            'defender_lost' => self::ships(CombatLog::decode($c['defender_lost'])),
            'has_attacker' => CombatLog::decode($c['attacker_lost']) !== [],
            'has_defender' => CombatLog::decode($c['defender_lost']) !== [],
            'restored' => (int) $c['restored_at'] > 0,
            'restored_label' => (int) $c['restored_at'] > 0 ? GmView::date((int) $c['restored_at']) . ' · ' . $c['restored_by'] : '',
            'report' => (string) $c['report_rid'],
        ], Database::fetchAll(
            "SELECT c.*, a.username AS attacker_name, d.username AS defender_name, p.name AS planet_name, p.galaxy, p.system, p.planet {$from}" . $list->orderBy() . $list->limit(), '', $params
        ));

        Page::display(Template::render('admin/restore', $list->view() + [
            'csrf_token' => Csrf::token(),
            'combats' => $combats,
            'player' => $player,
            'all' => ($_GET['lost'] ?? '1') !== '1',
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

        $combat = Database::fetch('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND restored_at = 0', 'combat_log', [$combatId]);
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
        header('Location: index.php?page=admin/restore', true, 303);
        exit;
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
            sprintf((string) ($strings['restore_notify_text'] ?? '%s %s %s'), date('d/m/Y H:i', $foughtAt), StaffLog::planetLabel($planetId), implode(', ', $list)));
    }
}
