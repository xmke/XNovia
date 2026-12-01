<?php

// Page code moved from admin/panel.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;

final class PanelController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine, $resource;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR, LEVEL_MODERATOR))) {

            Language::load('admin/adminpanel');

            $PanelMainTPL = Template::get('admin/admin_panel_main');

            $parse                  = $lang;
            $parse['adm_sub_form1'] = "";
            $parse['adm_sub_form2'] = "";
            $parse['adm_sub_form3'] = "";

            // Render the templates.
            if (($_POST['result'] ?? '') === 'usr_level') {
                Csrf::requirePost();
                $player = $_POST['player'] ?? null;
                $level = filter_var($_POST['authlvl'] ?? null, FILTER_VALIDATE_INT);
                if (!is_string($player) || $player === '' || !in_array($level, [LEVEL_PLAYER, LEVEL_MODERATOR, LEVEL_OPERATOR, LEVEL_ADMIN], true)) {
                    http_response_code(400);
                    exit;
                }
                $changed = Database::query(
                    'UPDATE {{table}} AS target JOIN {{table}} AS actor ON actor.id = ?
             SET target.authlevel = ?
             WHERE target.universe_id = {{universe}} AND actor.universe_id = {{universe}} AND target.username = ? AND target.id <> actor.id
             AND actor.authlevel >= ? AND target.authlevel < actor.authlevel AND ? < actor.authlevel',
                    'users', [$user['id'], $level, $player, LEVEL_MODERATOR, $level]
                );
                if ($changed->rowCount() !== 1) {
                    http_response_code(403);
                    exit;
                }
                header('Location: index.php?page=admin/panel&action=usr_level', true, 303);
                exit;
            }
            if (isset($_GET['result'])) {

                switch ($_GET['result']){
                    case 'usr_search':
                        $pattern = (string) ($_GET['player'] ?? '');
                        $SelUser = Database::fetch('SELECT u.*, a.email FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE u.universe_id = {{universe}} AND u.`username` LIKE ? LIMIT 1;', '', [Database::containsPattern($pattern)]);
                        if ($SelUser === null) {
                            Page::adminMessage($lang['adm_no_user'] ?? 'No matching player.', $lang['adm_panel_title'] ?? 'Error');
                        }
                        $MatchedUserHome = Database::fetch('SELECT `name` FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$SelUser['id_planet']]);

                        $bloc                   = $lang;
                        $bloc['answer1']        = $SelUser['id'];
                        $bloc['answer2']        = $SelUser['username'];
                        $bloc['answer3']        = $SelUser['user_lastip'];
                        $bloc['answer4']        = $SelUser['email'];
                        $bloc['answer5']        = $lang['adm_usr_level'][ $SelUser['authlevel'] ];
                        $bloc['answer6']        = "[".$SelUser['id_planet']."] ".Html::escape($MatchedUserHome['name']);
                        $bloc['answer7']        = "[".$SelUser['galaxy'].":".$SelUser['system'].":".$SelUser['planet']."] ";
                        $SubPanelTPL            = Template::get('admin/admin_panel_asw1');
                        $parse['adm_sub_form2'] = $MustacheEngine->render( $SubPanelTPL, $bloc );
                        break;

                    case 'usr_data':
                        $pattern = (string) ($_GET['player'] ?? '');
                        $SelUser = Database::fetch('SELECT u.*, a.email FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE u.universe_id = {{universe}} AND u.`username` LIKE ? LIMIT 1;', '', [Database::containsPattern($pattern)]);
                        if ($SelUser === null) {
                            Page::adminMessage($lang['adm_no_user'] ?? 'No matching player.', $lang['adm_panel_title'] ?? 'Error');
                        }
                        $MatchedUserHome = Database::fetch('SELECT `name` FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$SelUser['id_planet']]);

                        $bloc                    = $lang;
                        $bloc['answer1']         = $SelUser['id'];
                        $bloc['answer2']         = $SelUser['username'];
                        $bloc['answer3']         = $SelUser['user_lastip'];
                        $bloc['answer4']         = $SelUser['email'];
                        $bloc['answer5']         = $lang['adm_usr_level'][ $SelUser['authlevel'] ];
                        $bloc['answer6']         = "[".$SelUser['id_planet']."] ".Html::escape($MatchedUserHome['name']);
                        $bloc['answer7']         = "[".$SelUser['galaxy'].":".$SelUser['system'].":".$SelUser['planet']."] ";
                        $SubPanelTPL             = Template::get('admin/admin_panel_asw1');
                        $parse['adm_sub_form1']  = $MustacheEngine->render( $SubPanelTPL, $bloc );

                        $parse['adm_sub_form2']  = "<table><tbody>";
                        $parse['adm_sub_form2'] .= "<tr><td colspan=\"4\" class=\"c\">".$lang['adm_colony']."</td></tr>";
                        $MatchedUserColony = Database::query('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `id_owner` = ? ORDER BY `galaxy` ASC, `planet` ASC, `system` ASC, `planet_type` ASC;', 'planets', [$SelUser['id']]);
                        while ( $Colony = $MatchedUserColony->fetch(PDO::FETCH_ASSOC) ) {
                            if ($Colony['id'] != $SelUser['id_planet']) {
                                $parse['adm_sub_form2'] .= "<tr><th>".$Colony['id']."</th>";
                                $parse['adm_sub_form2'] .= "<th>". (($Colony['planet_type'] == 1) ? $lang['adm_planet'] : $lang['adm_moon'] ) ."</th>";
                                $parse['adm_sub_form2'] .= "<th>[".$Colony['galaxy'].":".$Colony['system'].":".$Colony['planet']."]</th>";
                                $parse['adm_sub_form2'] .= "<th>".Html::escape($Colony['name'])."</th></tr>";
                            }
                        }
                        $parse['adm_sub_form2'] .= "</tbody></table>";

                        $parse['adm_sub_form3']  = "<table><tbody>";
                        $parse['adm_sub_form3'] .= "<tr><td colspan=\"4\" class=\"c\">".$lang['adm_technos']."</td></tr>";
                        for ($Item = 100; $Item <= 199; $Item++) {
                            if (isset($resource[$Item]) && $resource[$Item] != "") {
                                $parse['adm_sub_form3'] .= "<tr><th>".$lang['tech'][$Item]."</th>";
                                $parse['adm_sub_form3'] .= "<th>".$SelUser[$resource[$Item]]."</th></tr>";
                            }
                        }
                        $parse['adm_sub_form3'] .= "</tbody></table>";
                        break;

                    case 'usr_level':
                        http_response_code(405);
                        header('Allow: POST');
                        exit;

                    case 'ip_search':
                        $pattern = isset($_GET['ip']) ? $_GET['ip'] : '';
                        $SelUser    = Database::query('SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND `user_lastip` = ? LIMIT 10;', 'users', [$pattern]);
                        $bloc                   = $lang;
                        $bloc['adm_this_ip']    = $pattern;
                        $bloc['adm_plyer_lst'] = "";
                        while ( $MatchedUser = $SelUser->fetch(PDO::FETCH_ASSOC) ) {
                            $MatchedUserHome = Database::fetch('SELECT `name` FROM {{table}} WHERE universe_id = {{universe}} AND `id` = ?;', 'planets', [$MatchedUser['id_planet']]);
                            $bloc['adm_plyer_lst'] .= "<tr><th>".Html::escape($MatchedUser['username'])."</th><th>[".$MatchedUser['galaxy'].":".$MatchedUser['system'].":".$MatchedUser['planet']."] ".Html::escape($MatchedUserHome['name'])."</th></tr>";
                        }
                        $SubPanelTPL            = Template::get('admin/admin_panel_asw2');
                        $parse['adm_sub_form2'] = $MustacheEngine->render( $SubPanelTPL, $bloc );
                        break;
                    default:
                        break;
                }
            }

            // Process form submissions.
            if (isset($_GET['action'])) {
                $bloc = $lang;

                $bloc['csrf_token'] = Csrf::token();

                switch ($_GET['action']){
                    case 'usr_search':
                        $SubPanelTPL            = Template::get('admin/admin_panel_frm1');
                        break;

                    case 'usr_data':
                        $SubPanelTPL            = Template::get('admin/admin_panel_frm4');
                        break;

                    case 'usr_level':
                        $bloc['adm_level_lst'] = '';
                        for ($Lvl = LEVEL_PLAYER; $Lvl < (int) $user['authlevel']; $Lvl++) {
                            $bloc['adm_level_lst'] .= "<option value=\"". $Lvl ."\">". $lang['adm_usr_level'][ $Lvl ] ."</option>";
                        }
                        $SubPanelTPL       = Template::get('admin/admin_panel_frm3');
                        break;

                    case 'ip_search':
                        $SubPanelTPL            = Template::get('admin/admin_panel_frm2');
                        break;

                    default:
                        break;
                }
                $parse['adm_sub_form2'] = $MustacheEngine->render( $SubPanelTPL, $bloc );
            }

            $page = $MustacheEngine->render( $PanelMainTPL, $parse );
            Page::display( $page, $lang['panel_mainttl'], false, true );
        } else {
            Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        
    }
}
