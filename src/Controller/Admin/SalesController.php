<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Sales;
use Xmke\Xnova\Http\Controller;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Sales of the universe: discount on the purchase price of each building, research, ship,
 * defense, on the merchant or on everything at once, until an end date (Game\Sales).
 */
final class SalesController implements Controller
{
    private const string DATE_FORMAT = 'Y-m-d\TH:i';

    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/interface');

        $items = [Sales::ALL, Sales::MERCHANT];
        foreach (Sales::TYPES as $type) {
            array_push($items, ...GameData::elementsOfType($type));
        }

        $error = '';
        $typed = null;
        $typedEnd = null;
        if (Request::isPost()) { // the token is checked by the front controller
            $reset = isset($_POST['reset']);
            $typed = [];
            foreach ($items as $item) {
                $typed[$item] = $reset ? 0 : Sales::clamp(is_array($_POST['sale'] ?? null) ? ($_POST['sale'][$item] ?? 0) : 0);
            }
            $typedEnd = $reset ? '' : (is_string($_POST['ends_at'] ?? null) ? trim($_POST['ends_at']) : '');
            $endsAt = 0;
            if (max($typed) > 0) {
                // Sales always end: a date to come is required.
                $date = \DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, $typedEnd);
                if ($date === false || $date->getTimestamp() <= time()) {
                    $error = $lang['adm_sales_error_end'];
                } else {
                    $endsAt = $date->getTimestamp();
                }
            }
            if ($error === '') {
                Database::transaction(static function () use ($items, $typed, $endsAt): void {
                    $current = Config::all();
                    foreach ($items as $item) {
                        if ($typed[$item] !== Sales::clamp($current['sale_' . $item] ?? 0)) {
                            Config::set('sale_' . $item, $typed[$item]);
                        }
                    }
                    Config::set(Sales::ENDS_AT, $endsAt);
                });
                StaffLog::record('sales', StaffLog::TARGET_UNIVERSE, 0, '', $reset ? 'reset' : (count(array_filter($typed)) . ' discounts' . ($typedEnd !== '' ? ', until ' . $typedEnd : '')));
                header('Location: index.php?page=admin/sales&saved=1', true, 303);
                exit;
            }
        }

        $value = static fn (int|string $item): int => $typed[$item] ?? Sales::configured($item);
        $groups = [];
        foreach (Sales::TYPES as $type) {
            $rows = [];
            foreach (GameData::elementsOfType($type) as $element) {
                $rows[] = $this->row($element, (string) ($lang['tech'][$element] ?? $element), $value($element));
            }
            $groups[] = $this->group($type, $lang['adm_sales_type_' . $type] ?? $type, $rows);
        }
        $groups[] = $this->group('other', $lang['adm_sales_type_other'], [
            $this->row(Sales::MERCHANT, $lang['adm_sales_merchant'], $value(Sales::MERCHANT)),
        ]);

        $endsAt = Sales::endsAt();
        $configured = max(array_map($value, $items)) > 0;
        if (Sales::isRunning()) {
            $status = sprintf($lang['adm_sales_running'], date('d/m/Y H:i', $endsAt));
        } elseif ($endsAt > 0 && $configured) {
            $status = sprintf($lang['adm_sales_ended'], date('d/m/Y H:i', $endsAt));
        } else {
            $status = $lang['adm_sales_none'];
        }
        $active = array_sum(array_column($groups, 'active'));
        $page = Template::render('admin/sales', $lang + [
            'groups' => $groups,
            'max' => Sales::MAX,
            'explain' => sprintf($lang['adm_sales_explain'], Sales::MAX),
            'all_discount' => $value(Sales::ALL),
            'all_active' => $value(Sales::ALL) > 0,
            'ends_at' => $typedEnd ?? ($endsAt > 0 ? date(self::DATE_FORMAT, $endsAt) : ''),
            'min_date' => date(self::DATE_FORMAT, time() + 60),
            'status' => $status,
            'running' => Sales::isRunning(),
            'active_count' => $active,
            'active_label' => sprintf($lang['adm_sales_active'], $active),
            'active_template' => $lang['adm_sales_active'],
            'saved' => ($_GET['saved'] ?? '') === '1' && $error === '',
            'error' => $error,
        ]);
        Page::display($page, $lang['adm_sales_title'], false, true);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function group(string $type, string $title, array $rows): array
    {
        return ['type' => $type, 'title' => $title, 'rows' => $rows, 'active' => count(array_filter(array_column($rows, 'active')))];
    }

    /** @return array<string, mixed> one card of the page */
    private function row(int|string $item, string $name, int $discount): array
    {
        return [
            'key' => (string) $item,
            'name' => $name,
            'discount' => $discount,
            'active' => $discount > 0,
            // Same pictures as the construction pages (the merchant has its own).
            'image' => DEFAULT_SKINPATH . 'gebaeude/' . (is_int($item) ? $item . '.gif' : $item . '.svg'),
        ];
    }
}
