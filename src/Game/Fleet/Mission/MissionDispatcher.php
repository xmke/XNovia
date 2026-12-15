<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Core\Database;

/** Routes a due fleet to the handler of its mission. */
final class MissionDispatcher
{
    public const ATTACK = 1;
    public const GROUP_ATTACK = 2;
    public const TRANSPORT = 3;
    public const DEPLOY = 4;
    public const HOLD = 5;
    public const ESPIONAGE = 6;
    public const COLONIZATION = 7;
    public const RECYCLING = 8;
    public const MOON_DESTRUCTION = 9;
    public const INTERCEPT = \Xmke\Xnova\Game\Market\Interception::MISSION;
    public const MARKET_CONVOY = \Xmke\Xnova\Game\Market\Convoys::MISSION;
    public const EXPEDITION = 15;

    /** @var array<int, class-string<FleetMission>> */
    private const HANDLERS = [
        self::ATTACK => AttackMission::class,
        // Group combat is not simulated: every fleet of the group fights on its own
        // instead of being deleted with its ships.
        self::GROUP_ATTACK => AttackMission::class,
        self::TRANSPORT => TransportMission::class,
        self::DEPLOY => TransportMission::class,
        self::HOLD => TransportMission::class,
        self::ESPIONAGE => EspionageMission::class,
        self::COLONIZATION => ColonizationMission::class,
        self::RECYCLING => RecyclingMission::class,
        self::MOON_DESTRUCTION => MoonDestructionMission::class,
        self::INTERCEPT => InterceptMission::class,
        self::MARKET_CONVOY => ConvoyMission::class,
        self::EXPEDITION => ExpeditionMission::class,
    ];

    /** @var array<class-string<FleetMission>, FleetMission> */
    private array $instances = [];

    public function dispatch(array $fleet): void
    {
        $handler = self::HANDLERS[(int) $fleet['fleet_mission']] ?? null;
        if ($handler === null) {
            // Unknown mission: nothing can process it.
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$fleet['fleet_id']]);
            return;
        }
        ($this->instances[$handler] ??= new $handler())->process($fleet);
    }

    /** Process every fleet event that is due, oldest first (100 per request). */
    /** @param list<int> $pending ids of the due fleets (see \Xmke\Xnova\Game\DueEvents) */
    public function processDueFleets(int $now, array $pending): void
    {
        foreach ($pending as $id) {
            Database::transaction(function () use ($id, $now): void {
                $fleet = Database::fetch('SELECT fleet_id, fleet_mission, fleet_amount, fleet_array, fleet_start_time, fleet_end_time,
                     fleet_start_galaxy, fleet_start_system, fleet_start_planet, fleet_end_galaxy, fleet_end_system,
                     fleet_end_planet, fleet_mess, fleet_owner, fleet_start_type, fleet_end_type, fleet_end_stay,
                     fleet_resource_metal, fleet_resource_crystal, fleet_resource_deuterium, fleet_dismantle
                     FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id = ? FOR UPDATE', 'fleets', [$id]);
                if ($fleet === null) {
                    return;
                }
                $due = (int) $fleet['fleet_mess'] !== 0 ? $fleet['fleet_end_time']
                    : ((int) $fleet['fleet_mission'] === self::EXPEDITION ? $fleet['fleet_end_stay'] : $fleet['fleet_start_time']);
                if ($due <= $now) {
                    $this->dispatch($fleet);
                }
            });
        }
    }
}
