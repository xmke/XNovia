<?php

// Installer code moved from install/: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Install;

use PDO;
use InvalidArgumentException;


/**
 * Renaming of the former French/German tables, columns and settings to English.
 */
final class EnglishSchema
{
    /**
     * @return array{tables: array<string, string>, columns: array<string, array<string, string>>, config: array<string, string>}
     */
    public static function map(): array
    {
        return [
            // Tables are renamed first; column maps use the new table names.
            // Names of XNovia 1.0.0: TableRenames gives acs and iraks their current names afterwards.
            'tables' => ['lunas' => 'moons', 'annonce' => 'announcements', 'aks' => 'acs', 'rw' => 'combat_reports'],
            'columns' => [
                'planets' => [
                    'destruyed' => 'destroyed', 'deuterium_sintetizer' => 'deuterium_synthesizer',
                    'light_hunter' => 'light_fighter', 'heavy_hunter' => 'heavy_fighter', 'crusher' => 'cruiser',
                    'battleship' => 'battlecruiser', 'battle_ship' => 'battleship', 'colonizer' => 'colony_ship',
                    'spy_sonde' => 'spy_probe', 'bomber_ship' => 'bomber', 'solar_satelit' => 'solar_satellite',
                    'destructor' => 'destroyer', 'dearth_star' => 'death_star', 'misil_launcher' => 'missile_launcher',
                    'gauss_canyon' => 'gauss_cannon', 'ionic_canyon' => 'ion_cannon', 'buster_canyon' => 'plasma_cannon',
                    'interceptor_misil' => 'interceptor_missile', 'interplanetary_misil' => 'interplanetary_missile',
                    'metal_mine_porcent' => 'metal_mine_percent', 'crystal_mine_porcent' => 'crystal_mine_percent',
                    'deuterium_sintetizer_porcent' => 'deuterium_synthesizer_percent', 'solar_plant_porcent' => 'solar_plant_percent',
                    'fusion_plant_porcent' => 'fusion_plant_percent', 'solar_satelit_porcent' => 'solar_satellite_percent',
                    'mondbasis' => 'moon_base', 'sprungtor' => 'jump_gate',
                ],
                'moons' => ['id_luna' => 'id_moon', 'destruyed' => 'destroyed', 'lunapos' => 'planet'],
                'galaxy' => ['id_luna' => 'id_moon', 'luna' => 'moon'],
                'users' => [
                    'spio_anz' => 'spy_probe_count', 'urlaubs_modus' => 'vacation_mode', 'urlaubs_until' => 'vacation_until',
                    'db_deaktjava' => 'delete_account', 'current_luna' => 'current_moon',
                    'rpg_geologue' => 'rpg_geologist', 'rpg_amiral' => 'rpg_admiral', 'rpg_ingenieur' => 'rpg_engineer',
                    'rpg_technocrate' => 'rpg_technocrat', 'rpg_espion' => 'rpg_spy', 'rpg_constructeur' => 'rpg_constructor',
                    'rpg_scientifique' => 'rpg_scientist', 'rpg_commandant' => 'rpg_commander', 'rpg_stockeur' => 'rpg_storekeeper',
                    'rpg_defenseur' => 'rpg_defender', 'rpg_destructeur' => 'rpg_destroyer', 'rpg_raideur' => 'rpg_raider',
                    'rpg_empereur' => 'rpg_emperor', 'lvl_minier' => 'lvl_miner', 'xpraid' => 'xp_raid', 'xpminier' => 'xp_miner',
                    'p_infligees' => 'damage_inflicted', 'mnl_joueur' => 'mnl_player', 'mnl_attaque' => 'mnl_attack',
                    'bana' => 'banned', 'banaday' => 'banned_until', 'raidswin' => 'raids_won', 'raidsloose' => 'raids_lost',
                ],
                'users_tech' => ['ionic_tech' => 'ion_tech', 'buster_tech' => 'plasma_tech'],
                'acs' => ['teilnehmer' => 'participants', 'flotten' => 'fleets', 'ankunft' => 'arrival_time', 'eingeladen' => 'invited'],
                'iraks' => [
                    'zeit' => 'impact_time', 'galaxy_angreifer' => 'attacker_galaxy', 'system_angreifer' => 'attacker_system',
                    'planet_angreifer' => 'attacker_planet', 'zielid' => 'target_id', 'anzahl' => 'missile_count', 'primaer' => 'primary_target',
                ],
                'announcements' => [
                    'galaxie' => 'galaxy', 'systeme' => 'system', 'metala' => 'metal_offered', 'cristala' => 'crystal_offered',
                    'deuta' => 'deuterium_offered', 'metals' => 'metal_wanted', 'cristals' => 'crystal_wanted', 'deuts' => 'deuterium_wanted',
                ],
                'combat_reports' => ['raport' => 'report', 'a_zestrzelona' => 'attacker_destroyed'],
            ],
            'config' => [
                'urlaubs_modus_erz' => 'vacation_mode_minimum', 'bot_adress' => 'bot_address',
                'Fleet_Cdr' => 'fleet_debris_percentage', 'Defs_Cdr' => 'defense_debris_percentage',
                'LastSettedGalaxyPos' => 'LastAssignedGalaxyPos', 'LastSettedSystemPos' => 'LastAssignedSystemPos',
                'LastSettedPlanetPos' => 'LastAssignedPlanetPos', 'secu' => 'registration_captcha',
            ],
        ];
    }

    /**
     * @return list<array{0: string, 1: list<string>}> SQL statements still needed, with their bound values
     */
    public static function plan(PDO $connection, string $prefix): array
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
        $map = EnglishSchema::map();
        $tables = $connection->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')
            ->fetchAll(PDO::FETCH_COLUMN);
        $plan = [];
        foreach ($map['tables'] as $old => $new) {
            if (in_array($prefix . $old, $tables, true) && !in_array($prefix . $new, $tables, true)) {
                $plan[] = ["RENAME TABLE `{$prefix}{$old}` TO `{$prefix}{$new}`", []];
                $tables[] = $prefix . $new;
            }
        }
        $columnLookup = $connection->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?)'
        );
        foreach ($map['columns'] as $table => $columns) {
            $legacyTable = array_search($table, $map['tables'], true);
            $columnLookup->execute([$prefix . $table, $prefix . ($legacyTable ?: $table)]);
            $existing = $columnLookup->fetchAll(PDO::FETCH_COLUMN);
            $renames = [];
            foreach ($columns as $old => $new) {
                // A column already carrying the new name is only valid when it is itself renamed in this statement.
                if (in_array($old, $existing, true) && (!in_array($new, $existing, true) || isset($columns[$new]))) {
                    $renames[] = "RENAME COLUMN `{$old}` TO `{$new}`";
                }
            }
            if ($renames !== []) {
                $plan[] = ["ALTER TABLE `{$prefix}{$table}` " . implode(', ', $renames), []];
            }
        }
        $configTable = $prefix . 'config';
        if (in_array($configTable, $tables, true)) {
            $keys = $connection->query("SELECT config_name FROM `{$configTable}`")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($map['config'] as $old => $new) {
                if (in_array($old, $keys, true) && !in_array($new, $keys, true)) {
                    $plan[] = ["UPDATE `{$configTable}` SET config_name = ? WHERE config_name = ?", [$new, $old]];
                }
            }
        }
        return $plan;
    }

    public static function migrate(PDO $connection, string $prefix): int
    {
        $plan = EnglishSchema::plan($connection, $prefix);
        foreach ($plan as [$statement, $values]) {
            $connection->prepare($statement)->execute($values);
        }
        \Xmke\Xnova\Core\Config::forgetCache();
        return count($plan) + EnglishSchema::migrateAllianceRankKeys($connection, $prefix);
    }

    /**
     * Rename the permission keys stored in the serialized alliance ranks.
     */
    public static function migrateAllianceRankKeys(PDO $connection, string $prefix): int
    {
        $keys = [
            'onlinestatus' => 'online_status', 'memberlist' => 'member_list', 'mails' => 'circular_mail',
            'rechtehand' => 'edit_rights', 'bewerbungenbearbeiten' => 'manage_applications',
            'bewerbungen' => 'view_applications', 'administrieren' => 'administer', 'delete' => 'disband',
        ];
        $exists = $connection->prepare(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'ally_ranks'"
        );
        $exists->execute([$prefix . 'alliance']);
        if ($exists->fetchColumn() === false) {
            // New installation: the alliance table is created afterwards.
            return 0;
        }
        $update = $connection->prepare("UPDATE `{$prefix}alliance` SET ally_ranks = ? WHERE id = ?");
        $updated = 0;
        foreach ($connection->query("SELECT id, ally_ranks FROM `{$prefix}alliance` WHERE ally_ranks <> ''") as $row) {
            $ranks = \Xmke\Xnova\Common\SerializedArray::decode($row['ally_ranks']);
            $changed = false;
            foreach ($ranks as $index => $rank) {
                foreach ($keys as $old => $new) {
                    if (is_array($rank) && array_key_exists($old, $rank)) {
                        $ranks[$index][$new] = $rank[$old];
                        unset($ranks[$index][$old]);
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                $update->execute([serialize($ranks), $row['id']]);
                $updated++;
            }
        }
        return $updated;
    }
}
