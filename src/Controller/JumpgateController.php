<?php

// Page code moved from jumpgate.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\JumpGate;
use Xmke\Xnova\Game\Planet\PlanetUnits;

final class JumpgateController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang, $resource, $reslist;

        Language::load('infos');
        Csrf::requirePost();

        $target = filter_var($_POST['jmpto'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $origin = (int) $planetrow['id'];
        $owner = (int) $user['id'];
        $ships = [];
        foreach ($reslist['fleet'] as $ship) {
            $value = $_POST['c' . $ship] ?? '';
            $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($count === false) {
                http_response_code(400);
                exit;
            }
            if ($count > 0) {
                $ships[$resource[$ship]] = $count;
            }
        }
        if (!$target || $target === $origin || !$ships) {
            Page::message($lang['gate_wait_data'], $lang['tech'][43]);
        }

        $result = Database::transaction(static function () use ($target, $origin, $owner, $ships): string {
            $fields = implode(', ', array_map(static fn($field) => "`{$field}`", array_keys($ships)));
            $gates = Database::query(
                "SELECT p.id, jump_gate, last_jump_time, {$fields} FROM " . PlanetUnits::JOIN_SHIPS . "
         WHERE p.universe_id = {{universe}} AND p.id IN (?, ?) AND id_owner = ? AND planet_type = 3 AND destroyed = 0 AND jump_gate > 0
         ORDER BY p.id FOR UPDATE",
                '', [$origin, $target, $owner]
            )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
            if (!isset($gates[$origin], $gates[$target])) {
                return 'gate_no_dest_g';
            }
            if (JumpGate::nextJumpWait($gates[$origin])['value'] > 0) {
                return 'gate_wait_star';
            }
            if (JumpGate::nextJumpWait($gates[$target])['value'] > 0) {
                return 'gate_wait_dest';
            }

            $source = [];
            $destination = [];
            foreach ($ships as $field => $count) {
                if ($count > $gates[$origin][$field]) {
                    return 'gate_wait_data';
                }
                $source[] = "`{$field}` = `{$field}` - ?";
                $destination[] = "`{$field}` = `{$field}` + ?";
            }
            $counts = array_values($ships);
            $now = time();
            foreach ([$origin => $source, $target => $destination] as $id => $changes) {
                Database::query(
                    'UPDATE ' . PlanetUnits::JOIN_SHIPS . ' SET ' . implode(', ', $changes) . ', last_jump_time = ? WHERE p.universe_id = {{universe}} AND p.id = ? AND id_owner = ?',
                    '', [...$counts, $now, $id, $owner]
                );
            }
            Database::query('UPDATE {{table}} SET current_planet = ? WHERE universe_id = {{universe}} AND id = ?', 'users', [$target, $owner]);
            return 'gate_jump_done';
        });
        Page::message($lang[$result], $lang['tech'][43]);
        
    }
}
