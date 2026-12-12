<?php

namespace Xmke\Xnova\Game\Fleet\Mission;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Admin\MultiAccounts;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Fleet\FleetArrival;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Mailbox;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Links;
use Xmke\Xnova\View\Template;

/**
 * Missions between friendly planets, by fleet_mission: transport (3, the cargo is delivered),
 * deployment (4, the fleet stays on one of the owner's planets) and holding (5, at an allied planet).
 */
final class TransportMission implements FleetMission
{
    public function process(array $FleetRow): void
    {
        match ((int) $FleetRow['fleet_mission']) {
            MissionDispatcher::DEPLOY => self::deploy($FleetRow),
            MissionDispatcher::HOLD => self::transport($FleetRow, false),
            default => self::transport($FleetRow, true),
        };
    }

    /** Transport ($deliver: the cargo is left at the target) or holding. */
    private static function transport(array $FleetRow, bool $deliver): void
    {
        global $lang;
        // A transport targets the planet or the moon, a holding fleet the position.
        $planet = static fn (string $side): ?array => Database::fetch('SELECT name, id_owner FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ?' . ($deliver ? ' AND `planet_type` = ?;' : ';'), 'planets',
            array_slice([$FleetRow["fleet_{$side}_galaxy"], $FleetRow["fleet_{$side}_system"], $FleetRow["fleet_{$side}_planet"], $FleetRow["fleet_{$side}_type"]], 0, $deliver ? 4 : 3));
        $StartPlanet = $planet('start');
        $TargetPlanet = $planet('end');
        [$StartName, $StartOwner] = [Html::escape($StartPlanet['name']), $StartPlanet['id_owner']];
        [$TargetName, $TargetOwner] = [Html::escape($TargetPlanet['name']), $TargetPlanet['id_owner']];
        $cargo = [
            'metal' => $FleetRow['fleet_resource_metal'], 'metalLabel' => $lang['Metal'],
            'crystal' => $FleetRow['fleet_resource_crystal'], 'crystalLabel' => $lang['Crystal'],
            'deuterium' => $FleetRow['fleet_resource_deuterium'], 'deuteriumLabel' => $lang['Deuterium'],
        ];

        if ($FleetRow['fleet_mess'] == 0) {
            if ($deliver ? $FleetRow['fleet_start_time'] < time() : $FleetRow['fleet_start_time'] <= time()) {
                if ($deliver) {
                    FleetArrival::storeGoods($FleetRow, false);
                }
                Mailbox::send($StartOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], Language::format($lang['sys_tran_mess_owner'], [
                    'target' => $TargetName,
                    'targetLink' => Links::fleetTarget($FleetRow, ''),
                    ...$cargo,
                ]));
                if ($deliver) {
                    MultiAccounts::recordTransfer((int) $StartOwner, (int) $TargetOwner, (float) $FleetRow['fleet_resource_metal'], (float) $FleetRow['fleet_resource_crystal'], (float) $FleetRow['fleet_resource_deuterium'], (int) $FleetRow['fleet_start_time']);
                }
                if (!$deliver || $TargetOwner <> $StartOwner) {
                    Mailbox::send($TargetOwner, '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_transport'], Language::format($lang['sys_tran_mess_user'], [
                        'origin' => $StartName,
                        'originLink' => Links::fleetStart($FleetRow, ''),
                        'target' => $TargetName,
                        'targetLink' => Links::fleetTarget($FleetRow, ''),
                        ...$cargo,
                    ]));
                }
                if ($deliver) {
                    Database::query("UPDATE {{table}} SET `fleet_resource_metal` = '0' , `fleet_resource_crystal` = '0' , `fleet_resource_deuterium` = '0' , `fleet_mess` = '1' WHERE universe_id = {{universe}} AND `fleet_id` = ? LIMIT 1 ;", 'fleets', [$FleetRow['fleet_id']]);
                } else {
                    Database::query('UPDATE {{table}} SET fleet_mess = 2 WHERE universe_id = {{universe}} AND fleet_id = ?', 'fleets', [$FleetRow['fleet_id']]);
                }
            }
        } elseif ($FleetRow['fleet_end_time'] < time()) {
            Mailbox::send($StartOwner, '', $FleetRow['fleet_end_time'], 5, $lang['sys_mess_tower'], $lang['sys_mess_fleetback'], Language::format($lang['sys_tran_mess_back'], [
                'origin' => $StartName,
                'originLink' => Links::fleetStart($FleetRow, ''),
            ]));
            FleetArrival::restore($FleetRow, true);
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND fleet_id=?', 'fleets', [$FleetRow['fleet_id']]);
        }
    }

    /** Deployment: the ships and the cargo stay at the target; a recalled fleet comes home. */
    private static function deploy(array $FleetRow): void
    {
        global $lang;
        $arrived = $FleetRow['fleet_mess'] == 0;
        if ($arrived ? $FleetRow['fleet_start_time'] > time() : $FleetRow['fleet_end_time'] > time()) {
            return;
        }
        $side = $arrived ? 'end' : 'start';
        $message = Template::render('deploy_message', [
            'start' => $lang[$arrived ? 'sys_stay_mess_start' : 'sys_stay_mess_back'],
            'end' => $lang[$arrived ? 'sys_stay_mess_end' : 'sys_stay_mess_bend'],
            'address' => Language::format($lang['sys_adress_planet'], [
                'galaxy' => $FleetRow["fleet_{$side}_galaxy"],
                'system' => $FleetRow["fleet_{$side}_system"],
                'planet' => $FleetRow["fleet_{$side}_planet"],
            ]),
            'goods' => Language::format($lang['sys_stay_mess_goods'], [
                'metalLabel' => $lang['Metal'],
                'metal' => Format::number($FleetRow['fleet_resource_metal']),
                'crystalLabel' => $lang['Crystal'],
                'crystal' => Format::number($FleetRow['fleet_resource_crystal']),
                'deuteriumLabel' => $lang['Deuterium'],
                'deuterium' => Format::number($FleetRow['fleet_resource_deuterium']),
            ]),
            'galaxy' => $FleetRow["fleet_{$side}_galaxy"], 'system' => $FleetRow["fleet_{$side}_system"],
        ]);
        if ($arrived) {
            $target = Database::fetch('SELECT id_owner FROM {{table}} WHERE universe_id = {{universe}} AND `galaxy` = ? AND `system` = ? AND `planet` = ? AND `planet_type` = ?;', 'planets', [$FleetRow['fleet_end_galaxy'], $FleetRow['fleet_end_system'], $FleetRow['fleet_end_planet'], $FleetRow['fleet_end_type']]);
            Mailbox::send($target['id_owner'], '', $FleetRow['fleet_start_time'], 5, $lang['sys_mess_qg'], $lang['sys_stay_mess_stay'], $message);
        } else {
            Mailbox::send($FleetRow['fleet_owner'], '', $FleetRow['fleet_end_time'], 5, $lang['sys_mess_qg'], $lang['sys_mess_fleetback'], $message);
        }
        FleetArrival::restore($FleetRow, !$arrived);
        Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND `fleet_id` = ?;', 'fleets', [$FleetRow['fleet_id']]);
    }
}
