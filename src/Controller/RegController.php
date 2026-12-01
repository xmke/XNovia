<?php

// Page code moved from reg.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\UserText;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\Game\Planet\PlanetFactory;
use Xmke\Xnova\Game\Mailbox;

final class RegController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $game_config, $MustacheEngine;

        Language::load('reg');

        if ($_POST) {
            if (!\Xmke\Xnova\Security\RateLimit::hit(['register:address:' . \Xmke\Xnova\Security\RateLimit::address() => 20], 3600)) {
                \Xmke\Xnova\Security\RateLimit::refuse(3600);
            }
            $errors = 0;
            $errorlist = "";
            foreach (['email', 'planet', 'character', 'passwrd', 'rgt'] as $field) {
                $value = $_POST[$field] ?? '';
                $_POST[$field] = is_string($value) ? $value : '';
            }

        // Registration CAPTCHA

        if ( $game_config['registration_captcha'] == 1 ){
        if (!$_POST['registration_captcha'] || $_POST['registration_captcha'] != $_SESSION['registration_captcha'] ) { $errorlist .= $lang['error_captcha']; $errors++; }
        }

            $_POST['email'] = strip_tags($_POST['email']);
            if (filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errorlist .= "\"" . htmlspecialchars($_POST['email']) . "\" " . $lang['error_mail'];
                $errors++;
            }

            if (!$_POST['planet']) {
                $errorlist .= $lang['error_planet'];
                $errors++;
            }

            if (isset($_POST['hplanet']) && preg_match("/[^\p{L}\p{M}\p{N}_-]/u", $_POST['hplanet']) == 1) {
                $errorlist .= $lang['error_planetnum'];
                $errors++;
            }

            if (!$_POST['character']) {
                $errorlist .= $lang['error_character'];
                $errors++;
            }

            if (mb_strlen($_POST['passwrd'], 'UTF-8') < 4) {
                $errorlist .= $lang['error_password'];
                $errors++;
            }

            if (preg_match('/\A[\p{L}\p{M}\p{N}_-]{1,64}\z/u', $_POST['character']) !== 1) {
                $errorlist .= $lang['error_charalpha'];
                $errors++;
            }

            if ($_POST['rgt'] != 'on') {
                $errorlist .= $lang['error_rgt'];
                $errors++;
            }
            // The username must be free
            $ExistUser = Database::fetch('SELECT `username` FROM {{table}} WHERE `username` = ? LIMIT 1;', 'users', [$_POST['character']]);
            if ($ExistUser) {
                $errorlist .= $lang['error_userexist'];
                $errors++;
            }
            // The e-mail address must be free
            $ExistMail = Database::fetch('SELECT `email` FROM {{table}} WHERE `email` = ? LIMIT 1;', 'users', [$_POST['email']]);
            if ($ExistMail) {
                $errorlist .= $lang['error_emailexist'];
                $errors++;
            }

            if ($errors != 0) {
                Page::message($errorlist, $lang['Register']);
            } else {
                $newpass = $_POST['passwrd'];
                $UserName = UserText::sanitize($_POST['character']);
                $UserEmail = UserText::sanitize($_POST['email']);
                $UserPlanet = UserText::sanitize($_POST['planet']);

                $passwordHash = \Xmke\Xnova\Common\Authentication::hash($newpass);
                // Create the account
                Database::query('INSERT INTO {{table}} SET username=?, email=?, user_lastip=?, id_planet=?, register_time=?, password=?', 'users', [strip_tags($UserName), $UserEmail, $_SERVER['REMOTE_ADDR'], 0, time(), $passwordHash]);
                // Fetch the id of the new account
                $NewUser = Database::fetch('SELECT `id` FROM {{table}} WHERE `username` = ? LIMIT 1;', 'users', [$_POST['character']]);

                $userId = $NewUser['id'];
                // Find a vacant planet slot.
                $LastSettedGalaxyPos = $game_config['LastAssignedGalaxyPos'];
                $LastSettedSystemPos = $game_config['LastAssignedSystemPos'];
                $LastSettedPlanetPos = $game_config['LastAssignedPlanetPos'];

                $Galaxy = 1;
                $System = 1;
                $Planet = 1;
                $newpos_checked = false;

                while (!$newpos_checked) {
                    for ($Galaxy = $LastSettedGalaxyPos; $Galaxy <= MAX_GALAXY_IN_WORLD; $Galaxy++) {
                        for ($System = $LastSettedSystemPos; $System <= MAX_SYSTEM_IN_GALAXY; $System++) {
                            for ($PositionIndex = $LastSettedPlanetPos; $PositionIndex <= 4; $PositionIndex++) {
                                $Planet = round (rand (4, 12));

                                switch ($LastSettedPlanetPos) {
                                    case 1:
                                        $LastSettedPlanetPos += 1;
                                        break;
                                    case 2:
                                        $LastSettedPlanetPos += 1;
                                        break;
                                    case 3:
                                        if ($LastSettedSystemPos == MAX_SYSTEM_IN_GALAXY) {
                                            $LastSettedGalaxyPos += 1;
                                            $LastSettedSystemPos = 1;
                                            $LastSettedPlanetPos = 1;
                                            break;
                                        } else {
                                            $LastSettedPlanetPos = 1;
                                        }
                                        $LastSettedSystemPos += 1;
                                        break;
                                }
                                break;
                            }
                            break;
                        }
                        break;
                    }

                    $QrySelectGalaxy = "SELECT `id` ";
                    $QrySelectGalaxy .= "FROM {{table}} ";
                    $QrySelectGalaxy .= "WHERE ";
                    $QrySelectGalaxy .= "`planet_type` = '1' AND ";
                    $QrySelectGalaxy .= "`galaxy` = ? AND ";
                    $QrySelectGalaxy .= "`system` = ? AND ";
                    $QrySelectGalaxy .= "`planet` = ? ";
                    $QrySelectGalaxy .= "LIMIT 1;";

                    $GalaxyRow = Database::fetch($QrySelectGalaxy, 'planets', [$Galaxy, $System, $Planet]);

                    if (!$GalaxyRow) {
                        PlanetFactory::createPlanet($Galaxy, $System, $Planet, $NewUser['id'], $UserPlanet, true);
                        Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'LastAssignedGalaxyPos\';', 'config', [$LastSettedGalaxyPos]);
                        Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'LastAssignedSystemPos\';', 'config', [$LastSettedSystemPos]);
                        Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'LastAssignedPlanetPos\';', 'config', [$LastSettedPlanetPos]);
                        $newpos_checked = true;
                    }
                }

                // Find the newly created planet, which should have a unique ID.
                $PlanetID = Database::fetch('SELECT `id` FROM {{table}} WHERE `id_owner` = ? LIMIT 1;', 'planets', [$NewUser['id']]);
                // Update the player with their home planet details.
                $QryUpdateUser = "UPDATE {{table}} SET ";
                $QryUpdateUser .= "`id_planet` = ?, ";
                $QryUpdateUser .= "`current_planet` = ?, ";
                $QryUpdateUser .= "`galaxy` = ?, ";
                $QryUpdateUser .= "`system` = ?, ";
                $QryUpdateUser .= "`planet` = ? ";
                $QryUpdateUser .= "WHERE ";
                $QryUpdateUser .= "`id` = ? ";
                $QryUpdateUser .= "LIMIT 1;";

                Database::query($QryUpdateUser, 'users', [$PlanetID["id"], $PlanetID["id"], $Galaxy, $System, $Planet, $NewUser['id']]);
                // Envois d'un message in-game sympa ^^
                $from = $lang['sender_message_ig'];
                $sender = 1;
                $Subject = $lang['subject_message_ig'];
                $message = $lang['text_message_ig'];
                Mailbox::send($userId, $sender, time(), 1, $from, $Subject, $message);

                // Update the registered player count.
                Database::query("UPDATE {{table}} SET `config_value` = `config_value` + '1' WHERE `config_name` = 'users_amount' LIMIT 1;", 'config');

                $Message = $lang['thanksforregistry'];

                Page::message($Message, $lang['reg_welldone']);
            }
        } elseif ( $game_config['registration_captcha'] == 1 ){

        $parse = $lang;
        $_SESSION['captcha_first']= rand(0,50);
        $_SESSION['captcha_second']= rand(0,50);
        $_SESSION['registration_captcha'] = $_SESSION['captcha_first'] + $_SESSION['captcha_second'];

            $parse['servername'] = '<img src="images/xnova.png" align="top" border="0" >';
            $parse['captcha_code'] = "<th>Securite: </th>";
        	$parse['affiche'] = $_SESSION['captcha_first']." + ".$_SESSION['captcha_second']." = <input name='registration_captcha' size='3' maxlength='3' type='text'>";
        	$page = $MustacheEngine->render(Template::get('registry_form'), $parse);

        	}else{

            // Registration form
            $parse = $lang;
        	$parse['captcha_code'] = "";
        	$parse['affiche'] = "";
            $parse['servername'] = '<img src="images/xnova.png" align="top" border="0" >';
            $page = $MustacheEngine->render(Template::get('registry_form'), $parse);
        }
            Page::display($page, $lang['registry'], false);
        
    }
}
