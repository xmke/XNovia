<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\FleetPopup;

/**
 * Administration list of the fleets in flight.
 */
final class FlyingFleetTable
{
    public static function render() {
        global $lang, $MustacheEngine;
        $TableTPL     = Template::get('admin/fleet_rows');
        // Owner and target names come with the fleets (one query instead of 2 per fleet).
        $FlyingFleets = Database::query(
            'SELECT f.*, o.username AS owner_name, t.username AS target_name
             FROM {{table}}fleets AS f
             LEFT JOIN {{table}}users AS o ON o.id = f.fleet_owner
             LEFT JOIN {{table}}users AS t ON t.id = f.fleet_target_owner
             WHERE f.universe_id = {{universe}}
             ORDER BY f.fleet_end_time ASC',
            ''
        );
        $table = "";
        while ( $CurrentFleet = $FlyingFleets->fetch(PDO::FETCH_ASSOC) ) {
            $Bloc['Id']       = $CurrentFleet['fleet_id'];
            $Bloc['Mission']  = FleetPopup::cargo( $CurrentFleet, $lang['type_mission'][ $CurrentFleet['fleet_mission'] ], '' );
            $Bloc['state']    = ($CurrentFleet['fleet_mess'] == 1) ? "R" : "A";

            $Bloc['Fleet']    = FleetPopup::ships( $CurrentFleet, $lang['tech'][200], '' );
            $Bloc['st_owner_id']   = $CurrentFleet['fleet_owner'];
            $Bloc['st_owner_name'] = (string) $CurrentFleet['owner_name'];
            $Bloc['st_position'] = $CurrentFleet['fleet_start_galaxy'] .":". $CurrentFleet['fleet_start_system'] .":". $CurrentFleet['fleet_start_planet'];
            $Bloc['st_type']     = ( ($CurrentFleet['fleet_start_type'] == 1) ? "[P]": (($CurrentFleet['fleet_start_type'] == 2) ? "D" : "L"  ));
            $Bloc['St_Time']  = date('G:i:s d/n/Y', $CurrentFleet['fleet_start_time']);
            if ($CurrentFleet['target_name'] !== null) {
                $Bloc['en_owner_id']   = $CurrentFleet['fleet_target_owner'];
                $Bloc['en_owner_name'] = (string) $CurrentFleet['target_name'];
            } else {
                $Bloc['en_owner_name'] = false;
            }
            $Bloc['en_position'] = $CurrentFleet['fleet_end_galaxy'] .":". $CurrentFleet['fleet_end_system'] .":". $CurrentFleet['fleet_end_planet'];
            $Bloc['en_type']     = ( ($CurrentFleet['fleet_end_type'] == 1) ? "[P]": (($CurrentFleet['fleet_end_type'] == 2) ? "D" : "L"  ));
            if ($CurrentFleet['fleet_mission'] == 15) {
                $Bloc['Wa_Time']  = date('G:i:s d/n/Y', $CurrentFleet['fleet_stay_time']);
            } else {
                $Bloc['Wa_Time']  = "";
            }
            $Bloc['En_Time']  = date('G:i:s d/n/Y', $CurrentFleet['fleet_end_time']);

            $table .= $MustacheEngine->render( $TableTPL, $Bloc );
        }
        return $table;
    }
}
