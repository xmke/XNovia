<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;

/**
 * Events of the calendar: while an event runs, a setting of the universe is multiplied for
 * the game pages (the administration keeps the stored values, so saving the settings never
 * saves a bonus). Resources are produced at the rate of the moment the planet is updated.
 */
final class GameEvents
{
    /** Event type => setting it multiplies. */
    public const SETTINGS = [
        'production' => 'resource_multiplier',
        'fleet' => 'fleet_speed',
        'build' => 'game_speed',
    ];

    public const MIN_FACTOR = 1.05;
    public const MAX_FACTOR = 10.0;

    /** @var list<array<string, mixed>>|null events running during this request */
    private static ?array $running = null;

    /**
     * Multiplies the settings of the running events (several events of one type multiply each other).
     *
     * @param array<string, mixed> $config settings of the universe, changed in place
     */
    public static function apply(array &$config, int $now): void
    {
        foreach (self::running($now) as $event) {
            $setting = self::SETTINGS[$event['type']] ?? null;
            if ($setting !== null && isset($config[$setting])) {
                $config[$setting] = (string) ((float) $config[$setting] * (float) $event['factor']);
            }
        }
    }

    /** Forget the events read by this process (long-running workers read them again). */
    public static function forget(): void
    {
        self::$running = null;
    }

    /** @return list<array<string, mixed>> */
    public static function running(int $now): array
    {
        if (self::$running === null) {
            // Kept with the settings (Config::EVENTS): no query on the pages.
            $running = \Xmke\Xnova\Core\Config::running(\Xmke\Xnova\Core\Config::EVENTS, $now);
            usort($running, static fn (array $a, array $b): int => [(int) $a['ends_at'], (int) $a['id']] <=> [(int) $b['ends_at'], (int) $b['id']]);
            self::$running = $running;
        }
        return self::$running;
    }

    /** Banner lines of the running events, for the game pages. */
    public static function banner(int $now): string
    {
        global $lang;

        $events = self::running($now);
        if ($events === []) {
            return '';
        }
        Language::load('announcements');
        $items = [];
        foreach ($events as $event) {
            $text = Language::format($lang['news_event_' . $event['type']] ?? '{factor}', [
                'factor' => rtrim(rtrim(number_format((float) $event['factor'], 2, ',', ''), '0'), ','),
                'endDate' => date('d/m/Y H:i', (int) $event['ends_at']),
            ]);
            $items[] = ['level' => 'event', 'title' => (string) ($event['title'] !== '' ? $event['title'] : ($lang['news_event'] ?? '')), 'title_br' => true, 'lines' => [['text' => $text, 'br' => false]]];
        }
        return \Xmke\Xnova\View\Template::render('news_items', ['items' => $items]);
    }

    public static function clampFactor(mixed $value): float
    {
        $factor = round((float) str_replace(',', '.', (string) $value), 2);
        return max(self::MIN_FACTOR, min(self::MAX_FACTOR, $factor));
    }
}
