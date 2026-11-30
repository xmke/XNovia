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
require_once dirname(__FILE__) .'/common.php';


$a = isset($_GET['a']) ? $_GET['a'] : "";
$n = isset($_GET['n']) ? intval($_GET['n']) : 0;
$s = isset($_POST['s']) ? $_POST['s'] : "";

$lang['Please_Wait'] = "Patientez...";

//lenguaje
includeLang('notes');

$lang['PHP_SELF'] = 'notes.php';

if($s == 1 || $s == 2){//Edicion y agregar notas

	$time = time();
	$priority = ($_POST["u"]) ? strip_tags($_POST["u"]) : $lang['NoTitle'];
	$title = ($_POST["title"]) ? strip_tags($_POST["title"]) : $lang['NoTitle'];
	$text = ($_POST["text"]) ? strip_tags($_POST["text"]) : $lang['NoText'];

	if($s ==1){
		Database::query('INSERT INTO {{table}} SET owner=?, time=?, priority=?, title=?, text=?', "notes", [$user['id'], $time, $priority, $title, $text]);
		message($lang['NoteAdded'], $lang['Please_Wait'],'notes.php',"3");
	}elseif($s == 2){
		/*
		  pequeño query para averiguar si la nota que se edita es del propio jugador
		*/
		$id = isset($_POST['n']) ? intval($_POST['n']) : 0;

        $updated = Database::query(
            'UPDATE {{table}} SET time=?, priority=?, title=?, text=? WHERE id=? AND owner=?',
            'notes', [$time, $priority, $title, $text, $id, $user['id']]
        );
        if ($updated->rowCount() === 0) {
            message($lang['notpossiblethisway'], $lang['Notes']);
        }
		message($lang['NoteUpdated'], $lang['Please_Wait'], 'notes.php', "3");
	}

}
elseif($_POST){//Borrar

    $ids = [];
    foreach ($_POST as $field => $answer) {
        if ($answer === 'y' && preg_match('/^delmes([0-9]+)$/D', $field, $match)) {
            $ids[] = (int) $match[1];
        }
    }
    $deleted = 0;
    if ($ids !== []) {
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $deleted = Database::query(
            "DELETE FROM {{table}} WHERE owner = ? AND id IN ({$placeholders})",
            'notes', [$user['id'], ...$ids]
        )->rowCount();
    }
	if ($deleted) {
		$mes = ($deleted == 1) ? $lang['NoteDeleted'] : $lang['NoteDeleteds'];
		message($mes,$lang['Please_Wait'],'notes.php',"3");
	} else {
		header("Location: notes.php");
	}

}else{//sin post...
	if($a == 1){//crear una nueva nota.
		/*
		  Formulario para crear una nueva nota.
		*/

		$parse = $lang;

		$parse['c_Options'] = "<option value=2 selected=selected>{$lang['Important']}</option>
			  <option value=1>{$lang['Normal']}</option>
			  <option value=0>{$lang['Unimportant']}</option>";

		$parse['cntChars'] = '0';
		$parse['TITLE'] = $lang['Createnote'];
		$parse['text'] = '';
		$parse['title'] = '';
		$parse['inputs'] = '<input type=hidden name=s value=1>';

		$page = $MustacheEngine->render(gettemplate('notes_form'), $parse);

		display($page,$lang['Notes'],false);

	}
	elseif($a == 2){//editar
		/*
		  Formulario donde se puestra la nota y se puede editar.
		*/
		$note = Database::fetch('SELECT id, title, text, priority FROM {{table}} WHERE owner=? AND id=?', 'notes', [$user['id'], $n]);

		if(!$note){ message($lang['notpossiblethisway'],$lang['Error']); }

		$cntChars = mb_strlen($note['text'] ?? '', 'UTF-8');

		$SELECTED[$note['priority']] = ' selected="selected"';

		$parse = array_merge($note,$lang);

		$parse['c_Options'] = "<option value=2{$SELECTED[2]}>{$lang['Important']}</option>
			  <option value=1{$SELECTED[1]}>{$lang['Normal']}</option>
			  <option value=0{$SELECTED[0]}>{$lang['Unimportant']}</option>";

		$parse['cntChars'] = $cntChars;
		$parse['TITLE'] = $lang['Editnote'];
		$parse['inputs'] = '<input type=hidden name=s value=2><input type=hidden name=n value='.$note['id'].'>';

		$page .= $MustacheEngine->render(gettemplate('notes_form'), $parse);

		display($page,$lang['Notes'],false);

	}
	else{//default

		$notes_query = Database::query("SELECT id, time, priority, title, CHAR_LENGTH(COALESCE(text, '')) AS text_length FROM {{table}} WHERE owner=? ORDER BY time DESC", 'notes', [$user['id']]);
		//Loop para crear la lista de notas que el jugador tiene
		$count = 0;
		$parse=$lang;
		$list = "";
		while($note = $notes_query->fetch(PDO::FETCH_BOTH)){
			$count++;
			//Colorea el titulo dependiendo de la prioridad
			if($note["priority"] == 0){ $parse['NOTE_COLOR'] = "lime";}//Importante
			elseif($note["priority"] == 1){ $parse['NOTE_COLOR'] = "yellow";}//Normal
			elseif($note["priority"] == 2){ $parse['NOTE_COLOR'] = "red";}//Sin importancia

			//fragmento de template
			$parse['NOTE_ID'] = $note['id'];
			$parse['NOTE_TIME'] = date("Y-m-d h:i:s",$note["time"]);
			$parse['NOTE_TITLE'] = $note['title'];
			$parse['NOTE_TEXT'] = $note['text_length'];

			$list .= $MustacheEngine->render(gettemplate('notes_body_entry'), $parse);

		}

		if($count == 0){
			$list .= "<tr><th colspan=4>{$lang['ThereIsNoNote']}</th>\n";
		}

		$parse = $lang;
		$parse['BODY_LIST'] = $list;
		//fragmento de template
		$page = $MustacheEngine->render(gettemplate('notes_body'), $parse);

		display($page,$lang['Notes'],false);
	}
}