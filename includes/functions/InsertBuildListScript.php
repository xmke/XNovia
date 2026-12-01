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

/**
 * Countdown of the building in progress. Only the text of #blc-time changes
 * every second: the "Interrupt" form next to it is static HTML. (The script
 * used to rebuild the form with innerHTML every second, so a click on the
 * button was usually lost because the button was replaced under the cursor.)
 * When the countdown ends, the page shows a link and reloads itself.
 */
function InsertBuildListScript($CallProgram, $languageStrings): string
{
    $page = json_encode($CallProgram . '.php', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $done = json_encode(
        htmlspecialchars($languageStrings['completed'] ?? '') . '<br><a href="' . htmlspecialchars($CallProgram) . '.php">' . htmlspecialchars($languageStrings['continue'] ?? '') . '</a>',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    return <<<HTML
<script type="text/javascript">
function startBuildCountdown(seconds) {
    var end = Date.now() + seconds * 1000;
    function pad(value) { return value < 10 ? '0' + value : '' + value; }
    function tick() {
        var label = document.getElementById('blc-time');
        if (!label) { return; }
        var left = Math.round((end - Date.now()) / 1000);
        if (left < 0) {
            label.innerHTML = {$done};
            window.setTimeout(function () { document.location.href = {$page}; }, 2000);
            return;
        }
        label.textContent = Math.floor(left / 3600) + ':' + pad(Math.floor(left / 60) % 60) + ':' + pad(left % 60);
        window.setTimeout(tick, 1000);
    }
    tick();
}
</script>
HTML;
}
