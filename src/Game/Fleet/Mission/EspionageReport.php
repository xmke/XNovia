<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;

/**
 * Sections of an espionage report.
 */
final class EspionageReport
{
    public static function section( $TargetPlanet, $Mode, $TitleString ) {
        global $lang, $resource;

        if ($Mode == 0) {
            $String = Template::render('spy_report_resources', [
                'title' => $TitleString,
                'name' => $TargetPlanet['name'],
                'galaxy' => $TargetPlanet['galaxy'],
                'system' => $TargetPlanet['system'],
                'planet' => $TargetPlanet['planet'],
                'date' => gmdate("d-m-Y H:i:s", time() + 2 * 60 * 60),
                'metal' => Format::number($TargetPlanet['metal']),
                'crystal' => Format::number($TargetPlanet['crystal']),
                'deuterium' => Format::number($TargetPlanet['deuterium']),
                'energy' => Format::number($TargetPlanet['energy_max']),
            ] + array_intersect_key($lang, array_flip(['Metal', 'Crystal', 'Deuterium', 'Energy'])));
            // The resources section lists no unit.
            return ['String' => $String, 'Count' => 0];
        }

        // Ranges of element ids listed by the section, each one starting new rows.
        $ranges = match ((int) $Mode) {
            1 => [[200, 299]],
            2 => [[400, 499], [500, 599]],
            3 => [[1, 99]],
            4 => [[100, 199]],
            default => [],
        };
        $Count = 0;
        $rows = [];
        foreach ($ranges as [$from, $to]) {
            $cells = [];
            for ($Item = $from; $Item <= $to; $Item++) {
                if (isset($resource[$Item]) && ($TargetPlanet[$resource[$Item]] ?? 0) > 0) {
                    $cells[] = ['name' => $lang['tech'][$Item], 'count' => $TargetPlanet[$resource[$Item]]];
                    $Count += $TargetPlanet[$resource[$Item]];
                }
            }
            foreach (array_chunk($cells, SPY_REPORT_ROW) as $chunk) {
                // A spacer after each cell but the last one of a full row.
                foreach ($chunk as $index => &$cell) {
                    $cell['spacer'] = $index < SPY_REPORT_ROW - 1;
                }
                unset($cell);
                $rows[] = ['cells' => $chunk, 'pads' => array_fill(0, SPY_REPORT_ROW - count($chunk), true)];
            }
        }
        $String = Template::render('spy_report_units', [
            'colspan' => (2 * SPY_REPORT_ROW) + (SPY_REPORT_ROW - 1),
            'title' => $TitleString,
            'rows' => $rows,
        ]);

        return ['String' => $String, 'Count' => $Count];
    }
}
