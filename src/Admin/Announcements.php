<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Template;

/**
 * News banner of the game pages and scheduled maintenance. A maintenance closes the game to
 * the players between maintenance_start and maintenance_end (settings of the universe) and is
 * announced in the banner MAINTENANCE_NOTICE seconds before.
 */
final class Announcements
{
    public const LEVELS = ['info', 'warning', 'event'];

    /** The planned maintenance is shown in the banner this long before it starts. */
    public const MAINTENANCE_NOTICE = 48 * 3600;

    /** @param array<string, mixed> $config settings of the universe */
    public static function maintenanceRunning(array $config, int $now): bool
    {
        $start = (int) ($config['maintenance_start'] ?? 0);
        $end = (int) ($config['maintenance_end'] ?? 0);
        return $start > 0 && $now >= $start && ($end === 0 || $now < $end);
    }

    /**
     * Banner HTML of the game pages: running news and the coming maintenance ('' when none).
     *
     * @param array<string, mixed> $config
     */
    public static function banner(array $config, int $now): string
    {
        global $lang;

        $items = [];
        $start = (int) ($config['maintenance_start'] ?? 0);
        $end = (int) ($config['maintenance_end'] ?? 0);
        if ($start > $now && $start - $now <= self::MAINTENANCE_NOTICE) {
            Language::load('announcements');
            $text = Language::format($lang['news_maintenance_planned'] ?? '{startDate}', ['startDate' => date('d/m/Y H:i', $start)])
                . ($end > $start ? ' ' . Language::format($lang['news_maintenance_until'] ?? '{endDate}', ['endDate' => date('d/m/Y H:i', $end)]) : '');
            $reason = trim((string) ($config['maintenance_reason'] ?? ''));
            $items[] = ['level' => 'warning', 'title' => $text, 'title_br' => $reason !== '', 'lines' => Html::lines($reason)];
        }
        $events = GameEvents::banner($now);
        $news = [];
        foreach (self::running($now) as $entry) {
            $news[] = [
                'level' => (string) $entry['level'],
                'title' => (string) $entry['title'],
                'title_br' => (string) $entry['title'] !== '' && (string) $entry['body'] !== '',
                'lines' => Html::lines((string) $entry['body']),
            ];
        }
        if ($items === [] && $events === '' && $news === []) {
            return '';
        }
        // Maintenance first, then the events, then the news.
        return Template::render('news_list', ['items' => Template::render('news_items', ['items' => $items]) . $events . Template::render('news_items', ['items' => $news])]);
    }

    /** @return list<array<string, mixed>> news shown now */
    public static function running(int $now): array
    {
        // Kept with the settings (Config::NEWS): no query on the pages.
        $news = \Xmke\Xnova\Core\Config::running(\Xmke\Xnova\Core\Config::NEWS, $now);
        usort($news, static fn (array $a, array $b): int => [(int) $b['starts_at'], (int) $b['id']] <=> [(int) $a['starts_at'], (int) $a['id']]);
        return array_slice($news, 0, 5);
    }
}
