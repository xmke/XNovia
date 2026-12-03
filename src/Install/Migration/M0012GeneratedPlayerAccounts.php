<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install\Migration;

use PDO;
use Xmke\Xnova\Admin\RandomPlayerGenerator;
use Xmke\Xnova\Common\Authentication;

/**
 * Players made by the random player generator after the lobby (migration 0004) had no account,
 * hence no e-mail address. Each player without an account gets one, as the generator now does:
 * a random address at generated.invalid (never receives mail) and a password nobody knows (the
 * account cannot sign in). The account takes the player name, or "<name>-<player id>" when an
 * account already has that name (account names are unique across the universes).
 */
final class M0012GeneratedPlayerAccounts implements Migration
{
    public function id(): string
    {
        return '0012_generated_player_accounts';
    }

    public function description(): string
    {
        return 'Accounts with a random e-mail address for the generated players that have none';
    }

    public function up(PDO $connection, string $prefix): void
    {
        $players = $connection->query(
            "SELECT id, username, register_time, onlinetime FROM `{$prefix}users` WHERE account_id IS NULL AND universe_id > 0 ORDER BY id"
        )->fetchAll(PDO::FETCH_ASSOC);
        if ($players === []) {
            return;
        }

        $password = Authentication::hash(bin2hex(random_bytes(32)));
        $taken = $connection->prepare("SELECT 1 FROM `{$prefix}accounts` WHERE username = ? LIMIT 1");
        $insert = $connection->prepare(
            "INSERT INTO `{$prefix}accounts` (username, password, email, register_time, last_login, last_ip) VALUES (?, ?, ?, ?, ?, '127.0.0.1')"
        );
        $link = $connection->prepare("UPDATE `{$prefix}users` SET account_id = ? WHERE id = ? AND account_id IS NULL");

        $connection->beginTransaction();
        try {
            foreach ($players as $player) {
                $name = mb_substr((string) $player['username'], 0, 64);
                $taken->execute([$name]);
                if ($taken->fetchColumn() !== false) {
                    $suffix = '-' . $player['id'];
                    $name = mb_substr((string) $player['username'], 0, 64 - strlen($suffix)) . $suffix;
                }
                $taken->closeCursor();
                $insert->execute([$name, $password, RandomPlayerGenerator::randomEmail((string) $player['username']), (int) $player['register_time'], (int) $player['onlinetime']]);
                $link->execute([(int) $connection->lastInsertId(), (int) $player['id']]);
            }
            $connection->commit();
        } catch (\Throwable $error) {
            $connection->rollBack();
            throw $error;
        }
    }
}
