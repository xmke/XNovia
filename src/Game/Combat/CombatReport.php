<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Combat;

use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Format;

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

        $html = '';
        foreach ($this->result->rounds as $round) {
            $html .= $this->side($this->attackerHeading, $this->result->attackerTechnology, $round->attackerUnits);
            $html .= $this->side($this->defenderHeading, $this->result->defenderTechnology, $round->defenderUnits);
            if (!$round->isFinal()) {
                $html .= '<br /><center>'
                    . sprintf($lang['sys_attack_attack_wave'], Format::number($round->attackerFire->shots), Format::number(floor($round->attackerFire->damage)), Format::number(floor($round->attackerFire->absorbed)))
                    . '<br />'
                    . sprintf($lang['sys_attack_defend_wave'], Format::number($round->defenderFire->shots), Format::number(floor($round->defenderFire->damage)), Format::number(floor($round->defenderFire->absorbed)))
                    . '</center>';
            }
        }
        if ($this->result->repairedDefenses !== []) {
            $html .= '<br />' . sprintf($lang['sys_defense_repaired'], Format::number(array_sum($this->result->repairedDefenses))) . '<br />';
        }
        return $html;
    }

    /** @param array<int, int> $units type => count */
    private function side(string $heading, CombatTechnology $tech, array $units): string
    {
        global $lang;

        $technologies = sprintf($lang['sys_attack_techologies'], $tech->weapons * 10, $tech->shielding * 10, $tech->armour * 10);
        $html = '<table border=1 width=100%><tr><th><br /><center>' . $heading . '<br />' . $technologies . '<table border=1>';
        $units = array_filter($units);
        if ($units === []) {
            $html .= '<br />' . $lang['sys_destroyed'];
        } else {
            $prices = GameData::prices();
            $combat = GameData::combat();
            $rows = ['sys_ship_type' => '', 'sys_ship_count' => '', 'sys_ship_weapon' => '', 'sys_ship_shield' => '', 'sys_ship_armour' => ''];
            foreach ($units as $type => $count) {
                $rows['sys_ship_type'] .= '<th>' . ($lang['tech_rc'][$type] ?? $lang['tech'][$type] ?? $type) . '</th>';
                $rows['sys_ship_count'] .= '<th>' . Format::number($count) . '</th>';
                $rows['sys_ship_weapon'] .= '<th>' . Format::number(round($combat[$type][Element::ID_COMBAT_FIREPOWER] * $tech->attackFactor())) . '</th>';
                $rows['sys_ship_shield'] .= '<th>' . Format::number(round($combat[$type][Element::ID_COMBAT_SHIELDS] * $tech->shieldFactor())) . '</th>';
                $rows['sys_ship_armour'] .= '<th>' . Format::number(round(($prices[$type][Element::RESOURCE_METAL] + $prices[$type][Element::RESOURCE_CRYSTAL]) / 10 * $tech->hullFactor())) . '</th>';
            }
            foreach ($rows as $label => $cells) {
                $html .= '<tr><th>' . $lang[$label] . '</th>' . $cells . '</tr>';
            }
        }
        return $html . '</table></center></th></tr></table>';
    }
}
