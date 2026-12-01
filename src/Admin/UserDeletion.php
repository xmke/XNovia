<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Admin\UserDeletion;

/**
 * Deletion of a player and everything they own.
 */
final class UserDeletion
{
    public static function delete($UserID, ?int $actorId = null): bool
    {
        return Database::transaction(static function () use ($UserID, $actorId): bool {
            $role = null;
            if ($actorId !== null) {
                $actor = Database::fetch('SELECT authlevel FROM {{table}} WHERE id = ? FOR UPDATE', 'users', [$actorId]);
                $role = (int) ($actor['authlevel'] ?? LEVEL_PLAYER);
                if ($role < LEVEL_OPERATOR || $actorId == $UserID) {
                    return false;
                }
            }
            $TheUser = Database::fetch('SELECT ally_id, authlevel FROM {{table}} WHERE id = ? FOR UPDATE', 'users', [$UserID]);
            if ($TheUser === null || ($role !== null && $role <= (int) $TheUser['authlevel'])) {
                return false;
            }
            $TheAlly = $TheUser['ally_id'] == 0 ? null : Database::fetch('SELECT id, ally_members FROM {{table}} WHERE `id` = ? FOR UPDATE;', 'alliance', [$TheUser['ally_id']]);
            if ($TheAlly !== null) {
                $TheAlly['ally_members'] -= 1;
                if ( $TheAlly['ally_members'] > 0 ) {
                    Database::query('UPDATE {{table}} SET `ally_members` = ? WHERE `id` = ?;', 'alliance', [$TheAlly['ally_members'], $TheAlly['id']]);
                } else {
                    Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'alliance', [$TheAlly['id']]);
                    Database::query('DELETE FROM {{table}} WHERE `stat_type` = \'2\' AND `id_owner` = ?;', 'statpoints', [$TheAlly['id']]);
                }
            }
            Database::query('DELETE FROM {{table}} WHERE `stat_type` = \'1\' AND `id_owner` = ?;', 'statpoints', [$UserID]);

            $ThePlanets = Database::query('SELECT id, `galaxy`, `system`, planet, planet_type FROM {{table}} WHERE `id_owner` = ?;', 'planets', [$UserID]);
            while ( $OnePlanet = $ThePlanets->fetch(PDO::FETCH_ASSOC) ) {
                if ( $OnePlanet['planet_type'] == 1 ) {
                    Database::query('DELETE FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'galaxy', [$OnePlanet['galaxy'], $OnePlanet['system'], $OnePlanet['planet']]);
                } elseif ( $OnePlanet['planet_type'] == 3 ) {
                    Database::query('DELETE FROM {{table}} WHERE `galaxy` = ? AND `system` = ? AND `planet` = ?;', 'moons', [$OnePlanet['galaxy'], $OnePlanet['system'], $OnePlanet['planet']]);
                }
                Database::query('DELETE FROM {{table}} WHERE `id` = ?;', 'planets', [$OnePlanet['id']]);
            }
            Database::query('DELETE FROM {{table}} WHERE `message_sender` = ?;', 'messages', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `message_owner` = ?;', 'messages', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `owner` = ?;', 'notes', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `fleet_owner` = ?;', 'fleets', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `id_owner1` = ?;', 'combat_reports', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `id_owner2` = ?;', 'combat_reports', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `sender` = ?;', 'buddy', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `owner` = ?;', 'buddy', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE `user` = ?;', 'announcements', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE user_id = ?', 'auth_tokens', [$UserID]);
            Database::query('DELETE FROM {{table}} WHERE id = ?', 'users', [$UserID]);

            return true;
        });
    }

    public static function handleRequest(array $actor): void
    {
        if (($_GET['cmd'] ?? '') === 'dele') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (!isset($_POST['delete_user'])) {
            return;
        }
        Csrf::requirePost();
        $target = filter_var($_POST['delete_user'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$target || !UserDeletion::delete($target, (int) $actor['id'])) {
            http_response_code(403);
            exit;
        }
        header('Location: index.php?page=admin/userlist', true, 303);
        exit;
    }
}
