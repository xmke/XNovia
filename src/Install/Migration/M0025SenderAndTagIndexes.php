<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

/**
 * Admin\UserDeletion deletes the messages a player sent (message_sender), which read the whole
 * messages table and locked every row of it, up to 20 times per PlayerCleanup run. The alliance
 * page finds an alliance by tag within a universe. (universe_id) on alliance and
 * (universe_id, stat_type, stat_code) on statpoints are leading prefixes of other indexes.
 */
final class M0025SenderAndTagIndexes extends IndexMigration
{
    protected const array ADD = [
        'messages' => ['message_sender' => 'message_sender'],
        'alliance' => ['alliance_tag' => 'universe_id, ally_tag'],
    ];

    protected const array DROP = [
        'alliance' => ['alliance_universe'],
        'statpoints' => ['stat_universe'],
    ];

    public function id(): string
    {
        return '0025_sender_and_tag_indexes';
    }

    public function description(): string
    {
        return 'Performance: messages.message_sender, alliance tag lookup; drop prefix indexes (alliance, statpoints)';
    }
}
