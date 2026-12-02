<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Core\Database;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Template;

/**
 * Administration list of the planets or of the moons of the universe: filter on the name or
 * the owner, sorting by column and pages (AdminList).
 */
final class CelestialList
{
    public const PLANETS = 1;
    public const MOONS = 3;

    /** Page body (HTML) of admin/planetlist (type 1) or admin/moonlist (type 3). */
    public static function render(int $type, string $route, string $template): string
    {
        global $lang;

        $search = trim((string) ($_GET['q'] ?? ''));
        $where = 'p.universe_id = {{universe}} AND p.planet_type = ?';
        $params = [$type];
        if ($search !== '') {
            $where .= ' AND (p.name LIKE ? OR u.username LIKE ?)';
            $pattern = Database::containsPattern($search);
            array_push($params, $pattern, $pattern);
        }
        $list = new AdminList($route, [
            'id' => ['p.id'],
            'name' => ['p.name', 'p.id'],
            'owner' => ['u.username', 'p.id'],
            'position' => ['p.galaxy', 'p.system', 'p.planet'],
            'last_update' => ['p.last_update', 'p.id'],
        ], 'position', 'asc', $search !== '' ? ['q' => $search] : []);
        $from = "FROM {{table}}planets AS p LEFT JOIN {{table}}users AS u ON u.id = p.id_owner WHERE {$where}";
        $list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) {$from}", '', $params));

        $rows = '';
        foreach (Database::fetchAll("SELECT p.id, p.name, p.galaxy, p.system, p.planet, p.last_update, p.id_owner, u.username {$from}" . $list->orderBy() . $list->limit(), '', $params) as $row) {
            $owner = $row['username'] === null
                ? '<span class="adm-no">-</span>'
                : '<a href="index.php?page=admin/panel&amp;result=usr_data&amp;player=' . urlencode((string) $row['username']) . '">' . Html::escape($row['username']) . '</a>';
            $rows .= '<tr><td>' . (int) $row['id'] . '</td>'
                . '<td class="adm-left">' . Html::escape($row['name']) . '</td>'
                . '<td class="adm-left">' . $owner . '</td>'
                . '<td><a href="index.php?page=galaxy&amp;mode=0&amp;galaxy=' . (int) $row['galaxy'] . '&amp;system=' . (int) $row['system'] . '">[' . (int) $row['galaxy'] . ':' . (int) $row['system'] . ':' . (int) $row['planet'] . ']</a></td>'
                . '<td class="adm-nowrap">' . date('d/m/Y H:i:s', (int) $row['last_update']) . '</td></tr>';
        }

        return Template::render($template, $lang + $list->view() + ['rows' => $rows, 'search' => $search]);
    }
}
