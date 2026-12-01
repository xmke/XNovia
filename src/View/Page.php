<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Http\Kernel;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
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

        $menu = self::leftMenu();
        if (defined('IN_INSTALL')) {
            $page = self::header('install/simple_header', $title, '');
        } else {
            $page = self::header($adminPage ? 'admin/simple_header' : 'simple_header', $title, $menu === null ? '' : 'xn-shell');
        }
        $main = $topNavigation ? TopNavigation::render($user, $planetrow) : '';
        $main .= "<center>\n" . $content . "\n</center>\n";
        if (!defined('IN_INSTALL')) {
            $seconds = round(microtime(true) - (float) $StartPageGeneration, 3);
            $format = $lang['sys_page_generated'] ?? 'Page generated in %s seconds with %d queries.';
            $main .= "\n<br>" . sprintf($format, $seconds, Database::queryCount()) . "<br>\n";
            if (($GLOBALS['game_config']['debug'] ?? '0') === '1' && (int) ($user['authlevel'] ?? 0) >= LEVEL_ADMIN) {
                $main .= self::queryLogTable();
            }
        }
        $page .= $menu === null ? $main : Template::render('layout', ['menu' => $menu, 'content' => $main]);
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

    public static function adminMessage(string|int|float|null $message, string|int|float|null $title = 'Error', ?string $color = 'red'): never
    {
        [$message, $title, $color] = [(string) $message, (string) $title, $color ?? 'red'];
        self::display(Template::render('admin/message_body', ['color' => $color, 'title' => $title, 'mes' => $message]), $title, false, true);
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
        if (!$route->admin) {
            return LeftMenu::game($user);
        }
        return (int) $user['authlevel'] > LEVEL_PLAYER ? LeftMenu::admin($user) : null;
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
        $data['-body-'] = $template === 'simple_header' ? '' : '<body>';
        return Template::render($template, $data);
    }

    private static function queryLogTable(): string
    {
        $rows = '';
        foreach (Database::queryLog() as $entry) {
            $rows .= '<tr><td>' . number_format($entry['ms'], 2) . ' ms</td><td><code>' . htmlspecialchars($entry['sql']) . '</code></td></tr>';
        }
        return '<table class="debug-queries">' . $rows . '</table>';
    }
}
