<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Game\Format;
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
    private const array RESULTS = ['published', 'cancelled', 'resource', 'amount', 'ratio', 'max', 'funds', 'offer'];
    private const array SUCCESS = ['published', 'cancelled'];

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
            ];
        }
        $own = [];
        foreach (Market::ownOffers($userId) as $offer) {
            $own[] = self::offerRow($offer) + [
                'status' => $lang['mkt_status_' . $offer['status']] ?? $offer['status'],
                'is_open' => $offer['status'] === 'open',
            ];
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
            'planet' => htmlspecialchars((string) $planetrow['name'], ENT_QUOTES, 'UTF-8') . " [{$planetrow['galaxy']}:{$planetrow['system']}:{$planetrow['planet']}]",
            'rules' => sprintf($lang['mkt_rules'], Format::number(Market::MIN_AMOUNT), Market::MAX_OPEN),
            'result' => $result === '' ? '' : $lang['mkt_result_' . $result],
            'result_ok' => in_array($result, self::SUCCESS, true),
        ]);
        Page::display($page, $lang['mkt_title']);
    }

    /** Result code of a form, null for a malformed request. */
    private function post(int $userId, array $planet): ?string
    {
        $action = $_POST['action'] ?? '';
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
        if ($action === 'cancel') {
            $error = Market::cancel($userId, (int) filter_var($_POST['offer'] ?? 0, FILTER_VALIDATE_INT), time());
            return $error === '' ? 'cancelled' : $error;
        }
        return null;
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
