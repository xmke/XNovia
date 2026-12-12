<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Http\Kernel;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\TopNavigation;

/**
 * Assembles and sends a complete page (header, navigation bar, content,
 * footer), then ends the request.
 */
final class Page
{
    public static function display(string|int|float|null $content, string|int|float|null $title = '', bool|int $topNavigation = true, bool|int $adminPage = false): never
    {
        [$content, $title] = [(string) $content, (string) $title];
        global $user, $planetrow, $lang, $StartPageGeneration;

        $adminShell = $adminPage && !defined('IN_INSTALL') && self::isAdminRoute();
        $menu = $adminShell ? null : self::leftMenu();
        if (defined('IN_INSTALL')) {
            $page = self::header('install/simple_header', $title, '');
        } elseif ($adminShell) {
            $page = self::header('admin/simple_header', $title, 'xn-admin');
        } else {
            $page = self::header('simple_header', $title, $menu === null ? '' : 'xn-shell');
        }
        $main = !$adminShell && $topNavigation ? TopNavigation::render($user, $planetrow) : '';
        $footer = '';
        if (!defined('IN_INSTALL')) {
            $seconds = round(microtime(true) - (float) $StartPageGeneration, 3);
            $format = $lang['sys_page_generated'] ?? 'Page generated in {seconds} seconds with {queries} queries.';
            $footer = Language::format($format, ['seconds' => $seconds, 'queries' => Database::queryCount()]);
            if ((int) ($user['authlevel'] ?? 0) === LEVEL_ADMIN || Account::isLobbyAdmin()) {
                $footer .= self::queryLogTable();
            }
        }
        if ($adminShell) {
            $page .= AdminLayout::render($user, $content, $title, $footer);
        } else {
            // News banner and coming maintenance on the game pages of a signed-in player.
            if ($menu !== null && !defined('IN_INSTALL')) {
                $main .= \Xmke\Xnova\Admin\Announcements::banner($GLOBALS['game_config'] ?? [], time());
            }
            $main .= Template::render('page_main', ['content' => $content, 'footer' => $footer]);
            $page .= $menu === null ? $main : Template::render('layout', ['menu' => $menu, 'content' => $main]);
        }
        $page .= Template::render('overall_footer');
        echo Csrf::injectIntoForms($page);
        exit;
    }

    /**
     * Information page with a title (orange box), e.g. errors and confirmations.
     */
    public static function message(string|int|float|null $message, string|int|float|null $title = 'Error', ?string $color = 'orange'): never
    {
        [$message, $title, $color] = [(string) $message, (string) $title, $color ?? 'orange'];
        self::display(Template::render('message_body', ['color' => $color, 'title' => $title, 'mes' => $message]), $title, false);
    }

    /**
     * Information page whose message is shown in a colour (red: errors).
     * $message is HTML (language strings and numbers); $style: bold, plain or list (<li> items).
     */
    public static function alert(string|int|float|null $message, string|int|float|null $title = 'Error', ?string $color = 'red', string $style = 'bold'): never
    {
        self::message(Template::render('alert', [
            'color' => $color ?? 'red',
            'bold' => $style === 'bold',
            'list' => $style === 'list',
            'message' => (string) $message,
        ]), $title);
    }

    public static function adminMessage(string|int|float|null $message, string|int|float|null $title = 'Error', ?string $color = 'red'): never
    {
        [$message, $title, $color] = [(string) $message, (string) $title, $color ?? 'red'];
        // Former colour names of the callers: red for errors, lime/green for successes.
        $tone = match (strtolower($color)) {
            'lime', 'green', '#00ff00' => 'success',
            'orange', 'yellow' => 'warning',
            'red' => 'danger',
            default => 'info',
        };
        self::display(Template::render('admin/message_body', ['tone' => $tone, 'is_' . $tone => true, 'title' => $title, 'mes' => $message]), $title, false, true);
    }

    /**
     * Stops a page opened by a staff member below $level ($admin: answer in the administration frame).
     */
    public static function requireLevel(int $level, bool $admin = false): void
    {
        global $user, $lang;

        if ((int) ($user['authlevel'] ?? LEVEL_PLAYER) < $level) {
            $admin ? self::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']) : self::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
    }

    /** Administration page opened by a staff member: shown in the administration frame. */
    private static function isAdminRoute(): bool
    {
        global $user;

        $route = Kernel::route();
        return $route !== null && $route->admin && !empty($user['id']) && (int) $user['authlevel'] > LEVEL_PLAYER;
    }

    /**
     * Navigation column of the page, or null when the page is shown on its own
     * (installer, login pages, visitors).
     */
    private static function leftMenu(): ?string
    {
        global $user;

        $route = Kernel::route();
        if (defined('IN_INSTALL') || $route === null || $route->loginPage || empty($user['id'])) {
            return null;
        }
        // Administration pages have their own frame (AdminLayout).
        return $route->admin ? null : LeftMenu::game($user);
    }

    private static function header(string $template, string $title, string $bodyClass): string
    {
        global $user, $langInfos;

        $data = (array) $langInfos;
        $data['title'] = $title;
        $data['body_class'] = $bodyClass;
        $data['page_language'] = Language::resolve($user['lang'] ?? \Xmke\Xnova\Lobby\Account::current()['lang'] ?? null);
        $data['defined_login'] = Kernel::route()?->loginPage ?? false;
        $data['-meta-'] = '';
        return Template::render($template, $data);
    }

    private static function queryLogTable(): string
    {
        $queries = array_map(static fn (array $entry): array => ['ms' => number_format($entry['ms'], 2), 'sql' => $entry['sql']], Database::queryLog());
        return $queries === [] ? '' : Template::render('debug_queries', ['queries' => $queries]);
    }
}
