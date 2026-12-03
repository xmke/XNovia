<?php

// Page code moved from announcements.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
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
                Page::message(Template::render('announcements', ['notice' => $lang['ann_invalid']] + $lang), $lang['ann_title']);
            }
            Database::query(
                'INSERT INTO {{table}} SET universe_id = {{universe}}, user = ?, galaxy = ?, `system` = ?, metal_offered = ?, crystal_offered = ?, deuterium_offered = ?,
         metal_wanted = ?, crystal_wanted = ?, deuterium_wanted = ?',
                'announcements', [$user['username'], $planetrow['galaxy'], $planetrow['system'], ...$amounts]
            );
            Page::message(Template::render('announcements', ['notice' => $lang['ann_saved']] + $lang), $lang['ann_title']);
        }

        if ($action === 'add') {
            $kinds = [];
            foreach (['offered' => $lang['ann_offered'], 'wanted' => $lang['ann_wanted']] as $kind => $label) {
                $materials = [];
                foreach (['metal' => $lang['Metal'], 'crystal' => $lang['Crystal'], 'deuterium' => $lang['Deuterium']] as $material => $name) {
                    $materials[] = ['name' => $name, 'field' => $material . '_' . $kind];
                }
                $kinds[] = ['label' => $label, 'materials' => $materials];
            }
            Page::display(Template::render('announcements', ['form' => ['kinds' => $kinds]] + $lang), $lang['ann_add']);
        }

        $announcements = Database::query(
            'SELECT id, user, galaxy, `system`, metal_offered, crystal_offered, deuterium_offered, metal_wanted, crystal_wanted, deuterium_wanted
     FROM {{table}} WHERE universe_id = {{universe}} ORDER BY id DESC LIMIT 200',
            'announcements'
        );
        $ads = [];
        while ($ad = $announcements->fetch(PDO::FETCH_ASSOC)) {
            $ads[] = [
                'id' => (int) $ad['id'],
                'user' => $ad['user'],
                'galaxy' => (int) $ad['galaxy'],
                'system' => (int) $ad['system'],
                'amounts' => array_map(static fn (string $field): string => Format::number($ad[$field]), $resourceFields),
                'own' => $ad['user'] === $user['username'],
            ];
        }

        Page::display(Template::render('announcements', ['list' => ['ads' => $ads]] + $lang), $lang['ann_title'], false);
        
    }
}
