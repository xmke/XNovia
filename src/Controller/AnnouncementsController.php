<?php

// Page code moved from announcements.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Game\Format;

final class AnnouncementsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $planetrow, $lang;

        // Classified ads: players offer resources in exchange for others.
        $resourceFields = ['metal_offered', 'crystal_offered', 'deuterium_offered', 'metal_wanted', 'crystal_wanted', 'deuterium_wanted'];
        $action = (string) ($_GET['action'] ?? '');

        if ($action === 'delete' && Request::isPost()) {
            Database::query('DELETE FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND user = ?', 'announcements', [(int) ($_POST['id'] ?? 0), $user['username']]);
            header('Location: index.php?page=announcements', true, 303);
            exit;
        }

        if ($action === 'add' && Request::isPost()) {
            $amounts = [];
            foreach ($resourceFields as $field) {
                $amounts[] = max(0, (int) filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]));
            }
            if (array_sum($amounts) === 0) {
                Page::message($lang['ann_invalid'] . '<br><br><a href="index.php?page=announcements">' . $lang['ann_back'] . '</a>', $lang['ann_title']);
            }
            Database::query(
                'INSERT INTO {{table}} SET universe_id = {{universe}}, user = ?, galaxy = ?, `system` = ?, metal_offered = ?, crystal_offered = ?, deuterium_offered = ?,
         metal_wanted = ?, crystal_wanted = ?, deuterium_wanted = ?',
                'announcements', [$user['username'], $planetrow['galaxy'], $planetrow['system'], ...$amounts]
            );
            Page::message($lang['ann_saved'] . '<br><br><a href="index.php?page=announcements">' . $lang['ann_back'] . '</a>', $lang['ann_title']);
        }

        if ($action === 'add') {
            $rows = '';
            foreach (['offered' => $lang['ann_offered'], 'wanted' => $lang['ann_wanted']] as $kind => $label) {
                $rows .= '<tr><td class="c" colspan="2"><b>' . $label . '</b></td></tr>';
                foreach (['metal' => $lang['Metal'], 'crystal' => $lang['Crystal'], 'deuterium' => $lang['Deuterium']] as $material => $name) {
                    $rows .= '<tr><th>' . $name . '</th><th><input type="number" min="0" value="0" name="' . $material . '_' . $kind . '"></th></tr>';
                }
            }
            $page = '<br><form action="index.php?page=announcements&action=add" method="post"><table width="600">'
                . '<tr><td class="c" colspan="2"><b>' . $lang['ann_add'] . '</b></td></tr>' . $rows
                . '<tr><th colspan="2"><input type="submit" value="' . Html::escape($lang['ann_send']) . '"></th></tr></table></form>';
            Page::display($page, $lang['ann_add']);
        }

        $announcements = Database::query(
            'SELECT id, user, galaxy, `system`, metal_offered, crystal_offered, deuterium_offered, metal_wanted, crystal_wanted, deuterium_wanted
     FROM {{table}} WHERE universe_id = {{universe}} ORDER BY id DESC LIMIT 200',
            'announcements'
        );
        $page = '<br><table width="600">'
            . '<tr><td class="c" colspan="10">' . $lang['ann_title'] . '</td></tr>'
            . '<tr><th colspan="3">' . $lang['ann_delivery'] . '</th><th colspan="3">' . $lang['ann_offered'] . '</th><th colspan="3">' . $lang['ann_wanted'] . '</th><th>' . $lang['ann_action'] . '</th></tr>'
            . '<tr><th>' . $lang['ann_seller'] . '</th><th>' . $lang['ann_galaxy'] . '</th><th>' . $lang['ann_system'] . '</th>'
            . str_repeat('<th>' . $lang['Metal'] . '</th><th>' . $lang['Crystal'] . '</th><th>' . $lang['Deuterium'] . '</th>', 2) . '<th></th></tr>';
        while ($ad = $announcements->fetch(PDO::FETCH_ASSOC)) {
            $page .= '<tr><th>' . Html::escape($ad['user']) . '</th><th>' . (int) $ad['galaxy'] . '</th><th>' . (int) $ad['system'] . '</th>';
            foreach ($resourceFields as $field) {
                $page .= '<th>' . Format::number($ad[$field]) . '</th>';
            }
            $page .= '<th>';
            if ($ad['user'] === $user['username']) {
                $page .= '<form action="index.php?page=announcements&action=delete" method="post"><input type="hidden" name="id" value="' . (int) $ad['id'] . '">'
                    . '<input type="submit" value="' . Html::escape($lang['ann_delete']) . '"></form>';
            }
            $page .= '</th></tr>';
        }
        $page .= '<tr><th colspan="10"><a href="index.php?page=announcements&action=add">' . $lang['ann_add'] . '</a></th></tr></table>';

        Page::display($page, $lang['ann_title'], false);
        
    }
}
