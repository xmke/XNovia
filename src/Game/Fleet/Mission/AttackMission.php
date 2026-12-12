<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Admin\CombatLog;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Combat\BattleEngine;
use Xmke\Xnova\Game\Combat\CombatReport;
use Xmke\Xnova\Game\Combat\CombatTechnology;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\FleetArray;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\FleetInsurance;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Planet\PlanetUnits;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Score\ScoreChange;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Attack a planet or moon; also used for each fleet of a group attack. The battle itself is shared
 * with the moon destruction (MoonDestructionMission).
 */
final class AttackMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        global $lang, $CombatCaps;
        $battle = null;
        if ($FleetRow['fleet_start_time'] > time()) {
            return;
        }
        if ($FleetRow['fleet_mess'] == 0) {
            if (!isset($CombatCaps[202]['sd'])) {
                Page::alert($lang['sys_no_vars'], $lang['sys_error'], 'red', 'plain');
            }
            $battle = self::fight($FleetRow);
            ['target' => $TargetPlanet, 'targetId' => $TargetUserID, 'attacker' => $CurrentUser, 'result' => $combatResult, 'outcome' => $FleetResult, 'debris' => $debris] = $battle;
            $CurrentUserID = $CurrentUser['id'];
            // Loot: half of each resource, as much as the cargo left can hold (metal, crystal then deuterium).
            $FleetStorage = $battle['storage'] - $FleetRow['fleet_resource_metal'] - $FleetRow['fleet_resource_crystal'] - $FleetRow['fleet_resource_deuterium'];
            $Mining = ['metal' => 0, 'crystal' => 0, 'deuterium_amount' => 0];
            if ($FleetResult == 'a' && $FleetStorage > 0) {
                foreach (['metal' => 3, 'crystal' => 2, 'deuterium_amount' => 1] as $key => $share) {
                    $Mining[$key] = min($TargetPlanet[$key === 'deuterium_amount' ? 'deuterium' : $key] / 2, $FleetStorage / $share);
                    $FleetStorage -= $Mining[$key];
                }
            }
            $Mining = array_map('round', $Mining);
            self::updateTarget($battle, $Mining);

            $DebrisField = [
                Language::format($lang['sys_attacker_lostunits'], ['losses' => Format::number($debris['attacker'])]),
                Language::format($lang['sys_defender_lostunits'], ['losses' => Format::number($debris['defender'])]),
                Language::format($lang['sys_gcdrunits'], [
                    'metal' => Format::number($debris['metal']),
                    'metalLabel' => $lang['Metal'],
                    'crystal' => Format::number($debris['crystal']),
                    'crystalLabel' => $lang['Crystal'],
                ]),
            ];
            // Moon formation.
            $MoonChance = $combatResult->moonChance();
            $UserChance = 0;
            $ChanceMoon = $GottenMoon = '';
            if ($debris['metal'] + $debris['crystal'] >= 100000) {
                $UserChance = mt_rand(1, 100);
                $ChanceMoon = Language::format($lang['sys_moonproba'], ['chance' => (int) $MoonChance]);
            }
            if (($UserChance > 0) and ($UserChance <= $MoonChance) and !self::targetHasMoon($FleetRow)) {
                $TargetPlanetName = PlanetFactory::createMoon($FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $TargetUserID, $FleetRow['fleet_start_time'], '', $MoonChance);
                $GottenMoon = Language::format($lang['sys_moonbuilt'], [
                    'name' => $TargetPlanetName,
                    'galaxy' => (int) $FleetRow['fleet_end_galaxy'],
                    'system' => (int) $FleetRow['fleet_end_system'],
                    'planet' => (int) $FleetRow['fleet_end_planet'],
                ]);
            }
            // Lines after the rounds, one per line of the report.
            $lines = match ($FleetResult) {
                'a' => [$lang['sys_attacker_won'], Language::format($lang['sys_stolen_resources'], [
                    'metal' => Format::number($Mining['metal']),
                    'metalLabel' => $lang['Metal'],
                    'crystal' => Format::number($Mining['crystal']),
                    'crystalLabel' => $lang['Crystal'],
                    'deuterium' => Format::number($Mining['deuterium_amount']),
                    'deuteriumLabel' => $lang['Deuterium'],
                ]), ...$DebrisField, $ChanceMoon, $GottenMoon],
                'r' => [$lang['sys_both_won'], ...$DebrisField, $ChanceMoon, $GottenMoon],
                'w' => [$lang['sys_defender_won'], ...$DebrisField, $ChanceMoon, $GottenMoon],
                default => [],
            };
            if ($FleetResult == 'w') {
                Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
            }
            $rid = self::saveReport($battle, 'sys_attack_title', $lines);
            // Attack log (repeated raids, ships given back after a bug).
            CombatLog::record($FleetRow, (int) $TargetPlanet['id'], (int) $TargetUserID, $battle['attackerUnits'], $combatResult->attackerSurvivors, $battle['defenderUnits'], $combatResult->defenderSurvivors, (string) $FleetResult, $Mining, $rid);
            // Report summary for the attacker.
            $coordinates = $FleetRow['fleet_end_galaxy'] . ':' . $FleetRow['fleet_end_system'] . ':' . $FleetRow['fleet_end_planet'];
            $report = CombatReport::summary($rid, CombatReport::color((string) $FleetResult), $lang['sys_mess_attack_report'], $coordinates, [
                'attacker_losses' => Format::number($debris['attacker']), 'defender_losses' => Format::number($debris['defender']),
                'gain_metal' => Format::number($Mining['metal']), 'gain_crystal' => Format::number($Mining['crystal']),
                'gain_deuterium' => Format::number($Mining['deuterium_amount']), 'debris_metal' => Format::number($debris['metal']),
                'debris_crystal' => Format::number($debris['crystal']),
            ]);
            Database::query("UPDATE {{table}} SET `fleet_amount` = ?, `fleet_array` = ?, `fleet_mess` = '1', `fleet_resource_metal` = ?, `fleet_resource_crystal` = ?, `fleet_resource_deuterium` = ? WHERE universe_id = {{universe}} AND fleet_id = ? LIMIT 1 ;", 'fleets',
                [$battle['amount'], $battle['array'], $Mining['metal'] + $FleetRow['fleet_resource_metal'], $Mining['crystal'] + $FleetRow['fleet_resource_crystal'], $Mining['deuterium_amount'] + $FleetRow['fleet_resource_deuterium'], $FleetRow['fleet_id']]);
            Mailbox::send($CurrentUserID, $CurrentUserID, $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_attack_report'], $report);
            // Raider experience point and raid counter.
            Database::query('UPDATE {{table}} SET `xp_raid` = ? WHERE universe_id = {{universe}} AND id = ? LIMIT 1 ;', 'users', [$CurrentUser['xp_raid'] + 1, $CurrentUserID]);
            if (in_array($FleetResult, ['a', 'r', 'w'], true)) {
                $column = $FleetResult == 'a' ? 'raids_won' : 'raids_lost';
                $counter = $CurrentUser[$column] + 1;
                Database::query('UPDATE {{table}} SET `' . $column . '` =?, `raids` =? WHERE universe_id = {{universe}} AND id = ? LIMIT 1 ;', 'users', [$counter, $CurrentUser['raids'] + 1, $CurrentUserID]);
            }
            // Report summary for the defender (same colours as the attacker's).
            $report2 = CombatReport::summary($rid, CombatReport::color((string) $FleetResult), $lang['sys_mess_attack_report'], $coordinates);
            Mailbox::send($TargetUserID, $TargetUserID, $FleetRow['fleet_start_time'], 3, $lang['sys_mess_tower'], $lang['sys_mess_attack_report'], $report2);
        }
        self::returnHome($FleetRow, $battle);
    }

    /** Whether the galaxy position targeted by the fleet already has a moon. */
    public static function targetHasMoon(array $FleetRow): bool
    {
        $galaxyRow = Database::fetch('SELECT `id_moon` FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', 'galaxy', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
        return !empty($galaxyRow['id_moon']);
    }

    /**
     * Battle at the target of the fleet: losses, insurance and commander settled, survivors of the
     * attacker as fleet array, amount and cargo capacity.
     */
    public static function fight(array $FleetRow): array
    {
        global $pricelist, $resource, $game_config;
        // Locked for the battle (planet, ships, defenses): the queue worker delivers units before
        // or after it, and the survivors written below are those of the battle.
        $TargetPlanet = Database::fetch('SELECT * FROM ' . PlanetUnits::JOIN . ' WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ? FOR UPDATE', '', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);
        $TargetUserID = $TargetPlanet['id_owner'];
        $CurrentUser = Player::withOfficers($FleetRow['fleet_owner']);
        $TargetUser = Player::withOfficers($TargetUserID);
        $technology = static fn ($id) => Database::fetch('SELECT `military_tech`, `defence_tech`, `shield_tech` FROM {{table}} WHERE universe_id = {{universe}} AND `uid` = ?;', 'users_tech', [$id]);
        $TargetTechno = $technology($TargetUserID);
        $CurrentTechno = $technology($CurrentUser['id']);
        $defenderUnits = [];
        for ($SetItem = 200; $SetItem < 500; $SetItem++) {
            if (isset($resource[$SetItem]) && ($TargetPlanet[$resource[$SetItem]] ?? 0) > 0) {
                $defenderUnits[$SetItem] = (int) $TargetPlanet[$resource[$SetItem]];
            }
        }
        $attackerUnits = FleetArray::decode($FleetRow['fleet_array'], GameData::elementsOfType(Element::TYPE_SHIP));

        $starttime = microtime(true);
        $combatResult = (new BattleEngine((float) $game_config['fleet_debris_percentage'] / 100, (float) $game_config['defense_debris_percentage'] / 100))->fight(
            $attackerUnits,
            CombatTechnology::fromPlayer($CurrentTechno, $CurrentUser)->withAttackBonus(FleetCommanders::bonus(FleetCommanders::forFleet((int) $FleetRow['fleet_id']))['attack']),
            $defenderUnits,
            CombatTechnology::fromPlayer($TargetTechno, $TargetUser),
        );
        $totaltime = microtime(true) - $starttime;
        $FleetResult = $combatResult->outcome->value;
        // Units destroyed in the battle (defenses repaired afterwards are not lost).
        (new ScoreChange())->losses($attackerUnits, $combatResult->attackerSurvivors)->apply((int) $CurrentUser['id']);
        // Insured fleet: part of the ships destroyed is refunded.
        FleetInsurance::claim($FleetRow, $attackerUnits, $combatResult->attackerSurvivors, (int) $FleetRow['fleet_start_time']);
        // Commander of the fleet: experience, or death or capture with the fleet.
        FleetCommanders::afterCombat($FleetRow, $combatResult->attackerSurvivors, (string) $FleetResult, (float) $combatResult->defenderLosses, (int) $TargetUserID, (int) $FleetRow['fleet_start_time']);
        (new ScoreChange())->losses($defenderUnits, $combatResult->defenderSurvivors)->apply((int) $TargetUserID);

        $survivors = array_filter($combatResult->attackerSurvivors);
        $FleetArray = '';
        $FleetAmount = $FleetStorage = 0;
        foreach ($survivors as $Ship => $Count) {
            $FleetStorage += $pricelist[$Ship]['capacity'] * $Count;
            $FleetArray .= $Ship . ',' . $Count . ';';
            $FleetAmount += $Count;
        }
        return [
            'fleet' => $FleetRow, 'target' => $TargetPlanet, 'targetId' => $TargetUserID, 'attacker' => $CurrentUser, 'defender' => $TargetUser,
            'attackerUnits' => $attackerUnits, 'defenderUnits' => $defenderUnits, 'result' => $combatResult, 'outcome' => $FleetResult,
            'survivors' => $survivors, 'array' => $FleetArray, 'amount' => $FleetAmount, 'storage' => $FleetStorage, 'time' => $totaltime,
            'debris' => ['metal' => $combatResult->debrisMetal, 'crystal' => $combatResult->debrisCrystal, 'attacker' => $combatResult->attackerLosses, 'defender' => $combatResult->defenderLosses],
        ];
    }

    /** Units left on the target, resources taken from it and the debris field. */
    public static function updateTarget(array $battle, array $Mining): void
    {
        global $resource;
        $FleetRow = $battle['fleet'];
        $assignments = '';
        $params = [];
        $columns = [];
        foreach ($battle['result']->defenderSurvivors as $Ship => $Count) {
            $columns[] = $resource[$Ship];
            $assignments .= Database::identifier($resource[$Ship]) . ' = ?, ';
            // Shield domes are ENUM('0', '1') columns.
            $params[] = (string) $Count;
        }
        // The target read by its coordinates (no row left when a moon was destroyed).
        Database::query('UPDATE ' . PlanetUnits::updateTarget($columns) . ' SET ' . $assignments . '`metal` = GREATEST(`metal` - ?, 0), `crystal` = GREATEST(`crystal` - ?, 0), `deuterium` = GREATEST(`deuterium` - ?, 0), ' . \Xmke\Xnova\Game\Planet\ResourceUpdate::INVALIDATE . ' WHERE p.universe_id = {{universe}} AND p.id = ?', '',
            [...$params, $Mining['metal'], $Mining['crystal'], $Mining['deuterium_amount'], $battle['target']['id']]);
        Database::query('UPDATE {{table}} SET `metal` = `metal` + ?, `crystal` = `crystal` + ? WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? LIMIT 1;', 'galaxy',
            [$battle['debris']['metal'], $battle['debris']['crystal'], $FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet']]);
    }

    /** Stores the combat report (title language key, lines after the rounds); returns its id. */
    public static function saveReport(array $battle, string $titleKey, array $lines): string
    {
        global $lang;
        $FleetRow = $battle['fleet'];
        $combatResult = $battle['result'];
        $AttackerData = Language::format($lang['sys_attack_attacker_pos'], [
            'name' => Html::escape($battle['attacker']['username']),
            'galaxy' => $FleetRow['fleet_start_galaxy'],
            'system' => $FleetRow['fleet_start_system'],
            'planet' => $FleetRow['fleet_start_planet'],
        ]);
        $DefenderData = Language::format($lang['sys_attack_defender_pos'], [
            'name' => Html::escape($battle['defender']['username']),
            'galaxy' => $FleetRow['fleet_end_galaxy'],
            'system' => $FleetRow['fleet_end_system'],
            'planet' => $FleetRow['fleet_end_planet'],
        ]);
        $report = Template::render('combat_report_body', [
            'title' => Language::format($lang[$titleKey], ['date' => date('r', $FleetRow['fleet_start_time'])]),
            'rounds' => (new CombatReport($combatResult, $AttackerData, $DefenderData))->rounds(), 'lines' => $lines,
            'build_time' => Language::format($lang['sys_rapport_build_time'], ['seconds' => $battle['time']]),
        ]);
        $rid = md5($report);
        $attackerDestroyed = (int) (array_sum($combatResult->attackerSurvivors) === 0 && count($combatResult->rounds) <= 2);
        Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, `time` = UNIX_TIMESTAMP(), `id_owner1` = ?, `id_owner2` = ?, `rid` = ?, `attacker_destroyed` = ?, `report` = ?;', 'combat_reports',
            [$FleetRow['fleet_owner'], $battle['targetId'], $rid, $attackerDestroyed, addslashes($report)]);
        return $rid;
    }

    /** Fleet return: whatever survived the battle comes home (nothing after a defeat). */
    public static function returnHome(array $FleetRow, ?array $battle): void
    {
        if ($FleetRow['fleet_end_time'] <= time()) {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?', 'fleets', [$FleetRow['fleet_id']]);
            if (($battle['outcome'] ?? null) != 'w') {
                if ($battle !== null) {
                    $FleetRow['fleet_array'] = FleetArray::encode($battle['survivors']);
                }
                FleetArrival::restore($FleetRow, true);
            }
        }
    }
}
