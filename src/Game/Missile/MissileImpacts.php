<?php

// Legacy game code moved from includes/missile_impacts.php: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Missile;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;

/** Interplanetary missiles reaching their target: defenses destroyed, points and report. */
final class MissileImpacts
{
    /** @param list<int|string> $ids missile_attacks rows due (from DueEvents::find()) */
    public static function process(array $ids, int $dueAt): void
    {
        global $lang;
        foreach ($ids as $id) {
            Database::transaction(static function () use ($id, $dueAt, $lang): void {
                $missile = Database::fetch(
                    'SELECT id, galaxy, `system`, planet, owner, target_id, missile_count, primary_target
                     FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND impact_time <= ? FOR UPDATE',
                    'missile_attacks', [$id, $dueAt]
                );
                if ($missile === null) {
                    return;
                }

                $fields = [
                    'missile_launcher', 'small_laser', 'big_laser', 'gauss_cannon', 'ion_cannon', 'plasma_cannon',
                    'small_protection_shield', 'big_protection_shield', 'interplanetary_missile', 'interceptor_missile',
                ];
                $columns = implode(', ', $fields);
                $target = Database::fetch(
                    "SELECT p.id, name, {$columns} FROM " . \Xmke\Xnova\Game\Planet\PlanetUnits::JOIN_DEFENSE . "
                     WHERE p.universe_id = {{universe}} AND id_owner = ? AND galaxy = ? AND `system` = ? AND planet = ? AND planet_type = 1 AND destroyed = 0
                     ORDER BY p.id LIMIT 1 FOR UPDATE",
                    '', [$missile['target_id'], $missile['galaxy'], $missile['system'], $missile['planet']]
                );
                if ($target !== null && (int) $missile['missile_count'] > 0) {
                    // Defender and attacker technologies in one round trip.
                    $techs = array_column(Database::fetchAll(
                        'SELECT uid, defence_tech, military_tech FROM {{table}} WHERE universe_id = {{universe}} AND uid IN (?, ?)',
                        'users_tech', [$missile['target_id'], $missile['owner']]
                    ), null, 'uid');
                    $defender = $techs[$missile['target_id']] ?? null;
                    $attacker = $techs[$missile['owner']] ?? null;
                    $defences = array_map(static fn($field) => (int) $target[$field], $fields);
                    $primary = (int) $missile['primary_target'];
                    $impact = MissileAttack::resolve(
                        (int) ($defender['defence_tech'] ?? 0), (int) ($attacker['military_tech'] ?? 0),
                        (int) $missile['missile_count'], $defences, $primary >= 0 && $primary <= 7 ? $primary : 0
                    );
                    $assignments = [];
                    $remaining = [];
                    foreach ($fields as $index => $field) {
                        $assignments[] = "`{$field}` = ?";
                        // MySQL interprets an integer bound to an ENUM as its ordinal.
                        $remaining[] = (string) (int) $impact['remaining'][$index];
                    }
                    // Planet of the universe read and locked above.
                    Database::query('UPDATE {{table}} SET ' . implode(', ', $assignments) . ' WHERE planet_id = ?', 'planets_defense', [...$remaining, $target['id']]);
                    $elements = array_flip(\Xmke\Xnova\Game\GameData::columns());
                    $before = $after = [];
                    foreach ($fields as $index => $field) {
                        $before[$elements[$field]] = $defences[$index];
                        $after[$elements[$field]] = (int) $impact['remaining'][$index];
                    }
                    (new \Xmke\Xnova\Game\Score\ScoreChange())->losses($before, $after)->apply((int) $missile['target_id']);
                    $destroyed = array_sum(array_slice($impact['destroyed'], 0, 9));
                    $report = Language::format($lang['missile_attack_report'], [
                        'missiles' => (int) ($missile['missile_count']),
                        'planet' => htmlspecialchars($target['name'] ?? ''),
                        'intercepted' => (int) ($impact['destroyed'][9]),
                        'destroyed' => (int) ($destroyed),
                    ]);
                    Database::query(
                        "INSERT INTO {{table}} (universe_id, message_owner, message_sender, message_time, message_type, message_from, message_subject, message_text)
                         VALUES ({{universe}}, ?, 0, ?, 0, 'QG', 'Attaque de MIP', ?)",
                        'messages', [$missile['target_id'], time(), $report]
                    );
                    Database::query('UPDATE {{table}} SET new_message = new_message + 1 WHERE universe_id = {{universe}} AND id = ?', 'users', [$missile['target_id']]);
                }
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', 'missile_attacks', [$id]);
            });
        }
    }
}
