<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Lobby;

use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Core\Database;
use Xmke\Xnova\Core\Universe;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Account;
use Xmke\Xnova\Lobby\AccountSettings;
use Xmke\Xnova\Lobby\PlayerFactory;
use Xmke\Xnova\Lobby\Universes;
use Xmke\Xnova\Lobby\UniverseSettings;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\Security\RateLimit;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\UserText;

/** Lobby: universes of the account, account settings and the lobby administration (accounts, universes). */
final class LobbyController implements \Xmke\Xnova\Http\Controller
{
    /** Missions that threaten the target: attack, joint attack, moon destruction. */
    private const array HOSTILE_MISSIONS = [1, 2, 9];
    private const int PAGE_SIZE = 50;

    public function handle(): void
    {
        $this->lobby();
    }

    /**
     * Lobby: the universes, the account's players and their news; entering, joining a universe
     * and the final ranking of an archived universe.
     */
    public function lobby(): void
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
                'id' => $id, 'name' => $universe['name'], 'game_speed' => (int) $settings['game_speed'] / 2500,
                'fleet_speed' => (int) $settings['fleet_speed'] / 2500, 'resources' => (int) $settings['resource_multiplier'],
                'energy' => (int) ($settings['energy_multiplier'] ?? 1),
                'size' => sprintf('%d × %d × %d', $settings['max_galaxy'], $settings['max_system'], $settings['max_planet']),
                'opens_at' => (int) $universe['opens_at'] > $now ? date('d/m/Y H:i', (int) $universe['opens_at']) : '',
                'players' => $population[$id]['players'] ?? 0, 'online' => $population[$id]['online'] ?? 0, 'archived' => $archived,
                'archived_at' => $archived ? date('d/m/Y', (int) $universe['archived_at']) : '',
                'registration_open' => Universes::acceptsPlayers($universe, $now), 'current' => (int) ($_SESSION['universe_id'] ?? 0) === $id,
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
            'account_name' => $account['username'], 'lobby_admin' => Account::isLobbyAdmin(), 'universes' => $rows, 'no_universe' => $rows === [],
            'logout_query' => Csrf::query(), 'notice' => $this->takeNotice(),
        ]);
        Page::display($page, $lang['lobby_title'], false);
    }

    /**
     * Rank, points, unread messages and incoming hostile fleets of a player.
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
            'username' => $player['username'], 'rank' => (int) ($news['total_rank'] ?? 0),
            'points' => number_format((float) ($news['total_points'] ?? 0), 0, ',', '.'), 'messages' => (int) $player['new_message'],
            'attacks' => (int) ($news['attacks'] ?? 0), 'banned' => (int) $player['banned'] === 1, 'leaving' => (int) $player['delete_account'] === 1,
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
        \Xmke\Xnova\Http\Request::redirect(Kernel::url('overview'));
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
            'universe_id' => $universeId, 'universe_name' => $universe['name'], 'name' => $name, 'planet' => $planet, 'error' => $error,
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
                'position' => $position + 1, 'username' => $row['username'], 'alliance' => (string) ($row['ally_name'] ?? ''),
                'points' => number_format((float) $row['total_points'], 0, ',', '.'),
            ];
        }
        $page = Template::render('lobby/ranking', $lang + [
            'universe_name' => $universe['name'], 'archived_at' => date('d/m/Y', (int) $universe['archived_at']), 'rows' => $rows,
        ]);
        Page::display($page, $lang['lobby_ranking_title'], false);
    }

    private function redirect(string $notice): never
    {
        if ($notice !== '') {
            $_SESSION['lobby_notice'] = $notice;
        }
        \Xmke\Xnova\Http\Request::redirect(Kernel::url('lobby'));
    }

    private function takeNotice(): string
    {
        global $lang;
        $key = $_SESSION['lobby_notice'] ?? '';
        unset($_SESSION['lobby_notice']);
        return is_string($key) && isset($lang[$key]) ? $lang[$key] : '';
    }

    /** Lobby account: email, password, language, deletion. */
    public function account(): void
    {
        global $lang;
        Language::load('lobby');
        $account = Account::current();
        $languages = Language::available();
        $notice = '';
        $error = '';

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            if ($action === 'language') {
                $requested = $_POST['language'] ?? null;
                if (is_string($requested) && isset($languages[$requested])) {
                    AccountSettings::setLanguage((int) $account['id'], $requested);
                    $this->accountDone('lobby_saved');
                }
                $error = $lang['lobby_error_invalid'];
            } elseif (in_array($action, ['email', 'password', 'delete'], true)) {
                // A stolen session must not allow guessing the password it does not know.
                if (!RateLimit::hit(['password-check:account:' . $account['id'] => 10], 900)) {
                    RateLimit::refuse();
                }
                $current = $_POST['current_password'] ?? null;
                if (!is_string($current) || strlen($current) > 1024 || !Authentication::verify($current, $account['password'])) {
                    $error = $lang['lobby_error_password_check'];
                } else {
                    $error = $this->{$action}($account);
                }
            }
        }

        $options = [];
        $active = Language::resolve($account['lang']);
        foreach ($languages as $code => $label) {
            $options[] = ['code' => $code, 'label' => $label, 'selected' => $code === $active];
        }
        $notice = $notice !== '' ? $notice : $this->takeNotice();
        $page = Template::render('lobby/account', $lang + [
            'account_name' => $account['username'], 'email' => $account['email'], 'email_verified' => $account['verified_email'] !== null,
            'language_options' => $options, 'notice' => $notice, 'error' => $error,
        ]);
        Page::display($page, $lang['lobby_account_title'], false);
    }

    private function email(array $account): string
    {
        global $lang;
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if (strlen($email) > 64 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $lang['lobby_error_email'];
        }
        if (AccountSettings::emailTaken($email, (int) $account['id'])) {
            return $lang['lobby_error_email_taken'];
        }
        AccountSettings::setEmail((int) $account['id'], $email);
        $this->accountDone('lobby_saved');
    }

    private function password(array $account): string
    {
        global $lang;
        $password = $_POST['new_password'] ?? null;
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 1024 || $password !== ($_POST['confirm_password'] ?? null)) {
            return $lang['lobby_error_new_password'];
        }
        AccountSettings::setPassword((int) $account['id'], $password);
        Authentication::setRememberCookie('', time() - 3600);
        $this->accountDone('lobby_password_saved');
    }

    private function delete(array $account): string
    {
        global $lang;
        if (($_POST['confirm'] ?? '') !== 'on') {
            return $lang['lobby_error_delete_confirm'];
        }
        AccountSettings::delete((int) $account['id']);
        Authentication::setRememberCookie('', time() - 3600);
        \Xmke\Xnova\Security\Session::reopen();
        $_SESSION = [];
        session_regenerate_id(true);
        Page::message($lang['lobby_account_deleted'], $lang['lobby_account_title']);
    }

    private function accountDone(string $notice): never
    {
        $_SESSION['lobby_notice'] = $notice;
        \Xmke\Xnova\Http\Request::redirect(Kernel::url('lobby/account'));
    }

    /** Lobby administration: accounts, lobby bans (every universe) and lobby administrators. */
    public function accounts(): void
    {
        global $lang;
        Language::load('lobby');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            $this->change();
        }

        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $pageNumber = max(1, (int) ($_GET['p'] ?? 1));
        $where = $search === '' ? '' : 'WHERE a.username LIKE ? OR a.email LIKE ?';
        $parameters = $search === '' ? [] : [Database::containsPattern($search), Database::containsPattern($search)];
        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM {{table}}accounts AS a {$where}", '', $parameters);
        $rows = [];
        $accounts = Database::fetchAll(
            "SELECT a.id, a.username, a.email, a.verified_email, a.register_time, a.last_login, a.last_ip,
                a.lobby_admin, a.banned, a.banned_until, a.ban_reason,
                (SELECT COUNT(*) FROM {{table}}users AS u WHERE u.account_id = a.id AND u.universe_id > 0) AS players
             FROM {{table}}accounts AS a {$where} ORDER BY a.id DESC LIMIT " . (($pageNumber - 1) * self::PAGE_SIZE) . ', ' . self::PAGE_SIZE,
            '', $parameters
        );
        foreach ($accounts as $row) {
            $rows[] = [
                'id' => $row['id'], 'username' => $row['username'], 'email' => $row['email'], 'verified' => $row['verified_email'] !== null,
                'register_time' => date('d/m/Y', (int) $row['register_time']),
                'last_login' => (int) $row['last_login'] > 0 ? date('d/m/Y H:i', (int) $row['last_login']) : '-', 'last_ip' => $row['last_ip'],
                'players' => (int) $row['players'], 'lobby_admin' => (int) $row['lobby_admin'] === 1, 'banned' => (int) $row['banned'] === 1,
                'banned_until' => (int) $row['banned_until'] > 0 ? date('d/m/Y H:i', (int) $row['banned_until']) : $lang['lobby_ban_forever'],
                'ban_reason' => $row['ban_reason'], 'self' => (int) $row['id'] === Account::id(),
            ];
        }
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = Template::render('lobby/accounts', $lang + [
            'accounts' => $rows, 'search' => $search, 'total' => $total, 'page_number' => $pageNumber, 'pages' => $pages,
            'previous' => $pageNumber > 1 ? $pageNumber - 1 : null, 'next' => $pageNumber < $pages ? $pageNumber + 1 : null,
        ]);
        Page::display($page, $lang['lobby_accounts_title'], false);
    }

    /** Ban, lift a ban, or change the lobby administrator flag of one account (never one's own). */
    private function change(): never
    {
        $id = (int) ($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';
        if ($id > 0 && $id !== Account::id()) {
            if ($action === 'ban') {
                $days = max(0, min(3650, (int) ($_POST['days'] ?? 0)));
                $reason = mb_substr(is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '', 0, 255);
                Database::query(
                    'UPDATE {{table}} SET banned = 1, banned_until = ?, ban_reason = ? WHERE id = ?',
                    'accounts', [$days > 0 ? time() + $days * 86400 : 0, $reason, $id]
                );
                // The ban ends the sessions and remember-me cookies of the account.
                Database::query("DELETE FROM {{table}} WHERE account_id = ? AND purpose = 'remember'", 'auth_tokens', [$id]);
            } elseif ($action === 'unban') {
                Database::query("UPDATE {{table}} SET banned = 0, banned_until = 0, ban_reason = '' WHERE id = ?", 'accounts', [$id]);
            } elseif ($action === 'admin' || $action === 'unadmin') {
                Database::query('UPDATE {{table}} SET lobby_admin = ? WHERE id = ?', 'accounts', [(int) ($action === 'admin'), $id]);
            }
        }
        $query = array_filter(['search' => $_GET['search'] ?? null, 'p' => $_GET['p'] ?? null], 'is_string');
        \Xmke\Xnova\Http\Request::redirect(Kernel::url('lobby/accounts', $query));
    }

    /** Lobby administration: create universes, change their settings, archive them. */
    public function universes(): void
    {
        global $lang;
        Language::loadAll('lobby', 'features');
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $universe = $id > 0 ? Universes::find($id) : null;
        if ($id > 0 && $universe === null) {
            \Xmke\Xnova\Http\Request::abort(404);
        }
        $error = '';

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            if (($_POST['action'] ?? '') === 'archive' && $universe !== null) {
                if (($_POST['confirm'] ?? '') !== 'on') {
                    $error = $lang['lobby_error_archive_confirm'];
                } else {
                    Universes::archive($id);
                    $this->universesDone();
                }
            } else {
                $error = $this->saveUniverse($universe);
            }
        }

        $settings = $universe !== null ? Config::forUniverse($id) : UniverseSettings::DEFAULTS;
        $fields = [];
        foreach (UniverseSettings::EDITABLE as $name => $range) {
            if (Features::groupOf($name) !== null) {
                continue;
            }
            $value = (string) ($_POST[$name] ?? $settings[$name] ?? UniverseSettings::DEFAULTS[$name]);
            $fields[] = [
                'name' => $name, 'label' => $lang['lobby_setting_' . $name] ?? $name, 'switch' => $range === null,
                'checked' => $range === null && ($value === '1' || $value === 'on'), 'value' => $value, 'min' => $range[0] ?? 0,
                'max' => $range[1] ?? 1,
            ];
        }
        $rows = [];
        $population = Universes::population();
        $now = time();
        foreach (Universes::all() as $row) {
            $rows[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'created_at' => date('d/m/Y', (int) $row['created_at']),
                'opens_at' => (int) $row['opens_at'] > 0 ? date('d/m/Y H:i', (int) $row['opens_at']) : '-',
                'players' => $population[(int) $row['id']]['players'] ?? 0,
                'registration_open' => Universes::acceptsPlayers($row, $now),
                // Registration switched on, but the opening date is still to come.
                'not_open_yet' => (int) $row['registration_open'] === 1 && (int) $row['opens_at'] > $now,
                'archived' => Universes::isArchived($row),
            ];
        }
        $editing = $universe !== null || ($_GET['mode'] ?? '') === 'new' || $error !== '';
        $page = Template::render('lobby/universes', $lang + [
            'universes' => $rows, 'editing' => $editing, 'id' => $id, 'is_new' => $universe === null,
            'archived' => $universe !== null && Universes::isArchived($universe), 'name' => (string) ($_POST['name'] ?? $universe['name'] ?? ''),
            'opens_at' => (string) ($_POST['opens_at'] ?? ((int) ($universe['opens_at'] ?? 0) > 0 ? date('Y-m-d\TH:i', (int) $universe['opens_at']) : '')),
            'registration_open' => isset($_POST['name']) ? ($_POST['registration_open'] ?? '') === 'on' : (int) ($universe['registration_open'] ?? 1) === 1,
            'fields' => $fields,
            'feature_groups' => Features::formGroups($_POST !== [] ? array_map('strval', array_filter($_POST, 'is_string')) + array_fill_keys(self::switches(), '0') : $settings, $lang),
            'general_title' => $lang['feat_group_general'], 'error' => $error,
        ]);
        Page::display($page, $lang['lobby_universes_title'], false);
    }

    /** @param array<string, mixed>|null $universe */
    private function saveUniverse(?array $universe): string
    {
        global $lang;
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        if ($name === '' || mb_strlen($name) > 64) {
            return $lang['lobby_error_universe_name'];
        }
        $opensAt = 0;
        if (is_string($_POST['opens_at'] ?? null) && $_POST['opens_at'] !== '') {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $_POST['opens_at']);
            if ($date === false) {
                return $lang['lobby_error_invalid'];
            }
            $opensAt = $date->getTimestamp();
        }
        $current = $universe !== null ? Config::forUniverse((int) $universe['id']) : [];
        $settings = [];
        foreach (UniverseSettings::EDITABLE as $setting => $range) {
            $value = UniverseSettings::clean($setting, $_POST[$setting] ?? '0');
            if ($value === null) {
                return Language::format($lang['lobby_error_setting'], ['setting' => $lang['lobby_setting_' . $setting] ?? $lang['feat_' . $setting] ?? $setting]);
            }
            // Planets already placed must stay inside the universe.
            if (in_array($setting, UniverseSettings::SIZE, true) && isset($current[$setting]) && (int) $value < (int) $current[$setting]) {
                return Language::format($lang['lobby_error_shrink'], ['setting' => $lang['lobby_setting_' . $setting] ?? $setting]);
            }
            $settings[$setting] = $value;
        }
        $inconsistent = Features::inconsistent($settings);
        if ($inconsistent !== '') {
            return Language::format($lang['feat_inconsistent'], ['setting' => $lang['feat_' . $inconsistent] ?? $inconsistent]);
        }
        $open = ($_POST['registration_open'] ?? '') === 'on';
        if ($universe === null) {
            Universes::create($name, $opensAt, $open, $settings);
        } elseif (!Universes::isArchived($universe)) {
            Universes::update((int) $universe['id'], $name, $opensAt, $open, $settings);
        }
        $this->universesDone();
    }

    /**
     * Feature switches: an unticked box is not posted, so a form sent back shows it off.
     * @return list<string>
     */
    private static function switches(): array
    {
        return array_keys(array_filter(Features::EDITABLE, static fn (?array $range): bool => $range === null));
    }

    private function universesDone(): never
    {
        \Xmke\Xnova\Http\Request::redirect(Kernel::url('lobby/universes'));
    }
}
