<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View;

/**
 * Countdown script for build and fleet timers.
 */
final class Countdown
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
    /**
     * Countdown of the element "bxx{$Type}{$Ref}" (scripts/countdown.js, loaded by the page header).
     * The first call ($Init) used to declare the timer function and now prints nothing.
     */
    public static function script( $Type, $Ref, $Value, $Init ) {
        if ($Init == true) {
            return '';
        }
        $id = json_encode('bxx' . $Type . $Ref, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return '<script nonce="' . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . '">xnCountdown(' . $id . ', ' . max(0, (int) $Value) . ');</script>' . "\n";
    }
}
