<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;

/**
 * Journal of the staff actions: every administration change calls record(), the page
 * admin/staff_log lists them and the player sheet shows those about the player.
 */
final class StaffLog
{
    public const TARGET_PLAYER = 'player';
    public const TARGET_PLANET = 'planet';
    public const TARGET_ALLIANCE = 'alliance';
    public const TARGET_UNIVERSE = 'universe';
    public const TARGET_TICKET = 'ticket';

    /**
     * @param string $action  short code, e.g. "ban", "credit" (label: $lang['gm_act_<code>'])
     * @param string $details what changed, in plain text (escaped when shown)
     */
    public static function record(string $action, string $targetType = self::TARGET_UNIVERSE, int $targetId = 0, string $targetLabel = '', string $details = ''): void
    {
        global $user;

        Database::query(
            'INSERT INTO {{table}} (universe_id, staff_id, staff_name, action, target_type, target_id, target_label, details, ip, created_at)
             VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'staff_log',
            [
                (int) ($user['id'] ?? 0),
                mb_substr((string) ($user['username'] ?? (PHP_SAPI === 'cli' ? 'cli' : '')), 0, 64),
                mb_substr($action, 0, 40),
                mb_substr($targetType, 0, 20),
                max(0, $targetId),
                mb_substr($targetLabel, 0, 128),
                $details,
                mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                time(),
            ]
        );
    }

    /** Player name of an id, for the label of a record (empty when unknown). */
    public static function playerName(int $id): string
    {
        return (string) (Database::fetchColumn('SELECT username FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$id]) ?? '');
    }

    /** "Name [g:s:p]" of a planet id, for the label of a record. */
    public static function planetLabel(int $id): string
    {
        $planet = Database::fetch('SELECT name, galaxy, `system`, planet FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'planets', [$id]);
        return $planet === null ? '#' . $id : sprintf('%s [%d:%d:%d]', $planet['name'], $planet['galaxy'], $planet['system'], $planet['planet']);
    }

    /**
     * Rows of the journal (newest first).
     *
     * @return list<array<string, mixed>>
     */
    public static function forTarget(string $targetType, int $targetId, int $limit = 20): array
    {
        return Database::fetchAll(
            'SELECT staff_id, staff_name, action, target_type, target_id, target_label, details, ip, created_at
                 FROM {{table}} WHERE universe_id = {{universe}} AND target_type = ? AND target_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit),
            'staff_log', [$targetType, $targetId]
        );
    }
}
