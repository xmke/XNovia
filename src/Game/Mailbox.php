<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;

/**
 * Messages sent by the game and the players.
 */
final class Mailbox
{
    /**
     * Store a message and update the recipient's unread counters.
     * $Sender is a player id, or 0/empty for system messages.
     */
    public static function send($Owner, $Sender, $Time, $Type, $From, $Subject, $Message): void
    {
        global $messfields;

        $type = (int) $Type;
        if (!isset($messfields[$type])) {
            $type = 0;
        }
        $time = (int) $Time > 0 ? (int) $Time : time();
        Database::query(
            'INSERT INTO {{table}} SET universe_id = {{universe}}, message_owner = ?, message_sender = ?, message_time = ?, message_type = ?, message_from = ?, message_subject = ?, message_text = ?',
            'messages', [(int) $Owner, (int) $Sender, $time, $type, (string) $From, (string) $Subject, (string) $Message]
        );
        $counter = Database::identifier($messfields[$type]);
        $total = Database::identifier($messfields[100]);
        // The counter of the type is in users_mnl, the total (new_message) in users: one statement.
        Database::query(
            "UPDATE {{table}}users AS u JOIN {{table}}users_mnl AS um ON um.player_id = u.id
             SET {$counter} = {$counter} + 1, {$total} = {$total} + 1 WHERE u.universe_id = {{universe}} AND u.id = ?",
            '', [(int) $Owner]
        );
    }
}
