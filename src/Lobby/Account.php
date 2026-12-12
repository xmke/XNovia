<?php

declare(strict_types=1);

namespace Xmke\Xnova\Lobby;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Core\Database;

/**
 * Account signed in on the lobby (session or remember-me cookie). An account plays one
 * player (users row) in each universe it joined.
 */
final class Account
{
    /** @var array<string, mixed>|null */
    private static ?array $current = null;

    /** @return array<string, mixed>|null */
    public static function current(): ?array
    {
        return self::$current;
    }

    public static function id(): int
    {
        return (int) (self::$current['id'] ?? 0);
    }

    public static function isLobbyAdmin(): bool
    {
        return (int) (self::$current['lobby_admin'] ?? 0) === 1;
    }

    /** @param array<string, mixed>|null $account */
    public static function set(?array $account): void
    {
        self::$current = $account;
    }

    /**
     * Account of the session, or of a valid remember-me cookie (which starts a session).
     *
     * @return array<string, mixed>|null
     */
    public static function fromSession(): ?array
    {
        $account = null;
        if (isset($_SESSION['account_id'], $_SESSION['password_version'])) {
            $account = Database::fetch('SELECT id, username, password, email, verified_email, lang, banned, banned_until, lobby_admin
                 FROM {{table}} WHERE id = ?', 'accounts', [$_SESSION['account_id']]);
            if ($account === null || !hash_equals(hash('sha256', $account['password']), (string) $_SESSION['password_version'])) {
                $account = null;
                unset($_SESSION['account_id'], $_SESSION['password_version'], $_SESSION['universe_id'], $_SESSION['csrf_token']);
            }
        } else {
            $token = $_COOKIE[Authentication::REMEMBER_COOKIE] ?? null;
            if (Authentication::validToken($token)) {
                $account = Database::fetch(
                    "SELECT a.id, a.username, a.password, a.email, a.verified_email, a.lang, a.banned, a.banned_until,
                         a.lobby_admin
                         FROM {{table}}auth_tokens AS t JOIN {{table}}accounts AS a ON a.id = t.account_id
                     WHERE t.purpose = 'remember' AND t.token_hash = ? AND t.expires_at > ?
                     AND t.password_version = SHA2(a.password, 256)",
                    '', [hash('sha256', $token), time()]
                );
                if ($account !== null) {
                    Authentication::startSession($account);
                }
            }
        }
        if ($account !== null && (int) $account['banned'] === 1 && (int) $account['banned_until'] > 0 && (int) $account['banned_until'] <= time()) {
            Database::query("UPDATE {{table}} SET banned = 0, banned_until = 0, ban_reason = '' WHERE id = ?", 'accounts', [$account['id']]);
            $account['banned'] = 0;
        }
        return $account;
    }

    /** Whether the account is banned from the lobby (every universe). */
    public static function isBanned(array $account): bool
    {
        return (int) $account['banned'] === 1;
    }

    /**
     * Players of the account by universe id.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function players(int $accountId): array
    {
        $players = [];
        $rows = Database::fetchAll(
            'SELECT universe_id, id, username, authlevel, banned, banned_until, new_message, delete_account, vacation_mode
             FROM {{table}} WHERE account_id = ?',
            'users', [$accountId]
        );
        foreach ($rows as $row) {
            $players[(int) $row['universe_id']] = $row;
        }
        return $players;
    }
}
