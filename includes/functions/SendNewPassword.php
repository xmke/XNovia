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

  function sendnewpassword($mail){

	$ExistMail = Database::fetch('SELECT `email` FROM {{table}} WHERE `email` = ? LIMIT 1;', 'users', [$mail]);

    if (empty($ExistMail['email']))	{
	   message('L\'adresse n\'existe pas !','Erreur');
	}

	else{
	//Characters allowed in the new password.
    $Caracters="aazertyuiopqsdfghjklmwxcvbnAZERTYUIOPQSDFGHJKLMWXCVBN1234567890";

    $Count=strlen($Caracters);

    $NewPass="";
    $Taille=6;


     for($i=0;$i<$Taille;$i++){

      $CaracterBoucle=random_int(0,$Count-1);

      $NewPass=$NewPass.substr($Caracters,$CaracterBoucle,1);
      }

    //Et un nouveau mot de passe tout chaud ^^

    //On va maintenant l'envoyer au destinataire
    $Title = "XNova : Nouveau mot de passe";
    $Body = "Voici votre nouveau mot de passe : ";
    $Body .= $NewPass;

    mail($mail, $Title, $Body, ['MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => '8bit']);

    //Update the password in the database after sending the email.

    $NewPassSql = md5($NewPass);

    $QryPassChange = "UPDATE {{table}} SET ";
    $QryPassChange .= "`password` =? ";
    $QryPassChange .= "WHERE `email`=? LIMIT 1;";

    Database::query($QryPassChange, 'users', [$NewPassSql, $mail]);


    }



	}



?>
