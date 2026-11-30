<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Fleet\Mission;

/**
 * Processes a fleet whose arrival, holding or return time has come. Called
 * inside a transaction with the fleet row locked (SELECT ... FOR UPDATE).
 */
interface FleetMission
{
    public function process(array $FleetRow): void;
}
