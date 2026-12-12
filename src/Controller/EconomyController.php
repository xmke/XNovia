<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\Fleet\FleetCommanders;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Market\Convoys;
use Xmke\Xnova\Game\Market\Interception;
use Xmke\Xnova\Game\Market\Market;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\StockExchange;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/** Player market, stock exchange and fleet commanders. */
final class EconomyController implements \Xmke\Xnova\Http\Controller
{
    /** Results shown after a form, as language keys mkt_result_<code>. */
    private const array MARKET_RESULTS = ['published', 'cancelled', 'accepted', 'resource', 'amount', 'ratio', 'max', 'funds', 'offer', 'own', 'closed', 'intercepting', 'convoy', 'ships', 'speed', 'late', 'launch'];
    private const array MARKET_SUCCESS = ['published', 'cancelled', 'accepted', 'intercepting'];
    /** Results shown after a form, as language keys stock_result_<code>. */
    private const array STOCK_RESULTS = ['deposited', 'withdrawn', 'amount', 'funds', 'max', 'planet', 'balance', 'closed'];
    /** Resource icons of the skin (as in the top bar). */
    private const array ICONS = ['metal' => 'metall.gif', 'crystal' => 'kristall.gif', 'deuterium' => 'deuterium.gif'];
    /** Results shown after a form, as language keys cmd_result_<code>. */
    private const array COMMANDER_RESULTS = ['recruited', 'trained', 'dismissed', 'ransomed', 'max', 'funds', 'commander', 'points', 'closed'];

    public function handle(): void
    {
        $this->market();
    }

    /**
     * Player market page: offers between players (Game\Market\Market), unlike the merchant which
     * trades with the server.
     */
    public function market(): void
    {
        global $user, $planetrow, $lang;
        Language::load('market');
        $userId = (int) $user['id'];
        ResourceUpdate::update($user, $planetrow, time());

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $result = $this->post($userId, $planetrow);
            if ($result === null) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            \Xmke\Xnova\Http\Request::redirect(Kernel::url('market', ['result' => $result]));
        }

        $filter = in_array($_GET['resource'] ?? '', Market::RESOURCES, true) ? $_GET['resource'] : null;
        $offers = [];
        foreach (Market::openOffers($userId, $filter) as $offer) {
            $offers[] = self::offerRow($offer) + [
                'seller' => $offer['seller_name'],
                'shipping' => isset($offer['galaxy'])
                    ? Format::number(Convoys::shipping($offer, $offer, $planetrow)) . ' ' . $lang['Deuterium']
                    : '-',
            ];
        }
        $own = [];
        foreach (Market::ownOffers($userId) as $offer) {
            $own[] = self::offerRow($offer) + [
                'status' => $lang['mkt_status_' . $offer['status']] ?? $offer['status'], 'is_open' => $offer['status'] === 'open',
            ];
        }
        $convoys = [];
        $targets = [];
        foreach (Convoys::inTransit() as $convoy) {
            $mine = in_array($userId, [(int) $convoy['sender_id'], (int) $convoy['recipient_id']], true);
            if ($mine) {
                $convoys[] = self::convoyRow($convoy, $userId);
            } else {
                $targets[] = self::convoyRow($convoy, $userId);
            }
        }
        // Ships of the current planet able to lie in wait for a convoy.
        $player = Player::withTechnology($user);
        $ships = [];
        foreach (GameData::elementsOfType(Element::TYPE_SHIP) as $ship) {
            $column = GameData::column($ship);
            $count = $column === null ? 0 : (int) ($planetrow[$column] ?? 0);
            if ($count > 0 && Navigation::shipSpeed($ship, $player) > 0) {
                $ships[] = ['id' => $ship, 'name' => $lang['tech'][$ship] ?? (string) $ship, 'count' => Format::number($count)];
            }
        }
        $resources = [];
        foreach (Market::RESOURCES as $resource) {
            $resources[] = [
                'key' => $resource, 'label' => $lang[ucfirst($resource)], 'stock' => Format::number(floor((float) $planetrow[$resource])),
                'selected' => $filter === $resource,
            ];
        }
        $result = in_array($_GET['result'] ?? '', self::MARKET_RESULTS, true) ? $_GET['result'] : '';

        $page = Template::render('market', $lang + [
            'resources' => $resources, 'offers' => $offers, 'has_offers' => $offers !== [], 'own' => $own, 'has_own' => $own !== [],
            'convoys' => $convoys, 'has_convoys' => $convoys !== [], 'targets' => $targets, 'has_targets' => $targets !== [], 'ships' => $ships,
            'enabled' => Features::enabled('market'), 'intercept_enabled' => Features::enabled('intercept'),
            'can_intercept' => $targets !== [] && $ships !== [] && Features::enabled('intercept'),
            'speeds' => array_map(static fn (int $speed): array => ['value' => $speed, 'percent' => $speed * 10], range(10, 1)),
            'planet' => htmlspecialchars((string) $planetrow['name'], ENT_QUOTES, 'UTF-8') . " [{$planetrow['galaxy']}:{$planetrow['system']}:{$planetrow['planet']}]",
            'rules' => Language::format($lang['mkt_rules'], [
                'minAmount' => Format::number(Market::minAmount()),
                'maxOffers' => Market::maxOpen(),
                'minRatio' => Features::int('mkt_min_ratio'),
                'maxRatio' => Features::int('mkt_max_ratio'),
            ]),
            'result' => $result === '' ? '' : $lang['mkt_result_' . $result], 'result_ok' => in_array($result, self::MARKET_SUCCESS, true),
        ]);
        Page::display($page, $lang['mkt_title']);
    }

    /** Result code of a form, null for a malformed request. */
    private function post(int $userId, array $planet): ?string
    {
        $action = $_POST['action'] ?? '';
        // Switched off by the staff: open offers can still be cancelled.
        if (($action === 'intercept' && !Features::enabled('intercept'))
            || (in_array($action, ['publish', 'accept'], true) && !Features::enabled('market'))) {
            return 'closed';
        }
        if ($action === 'publish') {
            $amount = static fn (string $field): int => (int) filter_var($_POST[$field] ?? '', FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
            $error = Market::publish(
                $userId, (int) $planet['id'],
                (string) ($_POST['offer_resource'] ?? ''), $amount('offer_amount'),
                (string) ($_POST['want_resource'] ?? ''), $amount('want_amount'),
                time()
            );
            return $error === '' ? 'published' : $error;
        }
        if ($action === 'intercept') {
            global $user;
            $ships = is_array($_POST['ship'] ?? null) ? $_POST['ship'] : [];
            $error = Interception::send(
                Player::withTechnology($user), $planet, (int) filter_var($_POST['convoy'] ?? 0, FILTER_VALIDATE_INT),
                $ships, (int) filter_var($_POST['speed'] ?? 10, FILTER_VALIDATE_INT), time()
            );
            return $error === '' ? 'intercepting' : $error;
        }
        if ($action === 'accept') {
            $error = Convoys::accept($userId, (int) $planet['id'], (int) filter_var($_POST['offer'] ?? 0, FILTER_VALIDATE_INT), time());
            return $error === '' ? 'accepted' : $error;
        }
        if ($action === 'cancel') {
            $error = Market::cancel($userId, (int) filter_var($_POST['offer'] ?? 0, FILTER_VALIDATE_INT), time());
            return $error === '' ? 'cancelled' : $error;
        }
        return null;
    }

    /** @return array<string, mixed> */
    private static function convoyRow(array $convoy, int $userId): array
    {
        global $lang;
        $resource = $convoy['resource'];
        return [
            'id' => (int) $convoy['fleet_id'],
            'cargo' => Format::number(floor((float) $convoy['fleet_resource_' . $resource])) . ' ' . $lang[ucfirst($resource)],
            'ships' => Format::number($convoy['fleet_amount']),
            'from' => "{$convoy['fleet_start_galaxy']}:{$convoy['fleet_start_system']}:{$convoy['fleet_start_planet']}",
            'to' => "{$convoy['fleet_end_galaxy']}:{$convoy['fleet_end_system']}:{$convoy['fleet_end_planet']}",
            'sender' => (string) $convoy['sender_name'], 'recipient' => (string) $convoy['recipient_name'],
            'arrival' => date('d/m H:i:s', (int) $convoy['arrival_at']),
            'remaining' => Format::duration(max(0, (int) $convoy['arrival_at'] - time())), 'incoming' => (int) $convoy['recipient_id'] === $userId,
        ];
    }

    /** @return array<string, mixed> */
    private static function offerRow(array $offer): array
    {
        global $lang;
        $offerAmount = (int) $offer['offer_amount'];
        $wantAmount = (int) $offer['want_amount'];
        return [
            'id' => (int) $offer['id'], 'offer' => Format::number($offerAmount) . ' ' . $lang[ucfirst($offer['offer_resource'])],
            'want' => Format::number($wantAmount) . ' ' . $lang[ucfirst($offer['want_resource'])],
            'rate' => number_format($wantAmount / max(1, $offerAmount), 2, ',', ''),
            'coordinates' => isset($offer['galaxy']) ? "{$offer['galaxy']}:{$offer['system']}:{$offer['planet']}" : '-',
            'date' => date('d/m H:i', (int) $offer['created_at']),
        ];
    }

    /** Stock exchange page: savings account of each planet (Game\StockExchange). */
    public function stockExchange(): void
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
                \Xmke\Xnova\Http\Request::abort(400);
            }
            \Xmke\Xnova\Http\Request::redirect(Kernel::url('stock_exchange', ['result' => $result]));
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
                'planet_id' => $planetId, 'name' => $account['name'],
                'coordinates' => "{$account['galaxy']}:{$account['system']}:{$account['planet']}",
                'is_current' => $planetId === (int) $planetrow['id'], 'resources' => [], 'pending_hint' => '',
            ];
            foreach (StockExchange::RESOURCES as $resource) {
                $values = [
                    'invested' => (int) $account[$resource], 'pending' => (int) $account[$resource . '_pending'],
                    'earned' => (int) $account['last_' . $resource], 'projected' => StockExchange::gain((int) $account[$resource], $rate),
                ];
                foreach ($values as $kind => $value) {
                    $totals[$kind][$resource] += $value;
                }
                $row['resources'][] = [
                    'label' => $lang[ucfirst($resource)], 'icon' => self::icon($resource), 'key' => $resource,
                    'invested' => Format::number($values['invested']), 'pending' => Format::number($values['pending']),
                    'has_pending' => $values['pending'] > 0, 'earned' => Format::number($values['earned']),
                    'projected' => Format::number($values['projected']),
                ];
            }
            if ($nextClose > 0 && ((int) $account['metal_pending'] + (int) $account['crystal_pending'] + (int) $account['deuterium_pending']) > 0) {
                $row['pending_hint'] = Language::format($lang['stock_pending_hint'], [
                    'activation' => date('d/m/Y H:i', $nextClose),
                    'dividend' => date('d/m/Y H:i', $nextClose + StockExchange::PERIOD),
                ]);
            }
            $rows[] = $row;
        }
        $totalRows = [];
        foreach (StockExchange::RESOURCES as $resource) {
            $totalRows[] = [
                'label' => $lang[ucfirst($resource)], 'icon' => self::icon($resource),
                'invested' => Format::number($totals['invested'][$resource] + $totals['pending'][$resource]),
                'earned' => Format::number($totals['earned'][$resource]), 'projected' => Format::number($totals['projected'][$resource]),
            ];
        }

        $isPlanet = (int) $planetrow['planet_type'] === 1;
        $hasAccount = isset($accounts[(int) $planetrow['id']]);
        $canOpen = $hasAccount || count($accounts) < $max;
        $available = [];
        foreach (StockExchange::RESOURCES as $resource) {
            $available[] = [
                'label' => $lang[ucfirst($resource)], 'icon' => self::icon($resource), 'key' => $resource,
                'amount' => Format::number(floor((float) $planetrow[$resource])), 'max' => (int) floor((float) $planetrow[$resource]),
            ];
        }
        $result = in_array($_GET['result'] ?? '', self::STOCK_RESULTS, true) ? $_GET['result'] : '';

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
            'buy_title' => Language::format($lang['stock_buy_title'], [
                'planet' => htmlspecialchars((string) $planetrow['name'], ENT_QUOTES, 'UTF-8'),
                'coordinates' => "{$planetrow['galaxy']}:{$planetrow['system']}:{$planetrow['planet']}",
            ]),
            'rule_index' => Language::format($lang['stock_rule_index'], [
                'minimum' => StockExchange::formatRate(StockExchange::MIN_RATE, $point),
                'maximum' => StockExchange::formatRate(StockExchange::MAX_RATE, $point),
            ]),
            'rule_accounts' => Language::format($lang['stock_rule_accounts'], ['maximum' => $max]),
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

    /** Fleet commanders page: recruitment, skill points, status of each admiral (Game\Fleet\FleetCommanders). */
    public function commanders(): void
    {
        global $user, $planetrow, $lang;
        Language::load('commanders');
        $userId = (int) $user['id'];
        ResourceUpdate::update($user, $planetrow, time());
        FleetCommanders::refresh($userId);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $id = (int) filter_var($_POST['commander'] ?? 0, FILTER_VALIDATE_INT);
            $error = match ($_POST['action'] ?? '') {
                'recruit' => Features::enabled('commanders') ? FleetCommanders::recruit($userId, (int) $planetrow['id'], time()) : 'closed',
                'train' => FleetCommanders::train($userId, $id, (string) ($_POST['skill'] ?? '')),
                'dismiss' => FleetCommanders::dismiss($userId, $id),
                'ransom' => FleetCommanders::payRansom($userId, (int) $planetrow['id'], $id, time()),
                default => null,
            };
            if ($error === null) {
                \Xmke\Xnova\Http\Request::abort(400);
            }
            $done = ['recruit' => 'recruited', 'train' => 'trained', 'dismiss' => 'dismissed', 'ransom' => 'ransomed'][$_POST['action']];
            \Xmke\Xnova\Http\Request::redirect(Kernel::url('commanders', ['result' => $error === '' ? $done : $error]));
        }

        $commanders = FleetCommanders::all($userId);
        $destinations = self::destinations($userId);
        $rows = [];
        foreach ($commanders as $commander) {
            $xp = (int) $commander['xp'];
            $level = FleetCommanders::level($xp);
            $next = $level < FleetCommanders::maxLevel() ? FleetCommanders::xpFor($level + 1) : 0;
            $free = FleetCommanders::freePoints($commander);
            $skills = [];
            foreach (FleetCommanders::SKILLS as $skill) {
                $points = (int) $commander[$skill];
                $skills[] = [
                    'key' => $skill, 'label' => $lang['cmd_skill_' . $skill], 'points' => $points, 'max' => FleetCommanders::maxPoints(),
                    'bonus' => $points * FleetCommanders::bonusPerPoint($skill), 'can_train' => $free > 0 && $points < FleetCommanders::maxPoints(),
                ];
            }
            $rows[] = [
                'id' => (int) $commander['id'], 'name' => $commander['name'], 'level' => $level, 'xp' => Format::number($xp),
                'next' => $next > 0 ? Format::number($next) : '-', 'progress' => $next > 0 ? min(100, (int) round($xp * 100 / $next)) : 100,
                'battles' => (int) $commander['battles'], 'free' => $free, 'skills' => $skills, 'status' => self::status($commander, $destinations),
                'is_idle' => $commander['status'] === 'idle',
                'ransom' => $commander['status'] === 'captured' ? self::ransomText(FleetCommanders::ransom($commander)) : '',
            ];
        }

        $prisoners = [];
        foreach (FleetCommanders::prisoners($userId) as $prisoner) {
            $prisoners[] = [
                'name' => $prisoner['name'], 'owner' => $prisoner['owner_name'], 'level' => FleetCommanders::level((int) $prisoner['xp']),
                'release' => date('d/m/Y H:i', (int) $prisoner['captured_at'] + FleetCommanders::captivity()),
                'ransom' => self::ransomText(FleetCommanders::ransom($prisoner)),
            ];
        }

        $alive = count($commanders);
        $cost = FleetCommanders::recruitCost($alive);
        $result = in_array($_GET['result'] ?? '', self::COMMANDER_RESULTS, true) ? $_GET['result'] : '';
        $page = Template::render('commanders', $lang + [
            'commanders' => $rows, 'has_commanders' => $rows !== [], 'alive' => $alive, 'max' => FleetCommanders::max(),
            'enabled' => Features::enabled('commanders'), 'can_recruit' => $alive < FleetCommanders::max(),
            'cost_metal' => Format::number($cost['metal']), 'cost_crystal' => Format::number($cost['crystal']),
            'cost_deuterium' => Format::number($cost['deuterium']),
            'rules' => Language::format($lang['cmd_rules'], [
                'attack' => FleetCommanders::bonusPerPoint('attack'),
                'speed' => FleetCommanders::bonusPerPoint('speed'),
                'fuel' => FleetCommanders::bonusPerPoint('fuel'),
                'maxPoints' => FleetCommanders::maxPoints(),
                'maxLevel' => FleetCommanders::maxLevel(),
                'captureChance' => Features::int('cmd_capture_chance'),
            ]),
            'result' => $result === '' ? '' : $lang['cmd_result_' . $result],
            'result_ok' => in_array($result, ['recruited', 'trained', 'dismissed', 'ransomed'], true), 'prisoners' => $prisoners,
            'has_prisoners' => $prisoners !== [],
        ]);
        Page::display($page, $lang['cmd_title']);
    }

    /**
     * Destination of the player's fleets in flight, by fleet id.
     * @return array<int, string>
     */
    private static function destinations(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT fleet_id, fleet_end_galaxy, fleet_end_system, fleet_end_planet FROM {{table}} WHERE universe_id = {{universe}} AND fleet_owner = ?',
            'fleets', [$userId]
        );
        $destinations = [];
        foreach ($rows as $row) {
            $destinations[(int) $row['fleet_id']] = "{$row['fleet_end_galaxy']}:{$row['fleet_end_system']}:{$row['fleet_end_planet']}";
        }
        return $destinations;
    }

    /** @param array<string, int> $amounts */
    private static function ransomText(array $amounts): string
    {
        global $lang;
        return Format::number($amounts['metal']) . ' ' . $lang['Metal'] . ', ' . Format::number($amounts['crystal']) . ' ' . $lang['Crystal']
            . ', ' . Format::number($amounts['deuterium']) . ' ' . $lang['Deuterium'];
    }

    private static function status(array $commander, array $destinations): string
    {
        global $lang;
        return match ($commander['status']) {
            'assigned' => Language::format($lang['cmd_status_assigned'], ['destination' => $destinations[(int) $commander['fleet_id']] ?? '?']),
            'captured' => Language::format($lang['cmd_status_captured'], ['endDate' => date('d/m/Y H:i', (int) $commander['captured_at'] + FleetCommanders::captivity())]),
            default => $lang['cmd_status_idle'],
        };
    }
}
