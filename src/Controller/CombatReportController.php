<?php

// Page code moved from combat_report.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

final class CombatReportController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        $open = true;

        	$reportRow = Database::fetch('SELECT id_owner1, id_owner2, attacker_destroyed, report FROM {{table}} WHERE universe_id = {{universe}} AND `rid` = ?;', 'combat_reports', [$_GET["report"] ?? ""]);
        	if ($reportRow === null) {
        		http_response_code(404);
        		exit;
        	}

        	if (($reportRow["id_owner1"] == $user["id"]) or
        		($reportRow["id_owner2"] == $user["id"]) or
        		 $open) {
        		// The attacker destroyed at once only learns that he lost.
        		$lost = $reportRow["id_owner1"] == $user["id"] && $reportRow["attacker_destroyed"] == 1;
        		$Page = \Xmke\Xnova\View\Template::render('combat_report_page', ['report' => $lost ? $lang['cr_attacker_lost'] : stripslashes($reportRow["report"] ?? '')]);

        		echo $Page;
        	}
    }
}
