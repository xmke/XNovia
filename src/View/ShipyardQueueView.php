<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Shipyard;

/**
 * Production queue of the shipyard and defense pages: one row per order (unit, units left,
 * next unit in, finished at) and the total. Rendered on the server, then kept up to date every
 * second by the script of the template.
 */
final class ShipyardQueueView
{
    public static function render(Shipyard $shipyard, array $planet, array $lang, int $width = 530): string
    {
        global $MustacheEngine;

        $items = [];
        foreach ($shipyard->getQueue() as $item) {
            $items[] = [
                'id' => (int) $item['ship_id'],
                'label' => (string) ($lang['tech'][$item['ship_id']] ?? $item['ship_id']),
                'qty' => (int) $item['qty'],
                'speed' => (float) $shipyard->getBuildTime($item['ship_id'], 1),
            ];
        }
        if ($items === []) {
            return '';
        }
        $now = time();
        $elapsed = max(0, $now - (int) $planet['b_hangar']);
        $state = self::rows($items, $elapsed);
        $rows = [];
        foreach ($state['rows'] as $position => $row) {
            $rows[] = [
                'position' => $position + 1,
                'label' => $row['label'],
                'left' => Format::number($row['left']),
                'next' => $row['next'] === null ? '-' : Format::duration((int) ceil($row['next'])),
                'end' => date('j/m H:i:s', $now + (int) ceil($row['end'])),
            ];
        }

        return $MustacheEngine->render(Template::get('buildings_script'), [
            'rows' => $rows,
            'queue_width' => $width,
            'total' => Format::duration((int) ceil($state['total'])),
            'total_end' => date('j/m H:i:s', $now + (int) ceil($state['total'])),
            // Escaped for the script block of the template.
            'data' => json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
            'elapsed' => $elapsed,
            'completed_json' => json_encode((string) ($lang['completed'] ?? 'Completed'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        ] + $lang + [
            'shipyard_queue' => 'Current production', 'queue_unit' => 'Unit', 'queue_left' => 'Left',
            'queue_next' => 'Next unit in', 'queue_end' => 'Finished at', 'queue_total' => 'Whole queue',
        ]);
    }

    /**
     * State of the queue $elapsed seconds after the start of the first order.
     *
     * @param list<array{label: string, qty: int, speed: float}> $items
     * @return array{rows: list<array{label: string, left: int, next: ?float, end: float}>, total: float}
     */
    public static function rows(array $items, float $elapsed): array
    {
        $rows = [];
        $spent = $elapsed;
        $end = 0.0;
        $started = false;
        foreach ($items as $item) {
            $qty = $item['qty'];
            $speed = max(0.0, $item['speed']);
            if (!$started && $spent >= $qty * $speed) {
                // Finished since the last update of the planet.
                $spent -= $qty * $speed;
                continue;
            }
            if (!$started) {
                $built = $speed > 0 ? (int) floor($spent / $speed) : $qty;
                $left = $qty - $built;
                $next = $speed - ($spent - $built * $speed);
                $end += $left * $speed - ($speed - $next);
                $started = true;
            } else {
                $left = $qty;
                $next = null;
                $end += $qty * $speed;
            }
            $rows[] = ['label' => $item['label'], 'left' => $left, 'next' => $next, 'end' => $end];
        }
        return ['rows' => $rows, 'total' => $end];
    }
}
