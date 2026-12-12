<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\View\Html;

/**
 * Graduated sanctions of the players: a warning (message only), muted messaging for a time
 * (the player cannot write to other players) or a ban (the ban of the universe: users.banned,
 * also written to the former ban list). The player gets a message in their own language.
 */
final class Sanctions
{
    public const WARNING = 'warning';
    public const MUTE = 'mute';
    public const BAN = 'ban';
    public const TYPES = [self::WARNING, self::MUTE, self::BAN];

    /** Preset reasons (label: $lang['gm_reason_<code>']). */
    public const REASONS = ['insult', 'cheat', 'multi', 'bug', 'spam', 'pushing', 'name', 'other'];

    /**
     * @param array<string, mixed> $staff  the member of the staff ($user)
     * @param array<string, mixed> $player row of the users table
     * @return int id of the sanction
     */
    public static function apply(array $staff, array $player, string $type, string $reasonCode, string $reason, int $seconds): int
    {
        $now = time();
        $expires = $type === self::WARNING ? 0 : $now + max(60, $seconds);
        $reasonCode = in_array($reasonCode, self::REASONS, true) ? $reasonCode : 'other';
        $reason = mb_substr(trim($reason), 0, 255);

        $id = Database::transaction(static function () use ($staff, $player, $type, $reasonCode, $reason, $now, $expires): int {
            Database::query(
                'INSERT INTO {{table}} (universe_id, user_id, type, reason_code, reason, staff_id, staff_name, created_at, expires_at)
                 VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sanctions', [(int) $player['id'], $type, $reasonCode, $reason, (int) $staff['id'], (string) $staff['username'], $now, $expires]
            );
            $id = Database::lastInsertId();
            if ($type === self::BAN) {
                Database::query('UPDATE {{table}} SET banned = 1, banned_until = GREATEST(COALESCE(banned_until, 0), ?) WHERE universe_id = {{universe}} AND id = ?', 'users', [$expires, (int) $player['id']]);
                Database::query(
                    'INSERT INTO {{table}} SET universe_id = {{universe}}, who = ?, theme = ?, who2 = ?, time = ?, longer = ?, author = ?, email = ?',
                    'banned', [(string) $player['username'], mb_substr(self::label($reasonCode) . ($reason !== '' ? ' - ' . $reason : ''), 0, 50), (string) $player['username'], $now, $expires, (string) $staff['username'], '']
                );
            }
            return $id;
        });

        self::notify($player, $type, $reasonCode, $reason, $expires);
        StaffLog::record('sanction_' . $type, StaffLog::TARGET_PLAYER, (int) $player['id'], (string) $player['username'],
            self::label($reasonCode) . ($reason !== '' ? ' - ' . $reason : '') . ($expires > 0 ? ' (' . date('d/m/Y H:i', $expires) . ')' : ''));
        return $id;
    }

    /** Ends a sanction before its term (a ban also lifts the ban of the player). */
    public static function lift(array $staff, int $sanctionId): bool
    {
        $sanction = Database::fetch('SELECT s.type, s.user_id, u.username
             FROM {{table}}sanctions AS s JOIN {{table}}users AS u ON u.id = s.user_id AND u.universe_id = s.universe_id
            WHERE s.universe_id = {{universe}} AND s.id = ? AND s.lifted_at = 0', '', [$sanctionId]);
        if ($sanction === null || $sanction['type'] === self::WARNING) {
            return false;
        }
        Database::query('UPDATE {{table}} SET lifted_at = ?, lifted_by = ? WHERE universe_id = {{universe}} AND id = ?', 'sanctions', [time(), (string) $staff['username'], $sanctionId]);
        if ($sanction['type'] === self::BAN && self::activeUntil((int) $sanction['user_id'], self::BAN) === 0) {
            Database::query('UPDATE {{table}} SET banned = 0, banned_until = 0 WHERE universe_id = {{universe}} AND id = ?', 'users', [(int) $sanction['user_id']]);
        }
        StaffLog::record('sanction_lift', StaffLog::TARGET_PLAYER, (int) $sanction['user_id'], (string) $sanction['username'], self::typeLabel((string) $sanction['type']) . ' #' . $sanctionId);
        if (self::activeUntil((int) $sanction['user_id'], (string) $sanction['type']) === 0) {
            self::notifyLift((int) $sanction['user_id'], (string) $sanction['type']);
        }
        return true;
    }

    /**
     * Ends every running sanction of this type of the player; for a ban, also the ban of the
     * player made outside the sanctions (former ban page). Returns false when nothing ran.
     */
    public static function liftAll(array $staff, int $userId, string $type): bool
    {
        if (!in_array($type, [self::MUTE, self::BAN], true)) {
            return false;
        }
        $player = Database::fetch('SELECT id, username, banned, banned_until FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'users', [$userId]);
        if ($player === null) {
            return false;
        }
        $lifted = Database::query(
            'UPDATE {{table}} SET lifted_at = ?, lifted_by = ? WHERE universe_id = {{universe}} AND user_id = ? AND type = ? AND lifted_at = 0 AND expires_at > ?',
            'sanctions', [time(), (string) $staff['username'], $userId, $type, time()]
        )->rowCount();
        if ($type === self::BAN && (int) $player['banned'] === 1) {
            Database::query('UPDATE {{table}} SET banned = 0, banned_until = 0 WHERE universe_id = {{universe}} AND id = ?', 'users', [$userId]);
            $lifted++;
        }
        if ($lifted === 0) {
            return false;
        }
        StaffLog::record($type === self::BAN ? 'unban' : 'unmute', StaffLog::TARGET_PLAYER, $userId, (string) $player['username']);
        self::notifyLift($userId, $type);
        return true;
    }

    /** End of the running sanction of this type (0: none). */
    public static function activeUntil(int $userId, string $type): int
    {
        return (int) Database::fetchColumn(
            'SELECT COALESCE(MAX(expires_at), 0) FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? AND type = ? AND lifted_at = 0 AND expires_at > ?',
            'sanctions', [$userId, $type, time()]
        );
    }

    /** Messaging of the player muted until (0: free to write). */
    public static function mutedUntil(int $userId): int
    {
        return self::activeUntil($userId, self::MUTE);
    }

    public static function label(string $reasonCode): string
    {
        global $lang;

        Language::load('sanctions');
        return (string) ($lang['gm_reason_' . $reasonCode] ?? $reasonCode);
    }

    public static function typeLabel(string $type): string
    {
        global $lang;

        Language::load('sanctions');
        return (string) ($lang['gm_sanction_' . $type] ?? $type);
    }

    /**
     * Sanctions of a player (newest first).
     *
     * @return list<array<string, mixed>>
     */
    public static function forPlayer(int $userId, int $limit = 30): array
    {
        return Database::fetchAll('SELECT id, user_id, type, reason_code, reason, staff_name, created_at, expires_at, lifted_at, lifted_by
             FROM {{table}} WHERE universe_id = {{universe}} AND user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit), 'sanctions', [$userId]);
    }

    /** Message to the player about a new sanction, in the player's language. */
    private static function notify(array $player, string $type, string $reasonCode, string $reason, int $expires): void
    {
        $language = self::language((int) $player['id']);
        $strings = Language::strings($language, ['sanctions']);
        $text = Language::format($strings['gm_notify_' . $type] ?? '{reason}', [
            'reason' => Html::escape((string) ($strings['gm_reason_' . $reasonCode] ?? $reasonCode)),
            'endDate' => date('d/m/Y H:i', $expires),
        ], $language);
        $text = \Xmke\Xnova\View\Template::render('admin/sanction_notice', ['text' => $text, 'has_reason' => $reason !== '', 'reason' => Html::lines($reason)]);
        self::send((int) $player['id'], $strings, 'gm_notify_subject_' . $type, $text);
    }

    /** Message to a player banned from the former ban page (free reason). */
    public static function notifyBan(int $userId, string $reason, int $until): void
    {
        $language = self::language($userId);
        $strings = Language::strings($language, ['sanctions']);
        $text = Language::format($strings['gm_notify_ban'] ?? '{reason}', ['reason' => Html::escape($reason), 'endDate' => date('d/m/Y H:i', $until)], $language);
        self::send($userId, $strings, 'gm_notify_subject_ban', $text);
    }

    /** Message to the player whose ban or muted messaging was lifted ($type: ban or mute). */
    public static function notifyLift(int $userId, string $type): void
    {
        $strings = Language::strings(self::language($userId), ['sanctions']);
        self::send($userId, $strings, 'gm_notify_subject_un' . $type, (string) ($strings['gm_notify_un' . $type] ?? ''));
    }

    /** @param array<string, mixed> $strings */
    private static function send(int $userId, array $strings, string $subjectKey, string $text): void
    {
        Mailbox::send($userId, 0, time(), 97, (string) ($strings['gm_notify_from'] ?? 'Staff'), (string) ($strings[$subjectKey] ?? ''), $text);
    }

    /**
     * Sanction strings in the language of the player: the language of the lobby account
     * (chosen by the player), else the one of the player of the universe.
     */
    private static function language(int $userId): string
    {
        $language = Database::fetchColumn(
            "SELECT COALESCE(NULLIF(a.lang, ''), u.lang) FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
             WHERE u.universe_id = {{universe}} AND u.id = ?", '', [$userId]
        );
        return Language::resolve($language);
    }
}
