<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Security\Csrf;

/**
 * Assembles and sends a complete page (header, navigation bar, content,
 * footer), then ends the request.
 */
final class Page
{
    public static function display(string $content, string $title = '', bool $topNavigation = true, bool $adminPage = false): never
    {
        global $user, $planetrow, $lang, $StartPageGeneration;

        if (defined('FRAMES_PAGE')) {
            echo Csrf::injectIntoForms($content);
            exit;
        }

        if (defined('IN_INSTALL')) {
            $page = self::header('install/simple_header', $title);
        } else {
            $page = self::header($adminPage ? 'admin/simple_header' : 'simple_header', $title);
        }
        if ($topNavigation) {
            $page .= ShowTopNavigationBar($user, $planetrow);
        }
        $page .= "<center>\n" . $content . "\n</center>\n";
        $page .= Template::render('overall_footer');
        echo Csrf::injectIntoForms($page);

        if (!defined('IN_INSTALL')) {
            $seconds = round(microtime(true) - (float) $StartPageGeneration, 3);
            $format = $lang['sys_page_generated'] ?? 'Page generated in %s seconds with %d queries.';
            echo "\r\n<br />" . sprintf($format, $seconds, Database::queryCount()) . "<br />\r\n";
            if (($GLOBALS['game_config']['debug'] ?? '0') === '1' && (int) ($user['authlevel'] ?? 0) >= LEVEL_ADMIN) {
                echo self::queryLogTable();
            }
        }
        exit;
    }

    /**
     * Information page with a title (orange box), e.g. errors and confirmations.
     */
    public static function message(string $message, string $title = 'Error', string $color = 'orange'): never
    {
        self::display(Template::render('message_body', ['color' => $color, 'title' => $title, 'mes' => $message]), $title, false);
    }

    public static function adminMessage(string $message, string $title = 'Error', string $color = 'red'): never
    {
        self::display(Template::render('admin/message_body', ['color' => $color, 'title' => $title, 'mes' => $message]), $title, false, true);
    }

    private static function header(string $template, string $title): string
    {
        global $user, $langInfos;

        $data = (array) $langInfos;
        $data['title'] = $title;
        $data['page_language'] = Language::resolve($user['lang'] ?? null);
        $data['defined_login'] = defined('LOGIN') && LOGIN;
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
