<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View\Galaxy;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\UserText;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Format;

/**
 * Galaxy page: system selector, rows, tooltips and scripts.
 */
final class GalaxyView
{
    /**
     * This file is part of XNova:Legacies
     *
     * @license http://www.gnu.org/licenses/gpl-3.0.txt
     * @see http://www.xnova-ng.org/
     *
     * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
     * All rights reserved.
     *
     * This program is free software: you can redistribute it and/or modify
     * it under the terms of the GNU General Public License as published by
     * the Free Software Foundation, either version 3 of the License, or
     * (at your option) any later version.
     *
     * This program is distributed in the hope that it will be useful,
     * but WITHOUT ANY WARRANTY; without even the implied warranty of
     * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
     * GNU General Public License for more details.
     *
     * You should have received a copy of the GNU General Public License
     * along with this program.  If not, see <http://www.gnu.org/licenses/>.
     *
     *                                --> NOTICE <--
     *  This file is part of the core development branch, changing its contents will
     * make you unable to use the automatic updates manager. Please refer to the
     * documentation for further information about customizing XNova.
     *
     */
    public static function abandonedMoon($moonRow) {
        if (($moonRow['destroyed'] + 172800) <= time() && $moonRow['destroyed'] != 0) {
            $query = Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ?', "moons", [$moonRow['id']]);
        }
    }

    public static function abandonedPlanet(&$planet) {
        if ($planet['destroyed'] <= time()) {
            $id = $planet['id'];
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id=?', 'planets', [$id]);
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id_planet=?', 'galaxy', [$id]);
        }
    }

    /**
     * Data of the galaxy page (template "galaxy").
     *
     * $context: missiles, recyclers, probes, phalanx (level), can_destroy (moon destroyers),
     * fleets (slots in use), fleets_max, points (own points), current_galaxy, current_system.
     */
    public static function page(array $planetRow, $Galaxy, $System, $missilePlanet, array $context): array
    {
        global $lang, $user;

        $Galaxy = max(1, min(MAX_GALAXY_IN_WORLD, (int) $Galaxy));
        $System = max(1, min(MAX_SYSTEM_IN_GALAXY, (int) $System));
        [$rows, $planetCount] = self::rows($Galaxy, $System, $context);
        $missions = [];
        foreach ([1, 3, 4, 5, 6, 8, 9] as $mission) {
            $missions['mission_' . $mission] = $lang['type_mission'][$mission];
        }
        $missile = false;
        if ($missilePlanet !== null) {
            $targets = [];
            foreach (range(401, 408) as $index => $defense) {
                $targets[] = ['value' => $index, 'label' => $lang['tech'][$defense]];
            }
            $missile = [
                'current' => (int) $planetRow['id'],
                'planet' => (int) $missilePlanet,
                'missiles_left' => Language::format($lang['gm_restmi'], ['count' => (int) $context['missiles']]),
                'targets' => $targets,
            ];
        }
        $planetCountMessage = Language::format($lang['gf_planet_count'], ['count' => $planetCount]);

        return array_replace($lang, $missions, [
            // The quick fleet actions (scripts/galaxy.js) leave from the current planet.
            'origin' => json_encode([
                'galaxy' => (int) $planetRow['galaxy'],
                'system' => (int) $planetRow['system'],
                'planet' => (int) $planetRow['planet'],
                'type' => (int) $planetRow['planet_type'],
            ], JSON_THROW_ON_ERROR),
            'csrf_token' => Csrf::token(),
            'csrf_query' => Csrf::query(),
            'galaxy' => $Galaxy,
            'system' => $System,
            'missile' => $missile,
            'rows' => $rows,
            'tip_options' => self::TOOLTIP_OPTIONS,
            'probes' => (int) $user['spy_probe_count'],
            'user_current' => (int) $user['current_planet'],
            'planet_count' => $planetCountMessage,
            'missiles' => $context['missiles'],
            'fleets' => $context['fleets'],
            'fleets_max' => $context['fleets_max'],
            'recyclers_count' => Format::number($context['recyclers']),
            'probes_count' => Format::number($context['probes']),
        ]);
    }

    private const TOOLTIP_OPTIONS = 'STICKY MOUSEOFF DELAY 750 CENTER OFFSETX -40 OFFSETY -40';

    /**
     * The 15 positions of a system: [rows, number of planets].
     */
    private static function rows(int $Galaxy, int $System, array $context): array
    {
        global $user;

        $rows = Database::query(
            'SELECT g.planet AS slot, g.id_planet, g.id_moon, g.metal, g.crystal,
                    p.id AS planet_id, p.id_owner, p.name AS planet_name, p.image, p.galaxy, p.last_update, p.destroyed AS planet_destroyed,
                    l.id AS moon_id, l.name AS moon_name, l.diameter, l.temp_min, l.destroyed AS moon_destroyed,
                    u.id AS user_id, u.username, u.ally_id, u.banned, u.vacation_mode, u.onlinetime, u.authlevel,
                    a.ally_name, a.ally_tag, a.ally_web,
                    (SELECT COUNT(*) FROM {{table}}users AS m WHERE m.universe_id = {{universe}} AND m.ally_id = a.id) AS alliance_members,
                    s.total_points, s.total_rank
             FROM {{table}}galaxy AS g
             LEFT JOIN {{table}}planets AS p ON p.id = g.id_planet AND p.universe_id = g.universe_id
             LEFT JOIN {{table}}moons AS l ON l.id = g.id_moon AND l.universe_id = g.universe_id
             LEFT JOIN {{table}}users AS u ON u.id = p.id_owner AND u.universe_id = p.universe_id
             LEFT JOIN {{table}}alliance AS a ON a.id = u.ally_id AND a.universe_id = u.universe_id
             LEFT JOIN {{table}}statpoints AS s ON s.id_owner = u.id AND s.universe_id = u.universe_id AND s.stat_type = 1 AND s.stat_code = 1
             WHERE g.universe_id = {{universe}} AND g.galaxy = ? AND g.system = ? AND g.planet BETWEEN 1 AND 15',
            '', [$Galaxy, $System]
        );

        // Player statistics come with the rows (no second query).
        $slots = [];
        $statistics = [];
        while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
            if (isset($slots[$row['slot']])) {
                continue;
            }
            $slots[$row['slot']] = $row;
            if ($row['user_id'] !== null && $row['total_points'] !== null) {
                $statistics[$row['user_id']] = ['total_points' => $row['total_points'], 'total_rank' => $row['total_rank']];
            }
        }

        $planetCount = 0;
        $result = [];
        for ($Planet = 1; $Planet <= 15; $Planet++) {
            $row = $slots[$Planet] ?? null;
            $GalaxyRow = $row === null ? [] : array_intersect_key($row, array_flip(['id_planet', 'id_moon', 'metal', 'crystal']));
            $GalaxyRowPlanet = $row === null || $row['planet_id'] === null ? [] : [
                'id' => $row['planet_id'], 'id_owner' => $row['id_owner'], 'name' => $row['planet_name'],
                'image' => $row['image'], 'galaxy' => $row['galaxy'], 'last_update' => $row['last_update'], 'destroyed' => $row['planet_destroyed'],
            ];
            $GalaxyRowMoon = $row === null || $row['moon_id'] === null ? [] : [
                'id' => $row['moon_id'], 'name' => $row['moon_name'], 'diameter' => $row['diameter'],
                'temp_min' => $row['temp_min'], 'destroyed' => $row['moon_destroyed'],
            ];
            $GalaxyRowPlayer = [];
            $alliance = [];
            if ($GalaxyRowPlanet !== []) {
                if ($GalaxyRowPlanet['destroyed'] != 0 && $GalaxyRowPlanet['id_owner'] != '') {
                    self::abandonedPlanet($GalaxyRowPlanet);
                } else {
                    $planetCount++;
                    if ($row['user_id'] !== null) {
                        $GalaxyRowPlayer = [
                            'id' => $row['user_id'], 'username' => $row['username'], 'ally_id' => $row['ally_id'],
                            'banned' => $row['banned'], 'vacation_mode' => $row['vacation_mode'],
                            'onlinetime' => $row['onlinetime'], 'authlevel' => $row['authlevel'],
                        ];
                        if ($row['ally_name'] !== null) {
                            $alliance = [
                                'id' => $row['ally_id'], 'ally_name' => $row['ally_name'],
                                'ally_tag' => $row['ally_tag'], 'ally_web' => $row['ally_web'],
                                'members' => $row['alliance_members'],
                            ];
                        }
                    }
                }
                if (!empty($GalaxyRowMoon['destroyed'])) {
                    self::abandonedMoon($GalaxyRowMoon);
                }
            }

            $ownerId = $GalaxyRowPlayer['id'] ?? $GalaxyRowPlanet['id_owner'] ?? 0;
            $result[] = [
                'position' => $Planet,
                'tabindex' => $GalaxyRow ? $Planet + 1 : false,
                'other' => $ownerId != $user['id'],
                'own' => $ownerId == $user['id'],
                'planet_cell' => self::planet($GalaxyRow, $GalaxyRowPlanet, $GalaxyRowPlayer, $System, $context),
                'moon_cell' => self::moon($GalaxyRow, $GalaxyRowMoon, $GalaxyRowPlayer, $context),
                'debris_cell' => self::debris($GalaxyRow, $context),
                'player_cell' => self::player($GalaxyRowPlanet, $GalaxyRowPlayer, $context, $statistics[$GalaxyRowPlayer['id'] ?? 0] ?? []),
                'ally_cell' => self::ally($alliance),
                'actions' => self::actions($GalaxyRowPlanet, $GalaxyRowPlayer, $System, $context),
                'player_id' => $GalaxyRowPlayer['id'] ?? 0,
            ] + self::planetName($GalaxyRowPlanet, $GalaxyRowPlayer, $context);
        }

        return [$result, $planetCount];
    }

    /** Whether $System is within $range systems of the current one (same galaxy). */
    private static function inRange(array $planet, $range, $System, array $context): bool
    {
        return $planet['galaxy'] == $context['current_galaxy']
            && $System >= max(1, $context['current_system'] - $range)
            && $System <= $context['current_system'] + $range;
    }

    private static function planet($GalaxyRow, $GalaxyRowPlanet, $GalaxyRowUser, $System, array $context): array|false
    {
        global $user;

        if (!isset($GalaxyRowPlanet['id_owner']) || !$GalaxyRow || $GalaxyRowPlanet['destroyed'] != 0 || $GalaxyRow['id_planet'] == 0) {
            return false;
        }
        $phalanx = $context['phalanx'] <> 0
            && ($GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner']) != $user['id']
            && self::inRange($GalaxyRowPlanet, \Xmke\Xnova\Game\Range::phalanx((int) $context['phalanx']), $System, $context);

        return [
            'name' => $GalaxyRowPlanet['name'],
            'image' => $GalaxyRowPlanet['image'],
            'phalanx' => $phalanx,
        ];
    }

    private static function planetName($GalaxyRowPlanet, $GalaxyRowUser, array $context): array
    {
        global $user;

        $ownerId = $GalaxyRowUser['id'] ?? $GalaxyRowPlanet['id_owner'] ?? 0;
        $color = '';
        if (isset($GalaxyRowUser['ally_id']) && $GalaxyRowUser['ally_id'] == $user['ally_id'] && $GalaxyRowUser['id'] != $user['id'] && $user['ally_id'] != '') {
            $color = 'green';
        } elseif (isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] == $user['id']) {
            $color = 'red';
        }

        $data = ['name_cell' => false, 'destroyed' => false];
        if ($GalaxyRowPlanet && $GalaxyRowPlanet['destroyed'] == 0) {
            $phalanx = false;
            if ($context['phalanx'] <> 0 && $GalaxyRowPlanet['galaxy'] == $context['current_galaxy']) {
                $range = \Xmke\Xnova\Game\Range::phalanx((int) $context['phalanx']);
                $phalanx = $context['current_galaxy'] + $range <= $context['current_system']
                    && $context['current_system'] >= $context['current_galaxy'] - $range;
            }
            $activity = '';
            if ($GalaxyRowPlanet['last_update'] > (time() - 59 * 60) && $ownerId != $user['id']) {
                $activity = $GalaxyRowPlanet['last_update'] > (time() - 10 * 60)
                    ? '(*)'
                    : ' (' . Format::minutes(time() - $GalaxyRowPlanet['last_update']) . ')';
            }
            $data['name_cell'] = [
                'name' => $GalaxyRowPlanet['name'],
                'name_color' => $color,
                'name_phalanx' => $phalanx,
                'activity' => $activity,
            ];
        } elseif (isset($GalaxyRowPlanet['destroyed']) && $GalaxyRowPlanet['destroyed'] != 0) {
            $data['destroyed'] = true;
        }
        return $data;
    }

    private static function moon($GalaxyRow, $GalaxyRowMoon, $GalaxyRowUser, array $context): array|false
    {
        global $user;

        if (!$GalaxyRow || !isset($GalaxyRowMoon['destroyed']) || $GalaxyRowMoon['destroyed'] != 0 || $GalaxyRow['id_moon'] == 0) {
            return false;
        }
        $other = isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] != $user['id'];
        return [
            'name' => $GalaxyRowMoon['name'],
            'moon_diameter' => number_format($GalaxyRowMoon['diameter'], 0, '', '.'),
            'moon_temperature' => number_format($GalaxyRowMoon['temp_min'], 0, '', '.'),
            'other' => $other,
            'own' => isset($GalaxyRowUser['id']) && $GalaxyRowUser['id'] == $user['id'],
            'destroy' => $other && $context['can_destroy'] > 0,
        ];
    }

    private static function debris($GalaxyRow, array $context): array|false
    {
        global $pricelist;

        if (!$GalaxyRow || ($GalaxyRow['metal'] == 0 && $GalaxyRow['crystal'] == 0)) {
            return false;
        }
        $total = $GalaxyRow['metal'] + $GalaxyRow['crystal'];
        $style = '';
        if ($total >= 10000000) {
            $style = 'background-color: rgb(100, 0, 0);';
        } elseif ($total >= 1000000) {
            $style = 'background-color: rgb(100, 100, 0);';
        } elseif ($total >= 100000) {
            $style = 'background-color: rgb(0, 100, 0);';
        }
        return [
            'debris_style' => $style,
            'debris_metal' => number_format($GalaxyRow['metal'], 0, '', '.'),
            'debris_crystal' => number_format($GalaxyRow['crystal'], 0, '', '.'),
            'recyclers' => (int) min(ceil($total / $pricelist[209]['capacity']), (int) $context['recyclers']),
        ];
    }

    private static function player($GalaxyRowPlanet, $GalaxyRowUser, array $context, $User2Points): array|false
    {
        global $lang, $game_config;

        if (!$GalaxyRowUser || !isset($GalaxyRowPlanet['destroyed']) || $GalaxyRowPlanet['destroyed'] != 0) {
            return false;
        }
        $CurrentPoints = $context['points'];
        $NoobProt = $game_config['noobprotection'] ?? 0;
        $NoobTime = $game_config['noobprotectiontime'] ?? 0;
        $NoobMulti = $game_config['noobprotectionmulti'] ?? 0;
        $RowUserPoints = $User2Points['total_points'] ?? 0;
        $CurrentLevel = $CurrentPoints * $NoobMulti;
        $RowUserLevel = $RowUserPoints * $NoobMulti;
        // Status shortcuts after the name: text, class of their span, link to the bans page.
        $part = static fn (string $text, string $span = '', bool $banned = false): array
            => ['status_text' => $text, 'status_span' => $span, 'status_banned' => $banned];
        $banned = $part($lang['banned_shortcut'], '', true);
        if ($GalaxyRowUser['banned'] == 1 && $GalaxyRowUser['vacation_mode'] == 1) {
            [$class, $status] = ['vacation', [$part($lang['vacation_shortcut'] . ' '), $banned]];
        } elseif ($GalaxyRowUser['banned'] == 1) {
            [$class, $status] = ['', [$banned]];
        } elseif ($GalaxyRowUser['vacation_mode'] == 1) {
            [$class, $status] = ['vacation', [$part($lang['vacation_shortcut'], 'vacation')]];
        } elseif ($GalaxyRowUser['onlinetime'] < (time() - 60 * 60 * 24 * 7) && $GalaxyRowUser['onlinetime'] > (time() - 60 * 60 * 24 * 28)) {
            [$class, $status] = ['inactive', [$part($lang['inactif_7_shortcut'], 'inactive')]];
        } elseif ($GalaxyRowUser['onlinetime'] < (time() - 60 * 60 * 24 * 28)) {
            [$class, $status] = ['longinactive', [$part($lang['inactif_7_shortcut'], 'inactive'), $part(' ' . $lang['inactif_28_shortcut'], 'longinactive')]];
        } elseif ($RowUserLevel < $CurrentPoints && $NoobProt == 1 && $NoobTime >= $RowUserPoints) {
            [$class, $status] = ['noob', [$part($lang['weak_player_shortcut'], 'noob')]];
        } elseif ($RowUserPoints > $CurrentLevel && $NoobProt == 1 && $NoobTime >= $CurrentPoints) {
            [$class, $status] = ['strong', [$part($lang['strong_player_shortcut'])]];
        } else {
            [$class, $status] = ['', []];
        }
        [$adminColor, $adminLetter] = match ((int) $GalaxyRowUser['authlevel']) {
            LEVEL_ADMIN => ['red', 'A'],
            LEVEL_OPERATOR => ['lime', 'O'],
            LEVEL_MODERATOR => ['skyblue', 'M'],
            default => ['', ''],
        };
        $rank = $User2Points['total_rank'] ?? '';
        return [
            'username' => $GalaxyRowUser['username'],
            'rank' => $rank,
            'stats_start' => strlen((string) ($rank === '' ? 1 : $rank)) < 3 ? 1 : (floor($rank / 100) * 100) + 1,
            'status_class' => $class,
            'status' => $status,
            'has_status' => $status !== [],
            'admin_color' => $adminColor,
            'admin_letter' => $adminLetter,
        ];
    }

    private static function ally(array $alliance): array|false
    {
        global $lang;

        if ($alliance === []) {
            return false;
        }
        $members = (int) $alliance['members'];
        return [
            'ally_id' => (int) $alliance['id'],
            'ally_name' => $alliance['ally_name'],
            'ally_tag' => $alliance['ally_tag'],
            'ally_members' => $members,
            'ally_members_label' => $lang['gl_membre'] . ($members > 1 ? 's' : ''),
            'ally_web' => UserText::url($alliance['ally_web'] ?? ''),
        ];
    }

    private static function actions($GalaxyRowPlanet, $GalaxyRowPlayer, $System, array $context): array|false
    {
        global $user;

        if (!isset($GalaxyRowPlayer['id']) || $GalaxyRowPlayer['id'] == $user['id'] || $GalaxyRowPlanet['destroyed'] != 0) {
            return false;
        }
        $missile = $context['missiles'] <> 0
            && self::inRange($GalaxyRowPlanet, \Xmke\Xnova\Game\Range::missile($user), $System, $context);
        return [
            'spy' => $user['settings_esp'] == '1',
            'write' => $user['settings_wri'] == '1',
            'buddy' => $user['settings_bud'] == '1',
            'missile_link' => $user['settings_mis'] == '1' && $missile,
        ];
    }
}
