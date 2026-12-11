<?php

// Page code moved from messages.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;
use Xmke\Xnova\Game\Mailbox;

final class MessagesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $messfields;

        if(!isset($user['authlevel'])) {
            header("Location: index.php?page=login");
        }

        Language::load('messages');

        $OwnerID       = isset($_GET['id'])            ? $_GET['id']              : '';
        $MessCategory  = isset($_GET['messcat'])       ? (string) $_GET['messcat'] : '';
        $MessPageMode  = isset($_GET['mode'])          ?  (string)$_GET['mode']   : '';
        $DeleteWhat  = '';
        if ($DeleteWhat != '') {
        	$MessPageMode = "delete";
        }

        $MessageType   = array (100, 0, 1, 2, 3, 4, 5, 15, 99, 97 );
        // Message types only: the category is written back into the page and used as a column key.
        $category = static fn (mixed $value): int => in_array((int) $value, $MessageType, true) && is_numeric($value) ? (int) $value : 100;
        if ($MessCategory !== '') {
            $MessCategory = $category($MessCategory);
        }
        $TitleColor    = array (0 => '#FFFF00', 1 => '#FF6699', 2 => '#FF3300', 3 => '#FF9900', 4 => '#773399', 5 => '#009933', 15 => '#030070', 99 => '#007070', 100 => '#ABABAB', 97 => '#666666');
        $BackGndColor  = array (0 => '#663366', 1 => '#336666', 2 => '#000099', 3 => '#666666', 4 => '#999999', 5 => '#999999', 15 => '#999999', 99 => '#999999', 100 => '#999999', 97 => '#999999');

        // Unread counters per type (users_mnl): read by this page only.
        $user += Database::fetch('SELECT * FROM {{table}} WHERE player_id = ?', 'users_mnl', [$user['id']]) ?? [];
        foreach($MessageType as $MessType){
        	$WaitingMess[$MessType] = $user[$messfields[$MessType]];
        	$TotalMess[$MessType] = 0;
        }

        if ($MessPageMode !== 'write') {
            $counts = Database::query(
                'SELECT message_type, COUNT(*) AS total FROM {{table}} WHERE universe_id = {{universe}} AND message_owner = ? GROUP BY message_type',
                'messages', [$user['id']]
            );
            while ($row = $counts->fetch(PDO::FETCH_ASSOC)) {
                $type = $row['message_type'];
                $TotalMess[$type] = ($TotalMess[$type] ?? 0) + (int) $row['total'];
                $TotalMess[100] += (int) $row['total'];
            }
        }

        	switch ($MessPageMode) {
        		case 'write':
        			// -------------------------------------------------------------------------------------------------------
        			// Envoi d'un messages
        			if ( !is_numeric( $OwnerID ) ) {
        				Page::message($lang['mess_no_ownerid'], $lang['mess_error']);
        			}

                    $OwnerRecord = Database::fetch(
                        'SELECT u.username, g.id_planet, g.galaxy, g.system, g.planet
                 FROM {{table}}users AS u
                 LEFT JOIN {{table}}galaxy AS g ON g.id_planet = u.id_planet AND g.universe_id = {{universe}}
                 WHERE u.universe_id = {{universe}} AND u.id = ? LIMIT 1',
                        '', [(int) $OwnerID]
                    );
                    if ($OwnerRecord === null) {
                        Page::message($lang['mess_no_owner'], $lang['mess_error']);
                    }
                    if ($OwnerRecord['id_planet'] === null) {
                        Page::message($lang['mess_no_ownerpl'], $lang['mess_error']);
                    }

        			$parse["error_label"] = "";
        			$messageSent = false;
        			$error = 0;
        			if ($_POST) {
        				if (!$_POST["subject"]) {
        					$error++;
        					$parse["error_label"] = $lang['mess_no_subject'];
        				}
        				if (!$_POST["text"]) {
        					$error++;
        					$parse["error_label"] = $lang['mess_no_text'];
        				}
        				// Messaging muted by a sanction of the staff.
        				$mutedUntil = $error == 0 ? \Xmke\Xnova\Admin\Sanctions::mutedUntil((int) $user['id']) : 0;
        				if ($mutedUntil > 0) {
        				    \Xmke\Xnova\Common\Language::load('sanctions');
        				    $error++;
        				    $parse['error_label'] = sprintf($lang['sanction_muted'], date('d/m/Y H:i', $mutedUntil));
        				}
        				if ($error == 0 && !\Xmke\Xnova\Security\RateLimit::hit(['message:' . (int) $user['id'] => 30], 600)) {
        					\Xmke\Xnova\Security\RateLimit::refuse(600);
        				}
        				if ($error == 0) {
        					$Owner   = $OwnerID;
        					$Sender  = $user['id'];
        					$From    = $user['username'] ." [".$user['galaxy'].":".$user['system'].":".$user['planet']."]";
        					$Subject = $_POST['subject'];

        					$Message = trim($_POST['text']);

        					Mailbox::send( $Owner, $Sender, '', 1, $From, $Subject, $Message);
        					$messageSent = true;

        				}
        			}
        			$parse["message_sent"] = $messageSent;
        			$parse['message_sent_label']  = $lang['mess_sended'];
        			$parse['error_occured'] = $error > 0;
        			$parse['Send_message']  = $lang['mess_pagetitle'];
        			$parse['Recipient']     = $lang['mess_recipient'];
        			$parse['Subject']       = $lang['mess_subject'];
        			$parse['Message']       = $lang['mess_message'];
        			$parse['characters']    = $lang['mess_characters'];
        			$parse['Envoyer']       = $lang['mess_envoyer'];
        			$parse['id']            = $OwnerID;
        			$parse['to']            = $OwnerRecord['username'] ." [".$OwnerRecord['galaxy'].":".$OwnerRecord['system'].":".$OwnerRecord['planet']."]";
        			$parse['subject']       = (!isset($Subject)) ? $lang['mess_no_subject'] : $Subject ;

        			$page                 = Template::render('messages_pm_form', $parse);

        			break;

        		case 'delete':
        			// -------------------------------------------------------------------------------------------------------
        			// Delete selected messages.
                    $DeleteWhat = $_POST['deletemessages'] ?? $DeleteWhat;
                    if ($DeleteWhat === 'deleteall') {
                        Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND message_owner = ?', 'messages', [$user['id']]);
                    } elseif ($DeleteWhat === 'deletemarked' || $DeleteWhat === 'deleteunmarked') {
                        $ids = [];
                        foreach ($_POST as $field => $answer) {
                            if ($DeleteWhat === 'deletemarked' && $answer === 'on'
                                && preg_match('/^delmes([0-9]+)$/D', $field, $match)) {
                                $ids[] = (int) $match[1];
                            } elseif ($DeleteWhat === 'deleteunmarked' && preg_match('/^showmes([0-9]+)$/D', $field, $match)
                                && !isset($_POST['delmes' . $match[1]])) {
                                $ids[] = (int) $match[1];
                            }
                        }
                        if ($ids !== []) {
                            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
                            Database::query(
                                "DELETE FROM {{table}} WHERE universe_id = {{universe}} AND message_owner = ? AND message_id IN ({$placeholders})",
                                'messages', [$user['id'], ...$ids]
                            );
                        }
                    }
                    $MessCategory = $category($_POST['category'] ?? 100);

        		case 'show':
        			// -------------------------------------------------------------------------------------------------------
        			// Render the messages page.
        			if ($MessCategory == 100) {
        				$UserMessages       = Database::query('SELECT message_id, message_time, message_from, message_subject, message_type, message_sender, message_text FROM {{table}} WHERE universe_id = {{universe}} AND `message_owner` = ? ORDER BY `message_time` DESC;', 'messages', [$user['id']]);
        				$SubUpdateQry  = "";
        				for ($MessType = 0; $MessType < 101; $MessType++) {
        					if ( in_array($MessType, $MessageType) ) {
        						$SubUpdateQry .= Database::identifier($messfields[$MessType]) . " = 0, ";
        					}
        				}
        				// Counters of users_mnl and their total (new_message) of users.
        				$QryUpdateUser  = "UPDATE {{table}}users AS u JOIN {{table}}users_mnl AS um ON um.player_id = u.id SET ";
        				$QryUpdateUser .= rtrim($SubUpdateQry, ', ');
        				$QryUpdateUser .= " WHERE u.universe_id = {{universe}} AND u.id = ?";
        				Database::query($QryUpdateUser, '', [$user['id']]);
        			} else {
        				$UserMessages       = Database::query('SELECT message_id, message_time, message_from, message_subject, message_type, message_sender, message_text FROM {{table}} WHERE universe_id = {{universe}} AND `message_owner` = ? AND `message_type` = ? ORDER BY `message_time` DESC;', 'messages', [$user['id'], $MessCategory]);
        				if ($WaitingMess[$MessCategory] <> '') {
        					$QryUpdateUser  = "UPDATE {{table}}users AS u JOIN {{table}}users_mnl AS um ON um.player_id = u.id SET ";
        					$QryUpdateUser .= Database::identifier($messfields[$MessCategory]) . " = 0, ";
        					$QryUpdateUser .= Database::identifier($messfields[100]) . ' = GREATEST(0, ' . Database::identifier($messfields[100]) . ' - ?) ';
        					$QryUpdateUser .= "WHERE u.universe_id = {{universe}} AND u.id = ?";
        					Database::query($QryUpdateUser, '', [$WaitingMess[$MessCategory], $user['id']]);
        				}
        			}
        			$messages = [];
        			while ($CurMess = $UserMessages->fetch(PDO::FETCH_ASSOC)) {
        				$messages[] = [
        					'id' => (int) $CurMess['message_id'],
        					'date' => date("m-d H:i:s O", $CurMess['message_time']),
        					'from' => stripslashes($CurMess['message_from'] ?? ''),
        					'subject' => stripslashes($CurMess['message_subject'] ?? ''),
        					'sender' => $CurMess['message_sender'],
        					// Players' messages can be answered.
        					'answer' => $CurMess['message_type'] == 1 ? $lang['mess_answer_prefix'] . $CurMess['message_subject'] : false,
        					// Every category together: coloured by type.
        					'background' => $MessCategory == 100 ? $BackGndColor[$CurMess['message_type']] : false,
        					'text' => UserText::message($CurMess),
        				];
        			}
        			$page = Template::render('messages_list', array_replace($lang, ['category' => $MessCategory, 'messages' => $messages]));
        			break;

        		default:
        			$categories = [];
        			foreach ($MessageType as $MessType) {
        				$categories[] = [
        					'type' => $MessType,
        					'label' => $lang['type'][$MessType],
        					'waiting' => $WaitingMess[$MessType],
        					'total' => $TotalMess[$MessType],
        				];
        			}
        			$page = Template::render('messages_overview', array_replace($lang, ['categories' => $categories]));
        			break;
        	}

        	Page::display($page, $lang['mess_pagetitle']);
        
    }
}
