<?php

// Page code moved from admin/mass_message.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Mailbox;

final class MassMessageController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $game_config, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {
        	if ($_POST){
        		if(isset($_GET['mode']) && $_GET['mode'] == "change") {
        			if (isset($_POST["message_text"]) && $_POST["message_text"] != '') {
        				$game_config['message_text'] = $_POST['message_text'];
        			}
        			if (isset($_POST["message_subject"]) && $_POST["message_subject"] != '') {
        				$game_config['message_subject'] = $_POST['message_subject'];
        			}
        			if ($user['authlevel'] == LEVEL_ADMIN) {
        				$senderColor = 'red';
        				$rankLabel = 'Administrator';
        			} elseif ($user['authlevel'] == LEVEL_OPERATOR) {
        				$senderColor = 'skyblue';
        				$rankLabel = 'Operator';
        			} elseif ($user['authlevel'] == LEVEL_MODERATOR) {
        				$senderColor = 'yellow';
        				$rankLabel = 'Moderator';
        			}
        			if ($game_config['message_text'] != '' and $game_config['message_subject']) {
        				$sq      = Database::query("SELECT `id` FROM {{table}} WHERE universe_id = {{universe}}", "users");
        				$Time    = time();
        				// Sender and subject are shown as text (48 characters at most); the text is escaped so
        				// that a moderator cannot put markup into every mailbox, administrators' included.
        				$From    = mb_substr($rankLabel . ' ' . $user['username'], 0, 48);
        				$Subject = mb_substr((string) $game_config['message_subject'], 0, 48);
        				$Message = \Xmke\Xnova\View\Template::render('admin/mass_message', ['color' => $senderColor, 'lines' => Html::lines((string) $game_config['message_text'])]);
        				while ($u = $sq->fetch(PDO::FETCH_BOTH)) {
        					Mailbox::send( $u['id'], $user['id'], $Time, 97, $From, $Subject, $Message);
        				}
        				StaffLog::record('mass_message', StaffLog::TARGET_UNIVERSE, 0, '', $Subject);
        				Page::adminMessage("OK !", "Complete", "lime");
        			}
        		}
        	} else {
        			$parse = $lang + $game_config;
        			$parse['debug'] = ($game_config['debug'] == 1) ? " checked='checked'/":'';
        			$page = $MustacheEngine->render(Template::get('admin/mass_message_body'), $parse);
        			Page::display($page, '', false, true);
        		}
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}
    }
}
