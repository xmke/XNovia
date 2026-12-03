<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Game\Format;
use Xmke\Xnova\Game\Element;
use Xmke\Xnova\Game\Fleet\Navigation;
use Xmke\Xnova\Game\GameData;
use Xmke\Xnova\Game\Market\Convoys;
use Xmke\Xnova\Game\Market\Interception;
use Xmke\Xnova\Game\Player;
use Xmke\Xnova\Game\Market\Market;
use Xmke\Xnova\Game\Planet\ResourceUpdate;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Player market page: offers between players (Game\Market\Market), unlike the merchant which
 * trades with the server.
 */
final class MarketController implements \Xmke\Xnova\Http\Controller
{
    /** Results shown after a form, as language keys mkt_result_<code>. */
    private const array RESULTS = ['published', 'cancelled', 'accepted', 'resource', 'amount', 'ratio', 'max', 'funds', 'offer', 'own', 'closed', 'intercepting', 'convoy', 'ships', 'speed', 'late', 'launch'];
    private const array SUCCESS = ['published', 'cancelled', 'accepted', 'intercepting'];

    public function handle(): void
    {
        global $user, $planetrow, $lang;

        Language::load('market');
        $userId = (int) $user['id'];
        ResourceUpdate::update($user, $planetrow, time());

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $result = $this->post($userId, $planetrow);
            if ($result === null) {
                http_response_code(400);
                exit;
            }
            header('Location: ' . Kernel::url('market', ['result' => $result]), true, 303);
            exit;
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
                'status' => $lang['mkt_status_' . $offer['status']] ?? $offer['status'],
                'is_open' => $offer['status'] === 'open',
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
                'key' => $resource,
                'label' => $lang[ucfirst($resource)],
                'stock' => Format::number(floor((float) $planetrow[$resource])),
                'selected' => $filter === $resource,
            ];
        }
        $result = in_array($_GET['result'] ?? '', self::RESULTS, true) ? $_GET['result'] : '';

        $page = Template::render('market', $lang + [
            'resources' => $resources,
            'offers' => $offers,
            'has_offers' => $offers !== [],
            'own' => $own,
            'has_own' => $own !== [],
            'convoys' => $convoys,
            'has_convoys' => $convoys !== [],
            'targets' => $targets,
            'has_targets' => $targets !== [],
            'ships' => $ships,
            'enabled' => Features::enabled('market'),
            'intercept_enabled' => Features::enabled('intercept'),
            'can_intercept' => $targets !== [] && $ships !== [] && Features::enabled('intercept'),
            'speeds' => array_map(static fn (int $speed): array => ['value' => $speed, 'percent' => $speed * 10], range(10, 1)),
            'planet' => htmlspecialchars((string) $planetrow['name'], ENT_QUOTES, 'UTF-8') . " [{$planetrow['galaxy']}:{$planetrow['system']}:{$planetrow['planet']}]",
            'rules' => sprintf($lang['mkt_rules'], Format::number(Market::minAmount()), Market::maxOpen(), Features::int('mkt_min_ratio'), Features::int('mkt_max_ratio')),
            'result' => $result === '' ? '' : $lang['mkt_result_' . $result],
            'result_ok' => in_array($result, self::SUCCESS, true),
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
            'sender' => (string) $convoy['sender_name'],
            'recipient' => (string) $convoy['recipient_name'],
            'arrival' => date('d/m H:i:s', (int) $convoy['arrival_at']),
            'remaining' => Format::duration(max(0, (int) $convoy['arrival_at'] - time())),
            'incoming' => (int) $convoy['recipient_id'] === $userId,
        ];
    }

    /** @return array<string, mixed> */
    private static function offerRow(array $offer): array
    {
        global $lang;

        $offerAmount = (int) $offer['offer_amount'];
        $wantAmount = (int) $offer['want_amount'];
        return [
            'id' => (int) $offer['id'],
            'offer' => Format::number($offerAmount) . ' ' . $lang[ucfirst($offer['offer_resource'])],
            'want' => Format::number($wantAmount) . ' ' . $lang[ucfirst($offer['want_resource'])],
            'rate' => number_format($wantAmount / max(1, $offerAmount), 2, ',', ''),
            'coordinates' => isset($offer['galaxy']) ? "{$offer['galaxy']}:{$offer['system']}:{$offer['planet']}" : '-',
            'date' => date('d/m H:i', (int) $offer['created_at']),
        ];
    }
}
