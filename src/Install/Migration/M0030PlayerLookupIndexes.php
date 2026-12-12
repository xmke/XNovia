<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/** Player lookups and recent activity. InnoDB appends the primary key for ties. */
final class M0030PlayerLookupIndexes extends IndexMigration
{
    protected const array ADD = [
        'users' => ['user_address' => 'universe_id, user_lastip, username'],
        'planets' => ['planet_activity' => 'universe_id, last_update'],
        'tickets' => ['ticket_player_updated' => 'universe_id, user_id, updated_at'],
        'staff_log' => ['staff_log_target_time' => 'universe_id, target_type, target_id, created_at'],
        'banned' => ['ban_player_time' => 'universe_id, who2, time'],
    ];

    protected const array DROP = [
        'tickets' => ['ticket_player'],
        'staff_log' => ['staff_log_target'],
    ];

    public function id(): string
    {
        return '0030_player_lookup_indexes';
    }

    public function description(): string
    {
        return 'Indexes for IP searches, active planets, player tickets, staff history and bans';
    }
}
