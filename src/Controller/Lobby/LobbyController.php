<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Lobby;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Lobby\PlayerFactory;
use Xmke\Xnova\Lobby\Universes;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;

/**
 * Lobby: the universes, the account's players and their news; entering, joining a universe
 * and the final ranking of an archived universe.
 */
final class LobbyController implements \Xmke\Xnova\Http\Controller
{
    /** Missions that threaten the target: attack, joint attack, moon destruction. */
    private const array HOSTILE_MISSIONS = [1, 2, 9];

    public function handle(): void
    {
        global $lang;

        Language::load('lobby');
        $account = Account::current();
        $mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : '';
        $universeId = (int) ($_POST['universe'] ?? $_GET['universe'] ?? 0);

        if ($mode === 'enter') {
            Csrf::requirePost();
            $this->enter($account, $universeId);
        }
        if ($mode === 'join') {
            $this->join($account, $universeId);
        }
        if ($mode === 'ranking') {
            $this->ranking($universeId);
        }

        $now = time();
        $players = Account::players((int) $account['id']);
        $population = Universes::population();
        $rows = [];
        foreach (Universes::all() as $universe) {
            $id = (int) $universe['id'];
            $settings = Config::forUniverse($id);
            $player = $players[$id] ?? null;
            $archived = Universes::isArchived($universe);
            $row = [
                'id' => $id,
                'name' => $universe['name'],
                'game_speed' => (int) $settings['game_speed'] / 2500,
                'fleet_speed' => (int) $settings['fleet_speed'] / 2500,
                'resources' => (int) $settings['resource_multiplier'],
                'energy' => (int) ($settings['energy_multiplier'] ?? 1),
                'size' => sprintf('%d × %d × %d', $settings['max_galaxy'], $settings['max_system'], $settings['max_planet']),
                'opens_at' => (int) $universe['opens_at'] > $now ? date('d/m/Y H:i', (int) $universe['opens_at']) : '',
                'players' => $population[$id]['players'] ?? 0,
                'online' => $population[$id]['online'] ?? 0,
                'archived' => $archived,
                'archived_at' => $archived ? date('d/m/Y', (int) $universe['archived_at']) : '',
                'registration_open' => Universes::acceptsPlayers($universe, $now),
                'current' => (int) ($_SESSION['universe_id'] ?? 0) === $id,
                'player' => null,
            ];
            if ($player !== null && !$archived) {
                $row['player'] = $this->playerSummary($id, $player, $now) + [
                    'can_enter' => Universes::canEnter($universe, $player, Account::isLobbyAdmin(), $now),
                ];
            }
            $row['can_join'] = $player === null && Universes::acceptsPlayers($universe, $now, Account::isLobbyAdmin());
            $rows[] = $row;
        }

        $page = Template::render('lobby/lobby', $lang + [
            'account_name' => $account['username'],
            'lobby_admin' => Account::isLobbyAdmin(),
            'universes' => $rows,
            'no_universe' => $rows === [],
            'logout_query' => Csrf::query(),
            'notice' => $this->takeNotice(),
        ]);
        Page::display($page, $lang['lobby_title'], false);
    }

    /**
     * Rank, points, unread messages and incoming hostile fleets of a player.
     *
     * @param array<string, mixed> $player
     * @return array<string, mixed>
     */
    private function playerSummary(int $universe, array $player, int $now): array
    {
        $hostile = implode(', ', self::HOSTILE_MISSIONS);
        $news = Universe::within($universe, static fn (): ?array => Database::fetch(
            "SELECT s.total_points, s.total_rank,
                (SELECT COUNT(*) FROM {{table}}fleets AS f
                 WHERE f.universe_id = {{universe}} AND f.fleet_target_owner = ? AND f.fleet_owner <> ?
                 AND f.fleet_mess = 0 AND f.fleet_start_time > ? AND f.fleet_mission IN ({$hostile})) AS attacks
             FROM (SELECT 1) AS one
             LEFT JOIN {{table}}statpoints AS s ON s.universe_id = {{universe}} AND s.stat_type = 1 AND s.stat_code = 1 AND s.id_owner = ?",
            '', [$player['id'], $player['id'], $now, $player['id']]
        ));
        return [
            'username' => $player['username'],
            'rank' => (int) ($news['total_rank'] ?? 0),
            'points' => number_format((float) ($news['total_points'] ?? 0), 0, ',', '.'),
            'messages' => (int) $player['new_message'],
            'attacks' => (int) ($news['attacks'] ?? 0),
            'banned' => (int) $player['banned'] === 1,
            'leaving' => (int) $player['delete_account'] === 1,
        ];
    }

    /** Make the universe the one of the session, then open its overview. */
    private function enter(array $account, int $universeId): never
    {
        $universe = Universes::find($universeId);
        $player = Account::players((int) $account['id'])[$universeId] ?? null;
        if ($universe === null || !Universes::canEnter($universe, $player, Account::isLobbyAdmin(), time())) {
            $this->redirect('lobby_cannot_enter');
        }
        $_SESSION['universe_id'] = $universeId;
        header('Location: ' . Kernel::url('overview'), true, 303);
        exit;
    }

    private function join(array $account, int $universeId): never
    {
        global $lang;

        $universe = Universes::find($universeId);
        if ($universe === null || !Universes::acceptsPlayers($universe, time(), Account::isLobbyAdmin()) || isset(Account::players((int) $account['id'])[$universeId])) {
            $this->redirect('lobby_cannot_join');
        }
        $error = '';
        $name = (string) $account['username'];
        $planet = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            if (!RateLimit::hit(['join:account:' . $account['id'] => 10], 3600)) {
                RateLimit::refuse(3600);
            }
            $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
            $planet = is_string($_POST['planet'] ?? null) ? trim($_POST['planet']) : '';
            if (preg_match(PlayerFactory::NAME_PATTERN, $name) !== 1) {
                $error = $lang['lobby_error_name'];
            } elseif (preg_match(PlayerFactory::PLANET_PATTERN, $planet) !== 1) {
                $error = $lang['lobby_error_planet'];
            } elseif (($_POST['rules'] ?? '') !== 'on') {
                $error = $lang['lobby_error_rules'];
            } elseif (PlayerFactory::nameTaken($universeId, $name)) {
                $error = $lang['lobby_error_name_taken'];
            } else {
                PlayerFactory::create($universeId, $account, $name, UserText::sanitize($planet));
                $this->enter($account, $universeId);
            }
        }
        $page = Template::render('lobby/join', $lang + [
            'universe_id' => $universeId,
            'universe_name' => $universe['name'],
            'name' => $name,
            'planet' => $planet,
            'error' => $error,
        ]);
        Page::display($page, $lang['lobby_join_title'], false);
    }

    private function ranking(int $universeId): never
    {
        global $lang;

        $universe = Universes::find($universeId);
        if ($universe === null || !Universes::isArchived($universe)) {
            $this->redirect('');
        }
        $rows = [];
        foreach (Universes::ranking($universeId, 100) as $position => $row) {
            $rows[] = [
                'position' => $position + 1,
                'username' => $row['username'],
                'alliance' => (string) ($row['ally_name'] ?? ''),
                'points' => number_format((float) $row['total_points'], 0, ',', '.'),
            ];
        }
        $page = Template::render('lobby/ranking', $lang + [
            'universe_name' => $universe['name'],
            'archived_at' => date('d/m/Y', (int) $universe['archived_at']),
            'rows' => $rows,
        ]);
        Page::display($page, $lang['lobby_ranking_title'], false);
    }

    private function redirect(string $notice): never
    {
        if ($notice !== '') {
            $_SESSION['lobby_notice'] = $notice;
        }
        header('Location: ' . Kernel::url('lobby'), true, 303);
        exit;
    }

    private function takeNotice(): string
    {
        global $lang;
        $key = $_SESSION['lobby_notice'] ?? '';
        unset($_SESSION['lobby_notice']);
        return is_string($key) && isset($lang[$key]) ? $lang[$key] : '';
    }
}
