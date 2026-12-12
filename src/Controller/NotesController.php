<?php

// Notes of the player: list, add, edit, delete. Values come from requests and the database as
// strings, so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class NotesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;
        $a = $_GET['a'] ?? '';
        $s = $_POST['s'] ?? '';
        $lang['Please_Wait'] = 'Patientez...';
        Language::load('notes');
        $lang['PHP_SELF'] = 'index.php?page=notes';

        if ($s == 1 || $s == 2) {
            // Priority 0 (unimportant) to 2 (important); the title column holds 32 characters.
            $priority = min(2, max(0, \Xmke\Xnova\Http\Request::int('u', 1, 'post')));
            $title = is_string($_POST['title'] ?? null) && trim($_POST['title']) !== '' ? mb_substr(strip_tags($_POST['title']), 0, 32) : $lang['NoTitle'];
            $text = is_string($_POST['text'] ?? null) && trim($_POST['text']) !== '' ? strip_tags($_POST['text']) : $lang['NoText'];
            if ($s == 1) {
                Database::query('INSERT INTO {{table}} SET universe_id = {{universe}}, owner=?, time=?, priority=?, title=?, text=?', 'notes', [$user['id'], time(), $priority, $title, $text]);
                Page::message($lang['NoteAdded'], $lang['Please_Wait']);
            }
            // The edited note must belong to the player.
            $updated = Database::query('UPDATE {{table}} SET time=?, priority=?, title=?, text=? WHERE universe_id = {{universe}} AND id=? AND owner=?', 'notes', [time(), $priority, $title, $text, intval($_POST['n'] ?? 0), $user['id']]);
            if ($updated->rowCount() === 0) {
                Page::message($lang['notpossiblethisway'], $lang['Notes']);
            }
            Page::message($lang['NoteUpdated'], $lang['Please_Wait']);
        }
        if ($_POST) {
            $ids = [];
            foreach ($_POST as $field => $answer) {
                if ($answer === 'y' && preg_match('/^delmes([0-9]+)$/D', $field, $match)) {
                    $ids[] = (int) $match[1];
                }
            }
            $deleted = $ids === [] ? 0 : Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND owner = ? AND id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', 'notes', [$user['id'], ...$ids])->rowCount();
            if ($deleted) {
                Page::message($deleted == 1 ? $lang['NoteDeleted'] : $lang['NoteDeleteds'], $lang['Please_Wait']);
            }
            header('Location: index.php?page=notes');
            return;
        }
        if ($a == 1) {
            $form = ['priorities' => self::priorities(2), 'cntChars' => '0', 'TITLE' => $lang['Createnote'], 'text' => '', 'title' => '', 'form_mode' => 1, 'note_id' => false] + $lang;
            Page::display(Template::render('notes_form', $form), $lang['Notes'], false);
        }
        if ($a == 2) {
            $note = Database::fetch('SELECT id, title, text, priority FROM {{table}} WHERE universe_id = {{universe}} AND owner=? AND id=?', 'notes', [$user['id'], isset($_GET['n']) ? intval($_GET['n']) : 0]);
            if (!$note) {
                Page::message($lang['notpossiblethisway'], $lang['Error']);
            }
            $form = ['priorities' => self::priorities((int) $note['priority']), 'cntChars' => mb_strlen($note['text'] ?? '', 'UTF-8'), 'TITLE' => $lang['Editnote'], 'form_mode' => 2, 'note_id' => $note['id']] + array_merge($note, $lang);
            Page::display(Template::render('notes_form', $form), $lang['Notes'], false);
        }
        $list = '';
        $entry = $lang;
        foreach (Database::fetchAll("SELECT id, time, priority, title, CHAR_LENGTH(COALESCE(text, '')) AS text_length FROM {{table}} WHERE universe_id = {{universe}} AND owner=? ORDER BY time DESC", 'notes', [$user['id']]) as $note) {
            // Title colour by priority: unimportant, normal, important.
            if (isset([0 => 'lime', 1 => 'yellow', 2 => 'red'][$note['priority']])) {
                $entry['NOTE_COLOR'] = [0 => 'lime', 1 => 'yellow', 2 => 'red'][$note['priority']];
            }
            [$entry['NOTE_ID'], $entry['NOTE_TIME'], $entry['NOTE_TITLE'], $entry['NOTE_TEXT']] = [$note['id'], date('Y-m-d h:i:s', $note['time']), $note['title'], $note['text_length']];
            $list .= Template::render('notes_body_entry', $entry);
        }
        Page::display(Template::render('notes_body', ['BODY_LIST' => $list] + $lang), $lang['Notes'], false);
    }

    /** Options of the priority list. */
    private static function priorities(int $selected): array
    {
        global $lang;
        return array_map(static fn (int $value): array => ['value' => $value, 'label' => $lang[[2 => 'Important', 1 => 'Normal', 0 => 'Unimportant'][$value]], 'selected' => $selected === $value], [2, 1, 0]);
    }
}
