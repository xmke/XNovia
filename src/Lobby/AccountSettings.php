<?php

declare(strict_types=1);

namespace Xmke\Xnova\Lobby;

use Xmke\Xnova\Admin\UserDeletion;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;

/**
 * Changes of a lobby account: language, email, password, deletion.
 */
final class AccountSettings
{
    /** The language follows the account in the lobby and in every universe. */
    public static function setLanguage(int $accountId, string $language): void
    {
        Database::query('UPDATE {{table}} SET lang = ? WHERE id = ?', 'accounts', [$language, $accountId]);
        // Players of every universe of the account.
        Database::query('UPDATE {{table}} SET lang = ? WHERE account_id = ? AND universe_id > 0', 'users', [$language, $accountId]);
    }

    /** A new address must be verified again (password resets go to verified addresses only). */
    public static function setEmail(int $accountId, string $email): void
    {
        Database::query(
            'UPDATE {{table}} SET verified_email = CASE WHEN BINARY email = BINARY ? THEN verified_email ELSE NULL END, email = ? WHERE id = ?',
            'accounts', [$email, $email, $accountId]
        );
    }

    /** New password: other sessions and remember-me cookies stop working; this session goes on. */
    public static function setPassword(int $accountId, #[\SensitiveParameter] string $password): void
    {
        $hash = Authentication::hash($password);
        Database::query('UPDATE {{table}} SET password = ? WHERE id = ?', 'accounts', [$hash, $accountId]);
        Database::query("DELETE FROM {{table}} WHERE account_id = ? AND purpose = 'remember'", 'auth_tokens', [$accountId]);
        $_SESSION['password_version'] = hash('sha256', $hash);
    }

    /** Delete the account and its player in every universe. */
    public static function delete(int $accountId): void
    {
        foreach (Account::players($accountId) as $universe => $player) {
            Universe::within($universe, static fn (): bool => UserDeletion::delete((int) $player['id']));
        }
        Database::query('DELETE FROM {{table}} WHERE account_id = ?', 'auth_tokens', [$accountId]);
        Database::query('DELETE FROM {{table}} WHERE id = ?', 'accounts', [$accountId]);
    }

    public static function emailTaken(string $email, int $exceptAccount = 0): bool
    {
        return Database::fetchColumn(
            'SELECT 1 FROM {{table}} WHERE (email = ? OR verified_email = ?) AND id <> ? LIMIT 1',
            'accounts', [$email, $email, $exceptAccount]
        ) !== null;
    }
}
