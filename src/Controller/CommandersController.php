<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Fleet commanders page: recruitment, skill points, status of each admiral (Game\Fleet\FleetCommanders).
 */
final class CommandersController implements \Xmke\Xnova\Http\Controller
{
    /** Results shown after a form, as language keys cmd_result_<code>. */
    private const array RESULTS = ['recruited', 'trained', 'dismissed', 'max', 'funds', 'commander', 'points'];

    public function handle(): void
    {
        global $user, $planetrow, $lang;

        Language::load('commanders');
        $userId = (int) $user['id'];
        ResourceUpdate::update($user, $planetrow, time());
        FleetCommanders::refresh($userId);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $id = (int) filter_var($_POST['commander'] ?? 0, FILTER_VALIDATE_INT);
            $error = match ($_POST['action'] ?? '') {
                'recruit' => FleetCommanders::recruit($userId, (int) $planetrow['id'], time()),
                'train' => FleetCommanders::train($userId, $id, (string) ($_POST['skill'] ?? '')),
                'dismiss' => FleetCommanders::dismiss($userId, $id),
                default => null,
            };
            if ($error === null) {
                http_response_code(400);
                exit;
            }
            $done = ['recruit' => 'recruited', 'train' => 'trained', 'dismiss' => 'dismissed'][$_POST['action']];
            header('Location: ' . Kernel::url('commanders', ['result' => $error === '' ? $done : $error]), true, 303);
            exit;
        }

        $commanders = FleetCommanders::all($userId);
        $destinations = self::destinations($userId);
        $rows = [];
        foreach ($commanders as $commander) {
            $xp = (int) $commander['xp'];
            $level = FleetCommanders::level($xp);
            $next = $level < FleetCommanders::MAX_LEVEL ? FleetCommanders::xpFor($level + 1) : 0;
            $free = FleetCommanders::freePoints($commander);
            $skills = [];
            foreach (FleetCommanders::SKILLS as $skill) {
                $points = (int) $commander[$skill];
                $skills[] = [
                    'key' => $skill,
                    'label' => $lang['cmd_skill_' . $skill],
                    'points' => $points,
                    'max' => FleetCommanders::MAX_POINTS,
                    'bonus' => $points * FleetCommanders::BONUS_PER_POINT,
                    'can_train' => $free > 0 && $points < FleetCommanders::MAX_POINTS,
                ];
            }
            $rows[] = [
                'id' => (int) $commander['id'],
                'name' => $commander['name'],
                'level' => $level,
                'xp' => Format::number($xp),
                'next' => $next > 0 ? Format::number($next) : '-',
                'progress' => $next > 0 ? min(100, (int) round($xp * 100 / $next)) : 100,
                'battles' => (int) $commander['battles'],
                'free' => $free,
                'skills' => $skills,
                'status' => self::status($commander, $destinations),
                'is_idle' => $commander['status'] === 'idle',
            ];
        }

        $alive = count($commanders);
        $cost = FleetCommanders::recruitCost($alive);
        $result = in_array($_GET['result'] ?? '', self::RESULTS, true) ? $_GET['result'] : '';
        $page = Template::render('commanders', $lang + [
            'commanders' => $rows,
            'has_commanders' => $rows !== [],
            'alive' => $alive,
            'max' => FleetCommanders::MAX,
            'can_recruit' => $alive < FleetCommanders::MAX,
            'cost_metal' => Format::number($cost['metal']),
            'cost_crystal' => Format::number($cost['crystal']),
            'cost_deuterium' => Format::number($cost['deuterium']),
            'rules' => sprintf($lang['cmd_rules'], FleetCommanders::BONUS_PER_POINT, FleetCommanders::MAX_POINTS, FleetCommanders::MAX_LEVEL),
            'result' => $result === '' ? '' : $lang['cmd_result_' . $result],
            'result_ok' => in_array($result, ['recruited', 'trained', 'dismissed'], true),
        ]);
        Page::display($page, $lang['cmd_title']);
    }

    /**
     * Destination of the player's fleets in flight, by fleet id.
     *
     * @return array<int, string>
     */
    private static function destinations(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT fleet_id, fleet_end_galaxy, fleet_end_system, fleet_end_planet FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?',
            'fleets', [$userId]
        );
        $destinations = [];
        foreach ($rows as $row) {
            $destinations[(int) $row['fleet_id']] = "{$row['fleet_end_galaxy']}:{$row['fleet_end_system']}:{$row['fleet_end_planet']}";
        }
        return $destinations;
    }

    private static function status(array $commander, array $destinations): string
    {
        global $lang;

        return match ($commander['status']) {
            'assigned' => sprintf($lang['cmd_status_assigned'], $destinations[(int) $commander['fleet_id']] ?? '?'),
            'captured' => $lang['cmd_status_captured'],
            default => $lang['cmd_status_idle'],
        };
    }
}
