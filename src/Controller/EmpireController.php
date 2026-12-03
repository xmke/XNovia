<?php

// Page code moved from empire.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Page;

final class EmpireController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine, $resource, $reslist;

        Language::load('imperium');

        $user = Player::withTechnology($user);
        // Planets already loaded by the front controller, in the order chosen in the options
        // (name and coordinates sorting used to be swapped here).
        $planet = \Xmke\Xnova\Game\PlayerPlanets::sorted($user);
        $parse  = $lang;

        $parse['mount'] = count($planet ?? []) + 1;
        $parse['planets'] = [];
        $resourceRows = [];
        foreach (['metal' => 'metal_perhour', 'crystal' => 'crystal_perhour', 'deuterium' => 'deuterium_perhour'] as $field => $rate) {
            $resourceRows[$field] = ['label' => $lang[$field], 'cells' => []];
        }
        $resourceRows['energy'] = ['label' => $lang['energy'], 'cells' => []];
        foreach ($planet as $p) {
            $parse['planets'][] = [
                'p_id' => $p['id'],
                'p_image' => $p['image'],
                'p_name' => $p['name'],
                'p_galaxy' => $p['galaxy'],
                'p_system' => $p['system'],
                'p_planet' => $p['planet'],
                'p_fields' => $p['field_current'] . '/' . $p['field_max'],
            ];
            foreach (['metal' => 'metal_perhour', 'crystal' => 'crystal_perhour', 'deuterium' => 'deuterium_perhour'] as $field => $rate) {
                $resourceRows[$field]['cells'][] = ['link' => true, 'p_id' => $p['id'], 'p_type' => $p['planet_type'], 'amount' => Format::number($p[$field]), 'rate' => Format::number($p[$rate])];
            }
            $resourceRows['energy']['cells'][] = ['link' => false, 'amount' => Format::number($p['energy_max'] - $p['energy_used']), 'rate' => Format::number($p['energy_max'])];
        }
        $parse['resources_rows'] = array_values($resourceRows);

        // One section per kind of element: the planet's levels, or the player's for research.
        $parse['sections'] = [];
        foreach (['build' => ['buildings', ''], 'tech' => ['investigation', '&mode=research'], 'fleet' => ['ships', '&mode=fleet'], 'defense' => ['defense', '&mode=defense']] as $kind => [$title, $mode]) {
            $elements = [];
            foreach ($reslist[$kind] as $i) {
                $res = $resource[$i] ?? '';
                $cells = [];
                foreach ($planet as $p) {
                    $cells[] = ['p_id' => $p['id'], 'p_type' => $p['planet_type'], 'value' => $kind === 'tech' ? ($user[$res] ?? 0) : ($p[$res] ?? 0)];
                }
                $elements[] = ['element' => $lang['tech'][$i] ?? (string) $i, 'cells' => $cells];
            }
            $parse['sections'][] = ['title' => $lang[$title], 'mode' => $mode, 'elements' => $elements];
        }

        $page = Template::render('empire_table', $parse);

        Page::display($page, $lang['imperium_vision'], false);
        // Created by Perberos. All rights reserved (C) 2006
        
    }
}
