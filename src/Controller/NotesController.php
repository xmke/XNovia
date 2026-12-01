<?php

// Page code moved from notes.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class NotesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        $a = isset($_GET['a']) ? $_GET['a'] : "";
        $n = isset($_GET['n']) ? intval($_GET['n']) : 0;
        $s = isset($_POST['s']) ? $_POST['s'] : "";

        $lang['Please_Wait'] = "Patientez...";

        //lenguaje
        Language::load('notes');

        $lang['PHP_SELF'] = 'index.php?page=notes';

        if($s == 1 || $s == 2){//Edicion y agregar notas

        	$time = time();
        	// Priority 0 (unimportant) to 2 (important); the title column holds 32 characters.
        	$priority = min(2, max(0, \Xmke\Xnova\Http\Request::int('u', 1, 'post')));
        	$title = is_string($_POST['title'] ?? null) && trim($_POST['title']) !== '' ? mb_substr(strip_tags($_POST['title']), 0, 32) : $lang['NoTitle'];
        	$text = is_string($_POST['text'] ?? null) && trim($_POST['text']) !== '' ? strip_tags($_POST['text']) : $lang['NoText'];

        	if($s ==1){
        		Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, owner=?, time=?, priority=?, title=?, text=?', "notes", [$user['id'], $time, $priority, $title, $text]);
        		Page::message($lang['NoteAdded'], $lang['Please_Wait']);
        	}elseif($s == 2){
        		/* The edited note must belong to the player */
        		$id = isset($_POST['n']) ? intval($_POST['n']) : 0;

                $updated = Database::query(
                    'UPDATE {{table}} SET time=?, priority=?, title=?, text=? WHERE universe_id = {{universe}} AND id=? AND owner=?',
                    'notes', [$time, $priority, $title, $text, $id, $user['id']]
                );
                if ($updated->rowCount() === 0) {
                    Page::message($lang['notpossiblethisway'], $lang['Notes']);
                }
        		Page::message($lang['NoteUpdated'], $lang['Please_Wait']);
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
                    "DELETE FROM {{table}} WHERE universe_id = {{universe}} AND owner = ? AND id IN ({$placeholders})",
                    'notes', [$user['id'], ...$ids]
                )->rowCount();
            }
        	if ($deleted) {
        		$mes = ($deleted == 1) ? $lang['NoteDeleted'] : $lang['NoteDeleteds'];
        		Page::message($mes, $lang['Please_Wait']);
        	} else {
        		header("Location: index.php?page=notes");
        	}

        }else{// No form submitted
        	if($a == 1){// Create a new note
        		/* New note form */

        		$parse = $lang;

        		$parse['c_Options'] = "<option value=2 selected=selected>{$lang['Important']}</option>
			  <option value=1>{$lang['Normal']}</option>
			  <option value=0>{$lang['Unimportant']}</option>";

        		$parse['cntChars'] = '0';
        		$parse['TITLE'] = $lang['Createnote'];
        		$parse['text'] = '';
        		$parse['title'] = '';
        		$parse['inputs'] = '<input type=hidden name=s value=1>';

        		$page = $MustacheEngine->render(Template::get('notes_form'), $parse);

        		Page::display($page,$lang['Notes'],false);

        	}
        	elseif($a == 2){//editar
        		/* Note display and edit form */
        		$note = Database::fetch('SELECT id, title, text, priority FROM {{table}} WHERE universe_id = {{universe}} AND owner=? AND id=?', 'notes', [$user['id'], $n]);

        		if(!$note){ Page::message($lang['notpossiblethisway'], $lang['Error']); }

        		$cntChars = mb_strlen($note['text'] ?? '', 'UTF-8');

        		$SELECTED = [0 => '', 1 => '', 2 => ''];
        		$SELECTED[(int) $note['priority']] = ' selected="selected"';

        		$parse = array_merge($note,$lang);

        		$parse['c_Options'] = "<option value=2{$SELECTED[2]}>{$lang['Important']}</option>
			  <option value=1{$SELECTED[1]}>{$lang['Normal']}</option>
			  <option value=0{$SELECTED[0]}>{$lang['Unimportant']}</option>";

        		$parse['cntChars'] = $cntChars;
        		$parse['TITLE'] = $lang['Editnote'];
        		$parse['inputs'] = '<input type=hidden name=s value=2><input type=hidden name=n value='.$note['id'].'>';

        		$page = $MustacheEngine->render(Template::get('notes_form'), $parse);

        		Page::display($page,$lang['Notes'],false);

        	}
        	else{//default

        		$notes_query = Database::query("SELECT id, time, priority, title, CHAR_LENGTH(COALESCE(text, '')) AS text_length FROM {{table}} WHERE universe_id = {{universe}} AND owner=? ORDER BY time DESC", 'notes', [$user['id']]);
        		// List of the player's notes
        		$count = 0;
        		$parse=$lang;
        		$list = "";
        		while($note = $notes_query->fetch(PDO::FETCH_BOTH)){
        			$count++;
        			// Title colour depends on the priority
        			if($note["priority"] == 0){ $parse['NOTE_COLOR'] = "lime";}//Importante
        			elseif($note["priority"] == 1){ $parse['NOTE_COLOR'] = "yellow";}//Normal
        			elseif($note["priority"] == 2){ $parse['NOTE_COLOR'] = "red";}// Unimportant

        			//fragmento de template
        			$parse['NOTE_ID'] = $note['id'];
        			$parse['NOTE_TIME'] = date("Y-m-d h:i:s",$note["time"]);
        			$parse['NOTE_TITLE'] = $note['title'];
        			$parse['NOTE_TEXT'] = $note['text_length'];

        			$list .= $MustacheEngine->render(Template::get('notes_body_entry'), $parse);

        		}

        		if($count == 0){
        			$list .= "<tr><th colspan=4>{$lang['ThereIsNoNote']}</th>\n";
        		}

        		$parse = $lang;
        		$parse['BODY_LIST'] = $list;
        		//fragmento de template
        		$page = $MustacheEngine->render(Template::get('notes_body'), $parse);

        		Page::display($page,$lang['Notes'],false);
        	}
        }
    }
}
