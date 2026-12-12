<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\View\Html;
use Xmke\Xnova\View\Template;

/**
 * HTML pieces shared by the Game Master pages (links to a player, journal rows...).
 * Every value from the database is escaped here.
 */
final class GmView
{
    /** Link to the sheet of a player. */
    public static function playerLink(int $id, string $name): string
    {
        return Template::render('adm_player_link', ['id' => max(0, $id), 'name' => $id > 0 && $name === '' ? '#' . $id : $name]);
    }

    /** Text in a styled span (adm-bad, adm-no...), with an optional title. */
    public static function span(string $class, string|int|float $text, string $title = ''): string
    {
        return Template::render('adm_span', ['class' => $class, 'text' => (string) $text, 'title' => $title]);
    }

    public static function link(string $href, string|int|float $text, string $class = ''): string
    {
        return Template::render('adm_link', ['href' => $href, 'text' => (string) $text, 'class' => $class]);
    }

    /**
     * One-button POST form: $button=$value is sent with the hidden fields.
     *
     * @param array<string, string|int> $hidden
     */
    public static function postButton(string $action, string $button, string|int $value, string $label, string $class = '', string $confirm = '', array $hidden = []): string
    {
        return Template::render('adm_post_button', [
            'action' => $action, 'button' => $button, 'value' => (string) $value, 'label' => $label, 'class' => $class, 'confirm' => $confirm,
            'hidden' => array_map(static fn (string $name, $field): array => ['name' => $name, 'value' => (string) $field], array_keys($hidden), $hidden),
        ]);
    }

    /** Label of a journal action code ($lang['gm_act_<code>'], the code itself otherwise). */
    public static function actionLabel(string $code): string
    {
        global $lang;

        return (string) ($lang['gm_act_' . $code] ?? $code);
    }

    public static function date(int $time, bool $seconds = false): string
    {
        return $time > 0 ? date($seconds ? 'd/m/Y H:i:s' : 'd/m/Y H:i', $time) : '-';
    }

    /** @param array<string, mixed> $row row of the staff_log table */
    public static function logRow(array $row, bool $withTarget = true): string
    {
        $type = (string) $row['target_type'];
        return Template::render('adm_log_row', [
            'date' => self::date((int) $row['created_at']),
            'staff' => self::playerLink((int) $row['staff_id'], (string) $row['staff_name']),
            'action' => self::actionLabel((string) $row['action']),
            'with_target' => $withTarget,
            'alliance' => $type === StaffLog::TARGET_ALLIANCE ? (int) $row['target_id'] : false,
            'target' => $type === StaffLog::TARGET_PLAYER
                ? self::playerLink((int) $row['target_id'], (string) $row['target_label'])
                : Html::escape((string) $row['target_label']),
            'details' => Html::lines((string) ($row['details'] ?? '')),
            'ip' => (string) $row['ip'],
        ]);
    }
}
