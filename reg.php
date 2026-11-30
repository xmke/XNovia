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

define('INSIDE' , true);
define('INSTALL' , false);
define('DISABLE_IDENTITY_CHECK', true);
require_once dirname(__FILE__) .'/common.php';


includeLang('reg');

function sendpassemail($emailaddress, $password)
{
    global $lang, $MustacheEngine;

    $parse['gameurl'] = GAMEURL;
    $parse['password'] = $password;
    $email = $MustacheEngine->render($lang['mail_welcome'], $parse);
    $status = mymail($emailaddress, $lang['mail_title'], $email);
    return $status;
}

function mymail($to, $title, $body, $from = '')
{
    global $game_config;
    $from = trim($from);

    if (!$from) {
        $from = ADMINEMAIL;
    }

    $rp = ADMINEMAIL;

    $head = '';
    $head .= "MIME-Version: 1.0\r\n";
    $head .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $head .= "Content-Transfer-Encoding: 8bit\r\n";
    $head .= "Date: " . date('r') . " \r\n";
    $head .= "Return-Path: $rp \r\n";
    $head .= "From: $from \r\n";
    $head .= "Sender: $from \r\n";
    $head .= "Reply-To: $from \r\n";
    $head .= "Organization: ". $game_config["game_name"]. " \r\n";
    $head .= "X-Sender: $from \r\n";
    $head .= "X-Priority: 3 \r\n";
    $body = str_replace("\r\n", "\n", $body);
    $body = str_replace("\n", "\r\n", $body);

    return mail($to, $title, $body, $head);
}

if ($_POST) {
    $errors = 0;
    $errorlist = "";
    foreach (['email', 'planet', 'character', 'passwrd', 'rgt'] as $field) {
        $value = $_POST[$field] ?? '';
        $_POST[$field] = is_string($value) ? $value : '';
    }

//si la secu est active

if ( $game_config['secu'] == 1 ){
echo $_session['secu'];
if (!$_POST['secu'] || $_POST['secu'] != $_SESSION['secu'] ) { $errorlist .= $lang['error_secu']; $errors++; }
}

    $_POST['email'] = strip_tags($_POST['email']);
    if (!is_email($_POST['email'])) {
        $errorlist .= "\"" . $_POST['email'] . "\" " . $lang['error_mail'];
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
    // Le meilleur moyen de voir si un nom d'utilisateur est pris c'est d'essayer de l'appeler !!
    $ExistUser = Database::fetch('SELECT `username` FROM {{table}} WHERE `username` = ? LIMIT 1;', 'users', [$_POST['character']]);
    if ($ExistUser) {
        $errorlist .= $lang['error_userexist'];
        $errors++;
    }
    // Si l'on verifiait que l'adresse email n'existe pas encore ???
    $ExistMail = Database::fetch('SELECT `email` FROM {{table}} WHERE `email` = ? LIMIT 1;', 'users', [$_POST['email']]);
    if ($ExistMail) {
        $errorlist .= $lang['error_emailexist'];
        $errors++;
    }

    if ($errors != 0) {
        message ($errorlist, $lang['Register']);
    } else {
        $newpass = $_POST['passwrd'];
        $UserName = CheckInputStrings ($_POST['character']);
        $UserEmail = CheckInputStrings ($_POST['email']);
        $UserPlanet = CheckInputStrings($_POST['planet']);

        $md5newpass = md5($newpass);
        // Creation de l'utilisateur
        Database::query('INSERT INTO {{table}} SET username=?, email=?, user_lastip=?, id_planet=?, register_time=?, password=?', 'users', [strip_tags($UserName), $UserEmail, $_SERVER['REMOTE_ADDR'], 0, time(), $md5newpass]);
        // On cherche le numero d'enregistrement de l'utilisateur fraichement cree
        $NewUser = Database::fetch('SELECT `id` FROM {{table}} WHERE `username` = ? LIMIT 1;', 'users', [$_POST['character']]);
        
        $iduser = $NewUser['id'];
        // Find a vacant planet slot.
        $LastSettedGalaxyPos = $game_config['LastSettedGalaxyPos'];
        $LastSettedSystemPos = $game_config['LastSettedSystemPos'];
        $LastSettedPlanetPos = $game_config['LastSettedPlanetPos'];

        $Galaxy = 1;
        $System = 1;
        $Planet = 1;
        $newpos_checked = false;

        while (!$newpos_checked) {
            for ($Galaxy = $LastSettedGalaxyPos; $Galaxy <= MAX_GALAXY_IN_WORLD; $Galaxy++) {
                for ($System = $LastSettedSystemPos; $System <= MAX_SYSTEM_IN_GALAXY; $System++) {
                    for ($Posit = $LastSettedPlanetPos; $Posit <= 4; $Posit++) {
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
                CreateOnePlanetRecord ($Galaxy, $System, $Planet, $NewUser['id'], $UserPlanet, true);
                Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'LastSettedGalaxyPos\';', 'config', [$LastSettedGalaxyPos]);
                Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'LastSettedSystemPos\';', 'config', [$LastSettedSystemPos]);
                Database::query('UPDATE {{table}} SET `config_value` = ? WHERE `config_name` = \'LastSettedPlanetPos\';', 'config', [$LastSettedPlanetPos]);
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
        SendSimpleMessage($iduser, $sender, time(), 1, $from, $Subject, $message);

        // Update the registered player count.
        Database::query("UPDATE {{table}} SET `config_value` = `config_value` + '1' WHERE `config_name` = 'users_amount' LIMIT 1;", 'config');

        $Message = $lang['thanksforregistry'];
        if (sendpassemail($_POST['email'], "$newpass")) {
            $Message .= " (" . htmlentities($_POST["email"]) . ")";
        } else {
            $Message .= " (" . htmlentities($_POST["email"]) . ")";
            $Message .= "<br><br>" . $lang['error_mailsend'] . " <b>" . $newpass . "</b>";
        }
        message($Message, $lang['reg_welldone']);
    }
} elseif ( $game_config['secu'] == 1 ){

$parse = $lang;
$_SESSION['nombre1']= rand(0,50);
$_SESSION['nombre2']= rand(0,50);
$_SESSION['secu'] = $_SESSION['nombre1'] + $_SESSION['nombre2'];

    $parse['servername'] = '<img src="images/xnova.png" align="top" border="0" >';
    $parse['code_secu'] = "<th>Securite: </th>";
	$parse['affiche'] = $_SESSION['nombre1']." + ".$_SESSION['nombre2']." = <input name='secu' size='3' maxlength='3' type='text'>";
	$page = $MustacheEngine->render(gettemplate('registry_form'), $parse);

	}else{

    // Afficher le formulaire d'enregistrement
    $parse = $lang;
	$parse['code_secu'] = "";
	$parse['affiche'] = "";
    $parse['servername'] = '<img src="images/xnova.png" align="top" border="0" >';
    $page = $MustacheEngine->render(gettemplate('registry_form'), $parse);
}
    display ($page, $lang['registry'], false);

// -----------------------------------------------------------------------------------------------------------
// History version
// 1.0 - Version originelle
// 1.1 - Menage + rangement + utilisation fonction de creation planete nouvelle generation
// 1.2 - Ajout securite activable ou non
