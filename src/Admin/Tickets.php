<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Mailbox;

/**
 * Support tickets and reports of the players: open (a player writes), answered (the staff
 * answered, the player is told by message), closed.
 */
final class Tickets
{
    public const CATEGORIES = ['bug', 'report', 'question', 'account', 'other'];
    public const STATUSES = ['open', 'answered', 'closed'];

    public static function open(array $player, string $category, string $subject, string $body, int $reportedId): int
    {
        $now = time();
        return Database::transaction(static function () use ($player, $category, $subject, $body, $reportedId, $now): int {
            Database::query(
                'INSERT INTO {{table}} (universe_id, user_id, category, subject, reported_user_id, status, created_at, updated_at) VALUES ({{universe}}, ?, ?, ?, ?, ?, ?, ?)',
                'tickets', [(int) $player['id'], $category, $subject, $reportedId, 'open', $now, $now]
            );
            $id = Database::lastInsertId();
            self::addMessage($id, $player, false, $body, $now);
            return $id;
        });
    }

    /** Message of the player or of the staff; the ticket becomes open or answered. */
    public static function reply(int $ticketId, array $author, bool $fromStaff, string $body): void
    {
        $now = time();
        self::addMessage($ticketId, $author, $fromStaff, $body, $now);
        Database::query('UPDATE {{table}} SET status = ?, updated_at = ? WHERE universe_id = {{universe}} AND id = ?', 'tickets', [$fromStaff ? 'answered' : 'open', $now, $ticketId]);
        if ($fromStaff) {
            $ticket = Database::fetch('SELECT user_id, subject FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'tickets', [$ticketId]);
            if ($ticket !== null) {
                self::notify((int) $ticket['user_id'], $ticketId, (string) $ticket['subject']);
            }
        }
    }

    public static function setStatus(int $ticketId, string $status): void
    {
        if (in_array($status, self::STATUSES, true)) {
            Database::query('UPDATE {{table}} SET status = ?, updated_at = ? WHERE universe_id = {{universe}} AND id = ?', 'tickets', [$status, time(), $ticketId]);
        }
    }

    /** Tickets waiting for the staff. */
    public static function openCount(): int
    {
        return (int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}} WHERE universe_id = {{universe}} AND status = 'open'", 'tickets');
    }

    /** @return list<array<string, mixed>> */
    public static function messages(int $ticketId): array
    {
        return Database::fetchAll('SELECT author_id, author_name, body, created_at, from_staff
             FROM {{table}} WHERE universe_id = {{universe}} AND ticket_id = ? ORDER BY created_at, id', 'ticket_messages', [$ticketId]);
    }

    private static function addMessage(int $ticketId, array $author, bool $fromStaff, string $body, int $now): void
    {
        Database::query(
            'INSERT INTO {{table}} (universe_id, ticket_id, author_id, author_name, from_staff, body, created_at) VALUES ({{universe}}, ?, ?, ?, ?, ?, ?)',
            'ticket_messages', [$ticketId, (int) $author['id'], mb_substr((string) $author['username'], 0, 64), $fromStaff ? 1 : 0, $body, $now]
        );
    }

    /** Message to the player in the player's language: the staff answered the ticket. */
    private static function notify(int $userId, int $ticketId, string $subject): void
    {
        $language = Database::fetchColumn(
            "SELECT COALESCE(NULLIF(a.lang, ''), u.lang) FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
             WHERE u.universe_id = {{universe}} AND u.id = ?", '', [$userId]
        );
        $strings = Language::strings($language, ['support']);
        $link = \Xmke\Xnova\View\Template::render('support_ticket_link', ['id' => $ticketId, 'subject' => $subject]);
        Mailbox::send($userId, 0, time(), 97, (string) ($strings['support_notify_from'] ?? 'Support'), (string) ($strings['support_notify_subject'] ?? 'Support'),
            Language::format((string) ($strings['support_notify_text'] ?? '{link}'), ['link' => $link], Language::resolve($language)));
    }
}
