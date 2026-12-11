<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Game\Planet\ResourceUpdate;

/**
 * Resources of the current planet as JSON, read every 30 seconds by scripts/resources.js
 * to refresh the resource bar (the script estimates the gains in between).
 */
final class ResourcesJsonController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow;

        ResourceUpdate::update($user, $planetrow, time());

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'planet' => (int) $planetrow['id'],
            'resources' => ResourceUpdate::rates($planetrow),
            'energy' => ['available' => (float) $planetrow['energy_max'] + (float) $planetrow['energy_used'], 'max' => (float) $planetrow['energy_max']],
        ], JSON_THROW_ON_ERROR);
        exit;
    }
}
