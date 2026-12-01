<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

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
 * defense and on the merchant (Game\Sales).
 */
final class SalesController implements Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if ((int) $user['authlevel'] !== LEVEL_ADMIN) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/interface');

        $items = [Sales::MERCHANT];
        foreach (Sales::TYPES as $type) {
            array_push($items, ...GameData::elementsOfType($type));
        }

        if (Request::isPost()) { // the token is checked by the front controller
            $typed = is_array($_POST['sale'] ?? null) && !isset($_POST['reset']) ? $_POST['sale'] : [];
            Database::transaction(static function () use ($items, $typed): void {
                $current = Config::all();
                foreach ($items as $item) {
                    $discount = Sales::clamp($typed[$item] ?? 0);
                    if ($discount !== Sales::clamp($current['sale_' . $item] ?? 0)) {
                        Config::set('sale_' . $item, $discount);
                    }
                }
            });
            header('Location: index.php?page=admin/sales&saved=1', true, 303);
            exit;
        }

        $groups = [[
            'title' => $lang['adm_sales_type_other'],
            'rows' => [$this->row(Sales::MERCHANT, $lang['adm_sales_merchant'])],
        ]];
        foreach (Sales::TYPES as $type) {
            $rows = [];
            foreach (GameData::elementsOfType($type) as $element) {
                $rows[] = $this->row($element, (string) ($lang['tech'][$element] ?? $element));
            }
            $groups[] = ['title' => $lang['adm_sales_type_' . $type] ?? $type, 'rows' => $rows];
        }
        $page = Template::render('admin/sales', $lang + [
            'groups' => $groups,
            'max' => Sales::MAX,
            'explain' => sprintf($lang['adm_sales_explain'], Sales::MAX),
            'saved' => ($_GET['saved'] ?? '') === '1',
        ]);
        Page::display($page, $lang['adm_sales_title'], false, true);
    }

    /** @return array{key: string, name: string, discount: int, active: bool} */
    private function row(int|string $item, string $name): array
    {
        $discount = Sales::discount($item);
        return ['key' => (string) $item, 'name' => $name, 'discount' => $discount, 'active' => $discount > 0];
    }
}
