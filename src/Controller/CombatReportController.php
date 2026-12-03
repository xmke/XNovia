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
        		$Page  = "<html>";
        		$Page .= "<head>";
        		$Page .= "<link rel=\"stylesheet\" type=\"text/css\" href=\"" . DEFAULT_SKINPATH . "formate.css\">";
        		$Page .= "<meta http-equiv=\"content-type\" content=\"text/html; charset=UTF-8\" />";
        		$Page .= "</head>";
        		$Page .= "<body>";
        		$Page .= "<center>";
        		$Page .= "<table width=\"99%\">";
        		$Page .= "<tr>";
        		if (($reportRow["id_owner1"] == $user["id"]) and
        			($reportRow["attacker_destroyed"] == 1)) {
        			$Page .= "<td>" . $lang['cr_attacker_lost'] . "</td>";
        					} else {
        			$Page .= "<td>". stripslashes($reportRow["report"] ?? '') ."</td>";
        		}
        		$Page .= "</tr>";
        		$Page .= "</table>";
        		$Page .= "</center>";
        		$Page .= "</body>";
        		$Page .= "</html>";

        		echo $Page;
        	}
    }
}
