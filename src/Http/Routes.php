<?php

declare(strict_types=1);

namespace Xmke\Xnova\Http;

use Xmke\Xnova\Controller as Pages;

/**
 * Pages of the game, by the value of the "page" parameter of index.php.
 */
final class Routes
{
    public const string DEFAULT = 'overview';

    /** @return array<string, Route> */
    public static function all(): array
    {
        static $routes = null;
        return $routes ??= [
            'admin/ClearTplCache' => new Route(Pages\Admin\MaintenanceController::class, admin: true, light: true, action: 'clearTemplateCache'),
            'admin/ElementQueueFixer' => new Route(Pages\Admin\MaintenanceController::class, admin: true, action: 'queueFixer'),
            'admin/ShowFlyingFleets' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'flyingFleets'),
            'admin/active_planets' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'activePlanets'),
            'admin/add_money' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'addMoney'),
            'admin/add_moon' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'addMoon'),
            'admin/banned' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'ban'),
            'admin/change_password' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'changePassword'),
            'admin/declare_list' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'declarations'),
            'admin/errors' => new Route(Pages\Admin\MaintenanceController::class, admin: true, action: 'errors'),
            'admin/mass_message' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'massMessage'),
            'admin/messagelist' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'messages'),
            'admin/moonlist' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'moons'),
            'admin/multi' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'multi'),
            'admin/overview' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'overview'),
            'admin/panel' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'panel'),
            'admin/planetlist' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'planets'),
            'admin/random_players' => new Route(Pages\Admin\MaintenanceController::class, admin: true, action: 'randomPlayers'),
            'admin/reset_universe' => new Route(Pages\Admin\MaintenanceController::class, admin: true, action: 'resetUniverse'),
            'admin/settings' => new Route(Pages\Admin\MaintenanceController::class, admin: true, action: 'settings'),
            'admin/sales' => new Route(Pages\Admin\UniverseController::class, admin: true, action: 'sales'),
            'admin/migrations' => new Route(Pages\Admin\UniverseController::class, admin: true, action: 'migrations'),
            'admin/statbuilder' => new Route(Pages\Admin\MaintenanceController::class, admin: true, cli: true, action: 'statBuilder'),
            'admin/unbanned' => new Route(Pages\Admin\PlayerToolsController::class, admin: true, action: 'unban'),
            'admin/userlist' => new Route(Pages\Admin\ListsController::class, admin: true, action: 'users'),
            'admin/restore' => new Route(Pages\Admin\ModerationController::class, admin: true, action: 'restoration'),
            'admin/health' => new Route(Pages\Admin\MonitoringController::class, admin: true, action: 'health'),
            'admin/tickets' => new Route(Pages\Admin\ModerationController::class, admin: true, action: 'tickets'),
            'admin/statistics' => new Route(Pages\Admin\MonitoringController::class, admin: true, action: 'statistics'),
            'admin/events' => new Route(Pages\Admin\UniverseController::class, admin: true, action: 'events'),
            'admin/features' => new Route(Pages\Admin\UniverseController::class, admin: true, action: 'features'),
            'admin/announcements' => new Route(Pages\Admin\UniverseController::class, admin: true, action: 'announcements'),
            'admin/anomalies' => new Route(Pages\Admin\DetectionController::class, admin: true, action: 'anomalies'),
            'admin/multi_detect' => new Route(Pages\Admin\DetectionController::class, admin: true, action: 'multiAccounts'),
            'admin/alliances' => new Route(Pages\Admin\EditorController::class, admin: true, action: 'alliances'),
            'admin/editor' => new Route(Pages\Admin\EditorController::class, admin: true),
            'admin/sanctions' => new Route(Pages\Admin\ModerationController::class, admin: true, action: 'sanctions'),
            'admin/search' => new Route(Pages\Admin\DetectionController::class, admin: true, action: 'search'),
            'admin/player' => new Route(Pages\Admin\ModerationController::class, admin: true, action: 'player'),
            'admin/staff_log' => new Route(Pages\Admin\MonitoringController::class, admin: true, action: 'staffLog'),
            'admin/variables' => new Route(Pages\Admin\VariablesController::class, admin: true),
            'alliance' => new Route(Pages\AllianceController::class),
            'announcements' => new Route(Pages\PagesController::class, action: 'announcements'),
            'banned' => new Route(Pages\PagesController::class, action: 'banned'),
            'banner' => new Route(Pages\CommunityController::class, identity: Identity::None, light: true, action: 'banner'),
            'buddy' => new Route(Pages\CommunityController::class, action: 'buddy'),
            'buildings' => new Route(Pages\PagesController::class, action: 'buildings'),
            'calc' => new Route(Pages\CalcController::class, identity: Identity::None),
            'csp_report' => new Route(Pages\ServiceController::class, identity: Identity::None, light: true, csrf: false, action: 'cspReport'),
            'changelog' => new Route(Pages\PagesController::class, action: 'changelog'),
            'combat_report' => new Route(Pages\PagesController::class, action: 'combatReport'),
            'commanders' => new Route(Pages\EconomyController::class, action: 'commanders'),
            'contact' => new Route(Pages\PagesController::class, identity: Identity::Optional, action: 'contact'),
            'support' => new Route(Pages\ServiceController::class, action: 'support'),
            'declare_shared_ip' => new Route(Pages\PagesController::class, action: 'declareSharedIp'),
            'empire' => new Route(Pages\PagesController::class, action: 'empire'),
            'fleet' => new Route(Pages\FleetController::class),
            'fleet_ajax' => new Route(Pages\FleetActionsController::class, action: 'galaxySending'),
            'fleet_destination' => new Route(Pages\FleetController::class, action: 'destination'),
            'fleet_group' => new Route(Pages\FleetController::class, action: 'group'),
            'fleet_mission' => new Route(Pages\FleetController::class, action: 'mission'),
            'fleet_send' => new Route(Pages\FleetController::class, action: 'send'),
            'fleetback' => new Route(Pages\FleetActionsController::class, action: 'recall'),
            'fleetshortcut' => new Route(Pages\FleetActionsController::class, action: 'shortcuts'),
            'galaxy' => new Route(Pages\GalaxyController::class),
            'galaxy2' => new Route(Pages\GalaxyController::class, action: 'galaxy2'),
            'infos' => new Route(Pages\InfosController::class),
            'jumpgate' => new Route(Pages\GalaxyController::class, action: 'jumpgate'),
            'lobby' => new Route(Pages\Lobby\LobbyController::class, identity: Identity::Account),
            'lobby/account' => new Route(Pages\Lobby\LobbyController::class, identity: Identity::Account, action: 'account'),
            'lobby/accounts' => new Route(Pages\Lobby\LobbyController::class, identity: Identity::Account, lobbyAdmin: true, action: 'accounts'),
            'lobby/universes' => new Route(Pages\Lobby\LobbyController::class, identity: Identity::Account, lobbyAdmin: true, action: 'universes'),
            'login' => new Route(Pages\AuthController::class, identity: Identity::None, light: true, loginPage: true, action: 'login'),
            'logout' => new Route(Pages\PagesController::class, identity: Identity::Account, light: true, action: 'logout'),
            'lostpassword' => new Route(Pages\AuthController::class, identity: Identity::None, action: 'lostPassword'),
            'market' => new Route(Pages\EconomyController::class, action: 'market'),
            'merchant' => new Route(Pages\CommunityController::class, action: 'merchant'),
            'messages' => new Route(Pages\MessagesController::class),
            'missile_attack' => new Route(Pages\GalaxyController::class, action: 'missileAttack'),
            'multi' => new Route(Pages\PagesController::class, action: 'multi'),
            'notes' => new Route(Pages\NotesController::class),
            'officers' => new Route(Pages\CommunityController::class, action: 'officers'),
            'options' => new Route(Pages\OptionsController::class),
            'overview' => new Route(Pages\OverviewController::class),
            'phalanx' => new Route(Pages\GalaxyController::class, action: 'phalanx'),
            'quickfleet' => new Route(Pages\FleetActionsController::class, action: 'recyclers'),
            'records' => new Route(Pages\CommunityController::class, action: 'records'),
            'reg' => new Route(Pages\AuthController::class, identity: Identity::None, action: 'register'),
            'resources' => new Route(Pages\ResourcesController::class),
            // Polled every 30 seconds by every open page: light (no planet list, no periodic tasks).
            'resources_json' => new Route(Pages\ServiceController::class, light: true, action: 'resourcesJson'),
            'rules' => new Route(Pages\PagesController::class, action: 'rules'),
            'search' => new Route(Pages\PagesController::class, action: 'search'),
            'stat' => new Route(Pages\CommunityController::class, action: 'stat'),
            'stock_exchange' => new Route(Pages\EconomyController::class, action: 'stockExchange'),
            'techdetails' => new Route(Pages\PagesController::class, action: 'techdetails'),
            'techtree' => new Route(Pages\PagesController::class, action: 'techtree'),
            'verify-email' => new Route(Pages\AuthController::class, identity: Identity::Account, action: 'verifyEmail'),
        ];
    }

    public static function find(string $name): ?Route
    {
        return self::all()[$name] ?? null;
    }
}
