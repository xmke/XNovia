<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\GmView;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Search of the administration bar: players (name, e-mail), planets (name or "g:s:p"),
 * alliances (name or tag) and IP addresses. A single player found by name opens the sheet.
 */
final class SearchController implements \Xmke\Xnova\Http\Controller
{
    private const LIMIT = 25;

    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] < LEVEL_MODERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/gm');
        Language::load('leftmenu');
        Language::load('admin/interface');
        $query = trim((string) ($_GET['q'] ?? ''));
        $sections = [];

        if (mb_strlen($query) >= 2 || preg_match('~^\d+$~', $query)) {
            $pattern = Database::containsPattern($query);

            // Exact player name or id: straight to the sheet.
            $exact = Database::fetchColumn(
                'SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND (username = ? OR id = ?) LIMIT 1',
                'users', [$query, ctype_digit($query) ? (int) $query : 0]
            );
            if ($exact !== null && !isset($_GET['all'])) {
                header('Location: index.php?page=admin/player&id=' . (int) $exact, true, 303);
                exit;
            }

            $sections[] = $this->section($lang['gm_search_players'], array_map(static fn (array $row): array => [
                GmView::playerLink((int) $row['id'], (string) $row['username']),
                Html::escape((string) ($row['email'] ?? '')),
                Html::escape((string) $row['user_lastip']),
                GmView::date((int) $row['onlinetime']),
            ], Database::fetchAll(
                'SELECT u.id, u.username, a.email, u.user_lastip, u.onlinetime FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id
                 WHERE u.universe_id = {{universe}} AND (u.username LIKE ? OR a.email LIKE ?) ORDER BY u.username LIMIT ' . self::LIMIT,
                '', [$pattern, $pattern]
            )), [$lang['adm_ul_name'] ?? 'Name', $lang['gm_player_email'], 'IP', $lang['gm_player_last_online']]);

            if (preg_match('~^(\d+):(\d+)(?::(\d+))?$~', $query, $coords)) {
                $where = 'p.galaxy = ? AND p.system = ?' . (isset($coords[3]) ? ' AND p.planet = ?' : '');
                $params = array_map('intval', array_slice($coords, 1));
            } else {
                $where = 'p.name LIKE ?';
                $params = [$pattern];
            }
            $sections[] = $this->section($lang['gm_search_planets'], array_map(static fn (array $row): array => [
                Html::escape((string) $row['name']) . ((int) $row['planet_type'] === 3 ? ' ☾' : ''),
                sprintf('[%d:%d:%d]', $row['galaxy'], $row['system'], $row['planet']),
                GmView::playerLink((int) $row['id_owner'], (string) ($row['username'] ?? '')),
                '<a href="index.php?page=admin/editor&amp;planet=' . (int) $row['id'] . '">' . Html::escape($lang['gm_edit']) . '</a>',
            ], Database::fetchAll(
                "SELECT p.id, p.name, p.galaxy, p.system, p.planet, p.planet_type, p.id_owner, u.username FROM {{table}}planets AS p
                 LEFT JOIN {{table}}users AS u ON u.id = p.id_owner AND u.universe_id = p.universe_id
                 WHERE p.universe_id = {{universe}} AND {$where} ORDER BY p.galaxy, p.system, p.planet LIMIT " . self::LIMIT,
                '', $params
            )), [$lang['gm_planet'], $lang['adm_pg_position'], $lang['adm_pg_owner'], '']);

            $sections[] = $this->section($lang['gm_search_alliances'], array_map(static fn (array $row): array => [
                '<a href="index.php?page=admin/alliances&amp;id=' . (int) $row['id'] . '">' . Html::escape((string) $row['ally_name']) . '</a>',
                Html::escape((string) $row['ally_tag']),
                Format::number($row['members']),
            ], Database::fetchAll(
                'SELECT a.id, a.ally_name, a.ally_tag, (SELECT COUNT(*) FROM {{table}}users AS u WHERE u.universe_id = a.universe_id AND u.ally_id = a.id) AS members
                 FROM {{table}}alliance AS a WHERE a.universe_id = {{universe}} AND (a.ally_name LIKE ? OR a.ally_tag LIKE ?) ORDER BY a.ally_name LIMIT ' . self::LIMIT,
                '', [$pattern, $pattern]
            )), [$lang['gm_player_alliance'], 'Tag', $lang['gm_members']]);

            if (preg_match('~^[0-9a-f.:]+$~i', $query)) {
                $sections[] = $this->section($lang['gm_search_ip'], array_map(static fn (array $row): array => [
                    Html::escape((string) $row['user_lastip']),
                    GmView::playerLink((int) $row['id'], (string) $row['username']),
                    GmView::date((int) $row['onlinetime']),
                ], Database::fetchAll(
                    'SELECT id, username, user_lastip, onlinetime FROM {{table}} WHERE universe_id = {{universe}} AND user_lastip LIKE ? ORDER BY user_lastip, username LIMIT ' . self::LIMIT,
                    'users', [addcslashes($query, '\\%_') . '%']
                )), ['IP', $lang['adm_ul_name'] ?? 'Name', $lang['gm_player_last_online']]);
            }
        }

        Page::display(Template::render('admin/search', [
            'query' => $query,
            'searched' => $query !== '',
            'sections' => $sections,
        ] + $lang), $lang['gm_search_title'], false, true);
    }

    /**
     * @param list<list<string>> $rows HTML cells
     * @param list<string>       $headers
     * @return array<string, mixed>
     */
    private function section(string $title, array $rows, array $headers): array
    {
        return [
            'title' => $title,
            'count' => count($rows) . (count($rows) === self::LIMIT ? '+' : ''),
            'headers' => array_map(static fn (string $label): array => ['label' => $label], $headers),
            'rows' => array_map(static fn (array $cells): array => ['cells' => array_map(static fn (string $html): array => ['html' => $html], $cells)], $rows),
            'empty' => $rows === [],
            'columns' => count($headers),
        ];
    }
}
