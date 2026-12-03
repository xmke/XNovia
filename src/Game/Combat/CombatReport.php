<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Template;

/**
 * HTML body of a combat report: one table per side and round, then the shots of the round.
 */
final readonly class CombatReport
{
    /**
     * @param string $attackerHeading already formatted "Attacker NAME (x:y:z)"
     * @param string $defenderHeading already formatted "Defender NAME (x:y:z)"
     */
    public function __construct(
        private BattleResult $result,
        private string $attackerHeading,
        private string $defenderHeading,
    ) {
    }

    public function rounds(): string
    {
        global $lang;

        $rounds = [];
        foreach ($this->result->rounds as $round) {
            $rounds[] = [
                'sides' => [
                    $this->side($this->attackerHeading, $this->result->attackerTechnology, $round->attackerUnits),
                    $this->side($this->defenderHeading, $this->result->defenderTechnology, $round->defenderUnits),
                ],
                'fire' => $round->isFinal() ? false : [
                    'attack' => sprintf($lang['sys_attack_attack_wave'], Format::number($round->attackerFire->shots), Format::number(floor($round->attackerFire->damage)), Format::number(floor($round->attackerFire->absorbed))),
                    'defend' => sprintf($lang['sys_attack_defend_wave'], Format::number($round->defenderFire->shots), Format::number(floor($round->defenderFire->damage)), Format::number(floor($round->defenderFire->absorbed))),
                ],
            ];
        }
        return Template::render('combat_report_rounds', [
            'rounds' => $rounds,
            'repaired' => $this->result->repairedDefenses === [] ? false
                : sprintf($lang['sys_defense_repaired'], Format::number(array_sum($this->result->repairedDefenses))),
            'sys_destroyed' => $lang['sys_destroyed'],
        ]);
    }

    /**
     * Summary of a combat report sent by message: link to the report, then the losses and
     * resources when $details is given (keys attacker_losses, defender_losses, debris_metal,
     * debris_crystal and, for a raid, gain_metal, gain_crystal, gain_deuterium).
     */
    public static function summary(string $rid, string $color, string $label, string $coordinates, ?array $details = null): string
    {
        global $lang;

        if ($details !== null) {
            $details['gain'] = isset($details['gain_metal']);
        }
        return Template::render('combat_report_summary', [
            'rid' => $rid,
            'color' => $color,
            'label' => $label,
            'coordinates' => $coordinates,
            'details' => $details ?? false,
        ] + array_intersect_key($lang, array_flip(['sys_perte_attaquant', 'sys_defender_losses', 'sys_gain', 'sys_debris', 'Metal', 'Crystal', 'Deuterium'])));
    }

    /** Colour of a result for the attacker (a: won, r: draw, w: lost). */
    public static function color(string $result, bool $defender = false): string
    {
        return match ($result) {
            'a' => $defender ? 'red' : 'green',
            'r' => 'orange',
            'w' => $defender ? 'green' : 'red',
            default => '',
        };
    }

    /** @param array<int, int> $units type => count */
    private function side(string $heading, CombatTechnology $tech, array $units): array
    {
        global $lang;

        $rows = [];
        $units = array_filter($units);
        if ($units !== []) {
            $prices = GameData::prices();
            $combat = GameData::combat();
            $cells = ['sys_ship_type' => [], 'sys_ship_count' => [], 'sys_ship_weapon' => [], 'sys_ship_shield' => [], 'sys_ship_armour' => []];
            foreach ($units as $type => $count) {
                $cells['sys_ship_type'][] = $lang['tech_rc'][$type] ?? $lang['tech'][$type] ?? $type;
                $cells['sys_ship_count'][] = Format::number($count);
                $cells['sys_ship_weapon'][] = Format::number(round($combat[$type][Element::ID_COMBAT_FIREPOWER] * $tech->attackFactor()));
                $cells['sys_ship_shield'][] = Format::number(round($combat[$type][Element::ID_COMBAT_SHIELDS] * $tech->shieldFactor()));
                $cells['sys_ship_armour'][] = Format::number(round(($prices[$type][Element::RESOURCE_METAL] + $prices[$type][Element::RESOURCE_CRYSTAL]) / 10 * $tech->hullFactor()));
            }
            foreach ($cells as $label => $values) {
                $rows[] = ['label' => $lang[$label], 'cells' => $values];
            }
        }
        return [
            'heading' => $heading,
            'technologies' => sprintf($lang['sys_attack_techologies'], $tech->weapons * 10, $tech->shielding * 10, $tech->armour * 10),
            'rows' => $rows,
        ];
    }
}
