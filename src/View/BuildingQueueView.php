<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View;

use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Game\Format;

/**
 * Building queue table and its countdown script.
 */
final class BuildingQueueView
{
    public static function render( $CurrentPlanet, $CurrentUser ) {
        global $lang;

        $CurrentQueue  = $CurrentPlanet['b_building_id'];
        $QueueID       = 0;
        if ($CurrentQueue != 0) {
            // The construction queue contains at least one item.
            $QueueArray    = explode ( ";", $CurrentQueue );
            // Number of queue entries
            $ActualCount   = count ( $QueueArray );
        } else {
            // Queue de fabrication vide
            $QueueArray    = "0";
            $ActualCount   = 0;
        }

        $ListIDRow    = "";
        if ($ActualCount != 0) {
            $PlanetID     = $CurrentPlanet['id'];
            for ($QueueID = 0; $QueueID < $ActualCount; $QueueID++) {
                // Each construction queue entry has five fields.
                // [0] building id
                // [1] building level
                // [2] -> Construction duration.
                // [3] -> Expected completion time.
                // [4] -> type d'action
                $BuildArray   = explode (",", $QueueArray[$QueueID]);
                $BuildEndTime = floor($BuildArray[3]);
                $CurrentTime  = floor(time());
                if ($BuildEndTime >= $CurrentTime) {
                    $ListID       = $QueueID + 1;
                    $Element      = $BuildArray[0];
                    $BuildLevel   = $BuildArray[1];
                    $BuildMode    = $BuildArray[4];
                    $BuildTime    = $BuildEndTime - time();
                    $ElementTitle = $lang['tech'][$Element];

                    if ($ListID > 0) {
                        $ListIDRow .= "<tr>";
                        if ($BuildMode == 'build') {
                            $ListIDRow .= "    <td class=\"l\" colspan=\"2\">". $ListID .".: ". $ElementTitle ." ". $BuildLevel ."</td>";
                        } else {
                            $ListIDRow .= "    <td class=\"l\" colspan=\"2\">". $ListID .".: ". $ElementTitle ." ". $BuildLevel ." ". $lang['destroy'] ."</td>";
                        }
                        $ListIDRow .= "    <td class=\"k\">";
                        if ($ListID == 1) {
                            $ListIDRow .= "        <div id=\"blc\" class=\"z\"><span id=\"blc-time\">" . Format::duration($BuildTime) . "</span><br>";
                            $ListIDRow .= BuildingQueueView::actionForm('cancel', (int) $ListID, $lang['DelFirstQueue'], 'blc-cancel') . "</div>";
                            $ListIDRow .= "        <script nonce=\"" . \Xmke\Xnova\Security\ContentSecurityPolicy::nonce() . "\">startBuildCountdown(" . (int) $BuildTime . ");</script>";
                            $ListIDRow .= "        <strong color=\"lime\"><br><font color=\"lime\">". date("j/m H:i:s" ,$BuildEndTime) ."</font></strong>";
                        } else {
                            $ListIDRow .= "        <font color=\"red\">";
                            $ListIDRow .= BuildingQueueView::actionForm('remove', (int) $ListID, $lang['DelFromQueue']) . "</font>";
                        }
                        $ListIDRow .= "    </td>";
                        $ListIDRow .= "</tr>";
                    }
                }
            }
        }

        $RetValue['lenght']    = $ActualCount;
        $RetValue['buildlist'] = $ListIDRow;

        return $RetValue;
    }

    public static function actionForm(string $command, int $listId, string $label, ?string $id = null): string
    {
        return '<form class="xn-link-form"' . ($id !== null ? ' id="' . htmlspecialchars($id) . '"' : '') . ' action="index.php?page=buildings" method="post">'
            . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
            . '<input type="hidden" name="listid" value="' . $listId . '">'
            . '<button class="xn-link" type="submit" name="cmd" value="' . htmlspecialchars($command) . '">'
            . htmlspecialchars($label) . '</button></form>';
    }

    /**
     * Countdown of the building in progress. Only the text of #blc-time changes
     * every second: the "Interrupt" form next to it is static HTML. (The script
     * used to rebuild the form with innerHTML every second, so a click on the
     * button was usually lost because the button was replaced under the cursor.)
     * The cancel form (#blc-cancel) disappears as soon as 0:00:00 is shown; when the countdown
     * ends, the page shows a link and reloads itself.
     */
    public static function script($CallProgram, $languageStrings): string
    {
        $page = json_encode('index.php?page=' . $CallProgram, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $done = json_encode(
            htmlspecialchars($languageStrings['completed'] ?? '') . '<br><a href="index.php?page=' . htmlspecialchars($CallProgram) . '">' . htmlspecialchars($languageStrings['continue'] ?? '') . '</a>',
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        $nonce = \Xmke\Xnova\Security\ContentSecurityPolicy::nonce();
        return <<<HTML
    <script nonce="{$nonce}">
    function startBuildCountdown(seconds) {
        var end = Date.now() + seconds * 1000;
        function pad(value) { return value < 10 ? '0' + value : '' + value; }
        function tick() {
            var label = document.getElementById('blc-time');
            if (!label) { return; }
            var left = Math.round((end - Date.now()) / 1000);
            if (left <= 0) {
                var cancel = document.getElementById('blc-cancel');
                if (cancel) { cancel.hidden = true; }
            }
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
}
