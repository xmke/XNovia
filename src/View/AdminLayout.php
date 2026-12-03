<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Http\Kernel;

/**
 * Frame of the administration pages in the colours of the game skin: top bar with one
 * drop-down list per task (current page highlighted), page title with a short description,
 * content and footer.
 */
final class AdminLayout
{
    /**
     * Menu: group title key => list of [page, label key, lowest level allowed, danger].
     * The level matches the check made by the controller of the page.
     */
    private const MENU = [
        'adm_grp_dashboard' => [
            ['admin/overview', 'adm_over', LEVEL_MODERATOR, false],
            ['admin/statistics', 'adm_statistics', LEVEL_OPERATOR, false],
            ['admin/health', 'adm_health', LEVEL_ADMIN, false],
        ],
        'adm_grp_players' => [
            ['admin/userlist', 'adm_plrlst', LEVEL_OPERATOR, false],
            ['admin/panel', 'adm_plrsch', LEVEL_MODERATOR, false],
            ['admin/add_money', 'adm_addres', LEVEL_OPERATOR, false],
            ['admin/change_password', 'change_pass', LEVEL_ADMIN, false],
        ],
        'adm_grp_moderation' => [
            ['admin/sanctions', 'adm_sanctions', LEVEL_MODERATOR, false],
            ['admin/multi', 'adm_multi', LEVEL_MODERATOR, false],
            ['admin/declare_list', 'multis_declared', LEVEL_OPERATOR, false],
            ['admin/banned', 'adm_ban', LEVEL_MODERATOR, false],
            ['admin/unbanned', 'adm_unban', LEVEL_OPERATOR, false],
            ['admin/staff_log', 'adm_staff_log', LEVEL_OPERATOR, false],
            ['admin/multi_detect', 'adm_multi_detect', LEVEL_MODERATOR, false],
            ['admin/anomalies', 'adm_anomalies', LEVEL_MODERATOR, false],
            ['admin/tickets', 'adm_tickets', LEVEL_MODERATOR, false],
        ],
        'adm_grp_universe' => [
            ['admin/planetlist', 'adm_pltlst', LEVEL_OPERATOR, false],
            ['admin/active_planets', 'adm_actplt', LEVEL_OPERATOR, false],
            ['admin/moonlist', 'adm_moonlst', LEVEL_OPERATOR, false],
            ['admin/add_moon', 'adm_addmoon', LEVEL_OPERATOR, false],
            ['admin/ShowFlyingFleets', 'adm_fleet', LEVEL_MODERATOR, false],
            ['admin/alliances', 'adm_alliances', LEVEL_OPERATOR, false],
        ],
        'adm_grp_comms' => [
            ['admin/messagelist', 'adm_msg', LEVEL_OPERATOR, false],
            ['admin/mass_message', 'adm_mass_message', LEVEL_MODERATOR, false],
            ['admin/announcements', 'adm_announcements', LEVEL_OPERATOR, false],
        ],
        'adm_grp_economy' => [
            ['admin/sales', 'adm_sales', LEVEL_ADMIN, false],
            ['admin/events', 'adm_events', LEVEL_ADMIN, false],
            ['admin/features', 'adm_features', LEVEL_OPERATOR, false],
        ],
        'adm_grp_maintenance' => [
            ['admin/statbuilder', 'adm_updpt', LEVEL_MODERATOR, false],
            ['admin/ElementQueueFixer', 'adm_build', LEVEL_MODERATOR, false],
            ['admin/errors', 'adm_error', LEVEL_ADMIN, false],
            ['admin/migrations', 'adm_migrations', LEVEL_ADMIN, false],
            ['admin/ClearTplCache', 'adm_cache', LEVEL_ADMIN, false],
            ['admin/restore', 'adm_restore', LEVEL_ADMIN, false],
        ],
        'adm_grp_system' => [
            ['admin/settings', 'adm_conf', LEVEL_ADMIN, false],
            ['admin/random_players', 'adm_randplayers', LEVEL_ADMIN, false],
            ['admin/variables', 'adm_phpinfo', LEVEL_ADMIN, false],
            ['admin/reset_universe', 'adm_reset', LEVEL_ADMIN, true],
        ],
    ];

    /**
     * Whole page body (menu, title, content, footer).
     *
     * @param array<string, mixed> $user
     */
    public static function render(array $user, string $content, string $title, string $footer): string
    {
        global $lang, $game_config;

        Language::load('leftmenu');

        $level = (int) ($user['authlevel'] ?? 0);
        $current = strtolower(Kernel::routeName());
        $groups = [];
        $active = null;
        foreach (self::MENU as $groupKey => $items) {
            $links = [];
            foreach ($items as [$page, $labelKey, $minLevel, $danger]) {
                if ($level < $minLevel) {
                    continue;
                }
                $isActive = strtolower($page) === $current;
                $link = [
                    'url' => 'index.php?page=' . $page,
                    'label' => $lang[$labelKey] ?? $labelKey,
                    'active' => $isActive,
                    'danger' => $danger,
                ];
                if ($isActive) {
                    $active = $link + [
                        'group' => $lang[$groupKey] ?? $groupKey,
                        'description' => $lang['adm_desc_' . strtolower(substr($page, 6))] ?? '',
                    ];
                }
                $links[] = $link;
            }
            if ($links !== []) {
                // A group of one page is a plain link of the bar, the others open a list.
                $groups[] = [
                    'title' => $lang[$groupKey] ?? $groupKey,
                    'links' => $links,
                    'single' => count($links) === 1 ? $links[0] : null,
                    'active' => in_array(true, array_column($links, 'active'), true),
                ];
            }
        }

        $name = (string) ($user['username'] ?? '');
        return Template::render('admin/frame', [
            'groups' => $groups,
            'content' => $content,
            'footer' => $footer,
            'heading' => $active['label'] ?? $title,
            'description' => $active['description'] ?? '',
            'group' => $active['group'] ?? '',
            'servername' => $game_config['game_name'] ?? 'XNovia',
            'version' => VERSION,
            'username' => $name,
            'role' => $lang['adm_role_' . $level] ?? '',
        ] + $lang);
    }
}
