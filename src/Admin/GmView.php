<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\View\Html;

/**
 * HTML pieces shared by the Game Master pages (links to a player, journal rows...).
 * Every value from the database is escaped here.
 */
final class GmView
{
    /** Link to the sheet of a player. */
    public static function playerLink(int $id, string $name): string
    {
        if ($id <= 0) {
            return Html::escape($name);
        }
        return '<a href="index.php?page=admin/player&amp;id=' . $id . '">' . Html::escape($name !== '' ? $name : '#' . $id) . '</a>';
    }

    /** Label of a journal action code ($lang['gm_act_<code>'], the code itself otherwise). */
    public static function actionLabel(string $code): string
    {
        global $lang;

        return (string) ($lang['gm_act_' . $code] ?? $code);
    }

    public static function date(int $time): string
    {
        return $time > 0 ? date('d/m/Y H:i', $time) : '-';
    }

    /** @param array<string, mixed> $row row of the staff_log table */
    public static function logRow(array $row, bool $withTarget = true): string
    {
        $target = match ((string) $row['target_type']) {
            StaffLog::TARGET_PLAYER => self::playerLink((int) $row['target_id'], (string) $row['target_label']),
            StaffLog::TARGET_ALLIANCE => '<a href="index.php?page=admin/alliances&amp;id=' . (int) $row['target_id'] . '">' . Html::escape((string) $row['target_label']) . '</a>',
            default => Html::escape((string) $row['target_label']),
        };
        return '<tr><td class="adm-nowrap">' . self::date((int) $row['created_at']) . '</td>'
            . '<td>' . self::playerLink((int) $row['staff_id'], (string) $row['staff_name']) . '</td>'
            . '<td class="adm-gold">' . Html::escape(self::actionLabel((string) $row['action'])) . '</td>'
            . ($withTarget ? '<td class="adm-left">' . $target . '</td>' : '')
            . '<td class="adm-left">' . nl2br(Html::escape((string) ($row['details'] ?? ''))) . '</td>'
            . '<td class="adm-muted">' . Html::escape((string) $row['ip']) . '</td></tr>';
    }
}
