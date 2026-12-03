<?php

// Legacy game code moved from includes/functions: values come from the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\View;

use Xmke\Xnova\Game\Format;

/**
 * Building queue table and its countdown script.
 */
final class BuildingQueueView
{
    public static function render( $CurrentPlanet, $CurrentUser ) {
        global $lang;

        $CurrentQueue = $CurrentPlanet['b_building_id'];
        // Each construction queue entry has five fields: building id, level, duration,
        // expected completion time and type of action.
        $QueueArray  = $CurrentQueue != 0 ? explode(";", $CurrentQueue) : [];
        $ActualCount = count($QueueArray);

        $rows = [];
        foreach ($QueueArray as $QueueID => $entry) {
            $BuildArray   = explode(",", $entry);
            $BuildEndTime = floor($BuildArray[3]);
            if ($BuildEndTime < floor(time())) {
                continue;
            }
            $ListID    = $QueueID + 1;
            $BuildTime = $BuildEndTime - time();
            $first     = $ListID == 1;
            $rows[] = [
                'position' => $ListID,
                'name'     => $lang['tech'][$BuildArray[0]],
                'level'    => $BuildArray[1],
                'destroy'  => $BuildArray[4] == 'build' ? false : $lang['destroy'],
                'first'    => $first,
                'duration' => Format::duration($BuildTime),
                'seconds'  => (int) $BuildTime,
                'end'      => date("j/m H:i:s", $BuildEndTime),
                'form'     => $first
                    ? self::actionForm('cancel', (int) $ListID, $lang['DelFirstQueue'], 'blc-cancel')
                    : self::actionForm('remove', (int) $ListID, $lang['DelFromQueue']),
            ];
        }

        $RetValue['lenght']    = $ActualCount;
        $RetValue['buildlist'] = Template::render('building_queue_rows', ['rows' => $rows]);

        return $RetValue;
    }

    public static function actionForm(string $command, int $listId, string $label, ?string $id = null): string
    {
        return Template::render('building_action_form', ['command' => $command, 'list_id' => $listId, 'label' => $label, 'id' => $id ?? false]);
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
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $done = Template::render('building_queue_done', [
            'completed' => $languageStrings['completed'] ?? '',
            'continue' => $languageStrings['continue'] ?? '',
            'page' => (string) $CallProgram,
        ]);
        return Template::render('building_queue_script', [
            'done' => json_encode($done, $flags),
            'page' => json_encode('index.php?page=' . $CallProgram, $flags),
        ]);
    }
}
