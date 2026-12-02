<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * Players of a lobby account across universes (Lobby\Account::players(), on every lobby page, and
 * the player count of Administration -> Accounts) filter on account_id alone: the existing
 * (universe_id, account_id) index cannot serve that lookup, which read the whole users table.
 */
final class M0007AccountPlayersIndex extends IndexMigration
{
    protected const array ADD = [
        'users' => ['user_account' => 'account_id'],
    ];

    public function id(): string
    {
        return '0007_account_players_index';
    }

    public function description(): string
    {
        return 'Performance: index of the players of an account (users.account_id)';
    }
}
