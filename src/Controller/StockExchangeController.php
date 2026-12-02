<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Game\StockExchange;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Stock exchange page: savings account of each planet (Game\StockExchange).
 */
final class StockExchangeController implements \Xmke\Xnova\Http\Controller
{
    /** Results shown after a form, as language keys stock_result_<code>. */
    private const array RESULTS = ['deposited', 'withdrawn', 'amount', 'funds', 'max', 'planet', 'balance', 'closed'];
    /** Resource icons of the skin (as in the top bar). */
    private const array ICONS = ['metal' => 'metall.gif', 'crystal' => 'kristall.gif', 'deuterium' => 'deuterium.gif'];

    public function handle(): void
    {
        global $user, $planetrow, $lang;

        Language::load('stockexchange');
        $userId = (int) $user['id'];
        $enabled = StockExchange::isEnabled();
        // Production of the current planet up to now: stored before its resources move, and
        // shown (with the "all" buttons) at the level of the top bar.
        ResourceUpdate::update($user, $planetrow, time());

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $action = $_POST['action'] ?? '';
            if ($action === 'deposit') {
                $amounts = StockExchange::amounts($_POST);
                $error = $amounts === null ? 'amount' : StockExchange::deposit($user, $planetrow, $amounts);
                $result = $error === '' ? 'deposited' : $error;
            } elseif ($action === 'withdraw') {
                $amounts = isset($_POST['all']) ? null : StockExchange::amounts($_POST);
                $error = !isset($_POST['all']) && $amounts === null
                    ? 'amount'
                    : StockExchange::withdraw($userId, (int) ($_POST['planet'] ?? 0), $amounts);
                $result = $error === '' ? 'withdrawn' : $error;
            } else {
                http_response_code(400);
                exit;
            }
            header('Location: ' . Kernel::url('stock_exchange', ['result' => $result]), true, 303);
            exit;
        }

        $accounts = StockExchange::accounts($userId);
        if (!$enabled && $accounts === []) {
            http_response_code(403);
            Page::message($lang['stock_disabled'], $lang['stock_name']);
        }

        $point = $lang['stock_decimal_point'] ?? '.';
        $rate = StockExchange::rate();
        $max = StockExchange::maxAccounts();
        $nextClose = StockExchange::nextCloseAt();
        $rows = [];
        $totals = array_fill_keys(['invested', 'pending', 'earned', 'projected'], ['metal' => 0, 'crystal' => 0, 'deuterium' => 0]);
        foreach ($accounts as $planetId => $account) {
            $row = [
                'planet_id' => $planetId,
                'name' => $account['name'],
                'coordinates' => "{$account['galaxy']}:{$account['system']}:{$account['planet']}",
                'is_current' => $planetId === (int) $planetrow['id'],
                'resources' => [],
                'pending_hint' => '',
            ];
            foreach (StockExchange::RESOURCES as $resource) {
                $values = [
                    'invested' => (int) $account[$resource],
                    'pending' => (int) $account[$resource . '_pending'],
                    'earned' => (int) $account['last_' . $resource],
                    'projected' => StockExchange::gain((int) $account[$resource], $rate),
                ];
                foreach ($values as $kind => $value) {
                    $totals[$kind][$resource] += $value;
                }
                $row['resources'][] = [
                    'label' => $lang[ucfirst($resource)],
                    'icon' => self::icon($resource),
                    'key' => $resource,
                    'invested' => Format::number($values['invested']),
                    'pending' => Format::number($values['pending']),
                    'has_pending' => $values['pending'] > 0,
                    'earned' => Format::number($values['earned']),
                    'projected' => Format::number($values['projected']),
                ];
            }
            if ($nextClose > 0 && ((int) $account['metal_pending'] + (int) $account['crystal_pending'] + (int) $account['deuterium_pending']) > 0) {
                $row['pending_hint'] = sprintf(
                    $lang['stock_pending_hint'],
                    date('d/m/Y H:i', $nextClose),
                    date('d/m/Y H:i', $nextClose + StockExchange::PERIOD)
                );
            }
            $rows[] = $row;
        }
        $totalRows = [];
        foreach (StockExchange::RESOURCES as $resource) {
            $totalRows[] = [
                'label' => $lang[ucfirst($resource)],
                'icon' => self::icon($resource),
                'invested' => Format::number($totals['invested'][$resource] + $totals['pending'][$resource]),
                'earned' => Format::number($totals['earned'][$resource]),
                'projected' => Format::number($totals['projected'][$resource]),
            ];
        }

        $isPlanet = (int) $planetrow['planet_type'] === 1;
        $hasAccount = isset($accounts[(int) $planetrow['id']]);
        $canOpen = $hasAccount || count($accounts) < $max;
        $available = [];
        foreach (StockExchange::RESOURCES as $resource) {
            $available[] = [
                'label' => $lang[ucfirst($resource)],
                'icon' => self::icon($resource),
                'key' => $resource,
                'amount' => Format::number(floor((float) $planetrow[$resource])),
                'max' => (int) floor((float) $planetrow[$resource]),
            ];
        }
        $result = in_array($_GET['result'] ?? '', self::RESULTS, true) ? $_GET['result'] : '';

        $page = Template::render('stock_exchange', $lang + [
            'enabled' => $enabled,
            'rate' => $rate > 0 ? StockExchange::formatRate($rate, $point) : '-',
            'next_close' => $nextClose > 0 ? date('d/m/Y H:i', $nextClose) : '-',
            'next_close_in' => $nextClose > 0 ? Format::duration($nextClose - time()) : '',
            'accounts_used' => count($accounts),
            'accounts_max' => $max,
            'accounts_percent' => min(100, (int) round(count($accounts) * 100 / max(1, $max))),
            'accounts' => $rows,
            'has_accounts' => $rows !== [],
            'totals' => $totalRows,
            'buy_title' => sprintf(
                $lang['stock_buy_title'],
                htmlspecialchars((string) $planetrow['name'], ENT_QUOTES, 'UTF-8'),
                "{$planetrow['galaxy']}:{$planetrow['system']}:{$planetrow['planet']}"
            ),
            'rule_index' => sprintf(
                $lang['stock_rule_index'],
                StockExchange::formatRate(StockExchange::MIN_RATE, $point),
                StockExchange::formatRate(StockExchange::MAX_RATE, $point)
            ),
            'rule_accounts' => sprintf($lang['stock_rule_accounts'], $max),
            'available' => $available,
            'can_deposit' => $enabled && $isPlanet && $canOpen,
            'is_moon' => !$isPlanet,
            'limit_reached' => $isPlanet && !$canOpen,
            'opens_account' => $isPlanet && !$hasAccount && $canOpen,
            'result' => $result !== '' ? $lang['stock_result_' . $result] : '',
            'result_ok' => in_array($result, ['deposited', 'withdrawn'], true),
        ]);
        Page::display($page, $lang['stock_name']);
    }

    private static function icon(string $resource): string
    {
        return DEFAULT_SKINPATH . 'images/' . self::ICONS[$resource];
    }
}
