<?php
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

use Xmke\Xnova\View\UserText;

function GalaxyRowAlly(array $alliance): string
{
    global $lang;
    if ($alliance === []) {
        return '<th width="80"></th>';
    }

    $id = (int) $alliance['id'];
    $members = (int) $alliance['members'];
    $label = $lang['gl_membre'] . ($members > 1 ? 's' : '');
    $website = UserText::url($alliance['ally_web'] ?? '');
    $tooltip = '<table width="240"><tr><td class="c">' . $lang['Alliance'] . ' '
        . htmlspecialchars($alliance['ally_name']) . ' ' . $lang['gl_with'] . ' ' . $members . ' ' . $label
        . '</td></tr><tr><td><a href="alliance.php?mode=ainfo&amp;a=' . $id . '">' . $lang['gl_ally_internal']
        . '</a></td></tr><tr><td><a href="stat.php?who=2">' . $lang['gl_stats'] . '</a></td></tr>';
    if ($website !== '') {
        $tooltip .= '<tr><td><a href="' . $website . '" target="_blank" rel="noopener noreferrer">'
            . $lang['gl_ally_web'] . '</a></td></tr>';
    }
    $tooltip .= '</table>';
    $handler = 'return overlib(' . json_encode($tooltip, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)
        . ', STICKY, MOUSEOFF, DELAY, 750, CENTER, OFFSETX, -40, OFFSETY, -40);';
    return '<th width="80"><a style="cursor:pointer" onmouseover="' . htmlspecialchars($handler)
        . '" onmouseout="return nd();">' . htmlspecialchars($alliance['ally_tag']) . '</a></th>';
}
