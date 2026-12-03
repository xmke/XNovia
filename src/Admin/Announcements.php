<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\View\Html;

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
            $text = sprintf($lang['news_maintenance_planned'] ?? '%s', date('d/m/Y H:i', $start))
                . ($end > $start ? ' ' . sprintf($lang['news_maintenance_until'] ?? '%s', date('d/m/Y H:i', $end)) : '');
            $reason = trim((string) ($config['maintenance_reason'] ?? ''));
            $items[] = '<div class="xn-news is-warning"><strong>' . Html::escape($text) . '</strong>'
                . ($reason !== '' ? '<br>' . nl2br(Html::escape($reason)) : '') . '</div>';
        }
        $events = GameEvents::banner($now);
        if ($events !== '') {
            $items[] = $events;
        }
        foreach (self::running($now) as $news) {
            $items[] = '<div class="xn-news is-' . Html::escape((string) $news['level']) . '">'
                . ((string) $news['title'] !== '' ? '<strong>' . Html::escape((string) $news['title']) . '</strong>' : '')
                . ((string) $news['body'] !== '' ? ((string) $news['title'] !== '' ? '<br>' : '') . nl2br(Html::escape((string) $news['body'])) : '')
                . '</div>';
        }
        return $items === [] ? '' : '<div class="xn-news-list">' . implode('', $items) . '</div>';
    }

    /** @return list<array<string, mixed>> news shown now */
    public static function running(int $now): array
    {
        return Database::fetchAll(
            'SELECT * FROM {{table}} WHERE universe_id = {{universe}} AND starts_at <= ? AND ends_at > ? ORDER BY starts_at DESC LIMIT 5',
            'news', [$now, $now]
        );
    }
}
