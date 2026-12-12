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
            'announcements' => new Route(Pages\AnnouncementsController::class),
            'banned' => new Route(Pages\BannedController::class),
            'banner' => new Route(Pages\BannerController::class, identity: Identity::None, light: true),
            'buddy' => new Route(Pages\BuddyController::class),
            'buildings' => new Route(Pages\BuildingsController::class),
            'calc' => new Route(Pages\CalcController::class, identity: Identity::None),
            'csp_report' => new Route(Pages\CspReportController::class, identity: Identity::None, light: true, csrf: false),
            'changelog' => new Route(Pages\ChangelogController::class),
            'combat_report' => new Route(Pages\CombatReportController::class),
            'commanders' => new Route(Pages\CommandersController::class),
            'contact' => new Route(Pages\ContactController::class, identity: Identity::Optional),
            'support' => new Route(Pages\SupportController::class),
            'declare_shared_ip' => new Route(Pages\DeclareSharedIpController::class),
            'empire' => new Route(Pages\EmpireController::class),
            'fleet' => new Route(Pages\FleetController::class),
            'fleet_ajax' => new Route(Pages\FleetActionsController::class, action: 'galaxySending'),
            'fleet_destination' => new Route(Pages\FleetController::class, action: 'destination'),
            'fleet_group' => new Route(Pages\FleetController::class, action: 'group'),
            'fleet_mission' => new Route(Pages\FleetController::class, action: 'mission'),
            'fleet_send' => new Route(Pages\FleetController::class, action: 'send'),
            'fleetback' => new Route(Pages\FleetActionsController::class, action: 'recall'),
            'fleetshortcut' => new Route(Pages\FleetActionsController::class, action: 'shortcuts'),
            'galaxy' => new Route(Pages\GalaxyController::class),
            'galaxy2' => new Route(Pages\Galaxy2Controller::class),
            'infos' => new Route(Pages\InfosController::class),
            'jumpgate' => new Route(Pages\JumpgateController::class),
            'lobby' => new Route(Pages\Lobby\LobbyController::class, identity: Identity::Account),
            'lobby/account' => new Route(Pages\Lobby\AccountController::class, identity: Identity::Account),
            'lobby/accounts' => new Route(Pages\Lobby\AccountsController::class, identity: Identity::Account, lobbyAdmin: true),
            'lobby/universes' => new Route(Pages\Lobby\UniversesController::class, identity: Identity::Account, lobbyAdmin: true),
            'login' => new Route(Pages\LoginController::class, identity: Identity::None, light: true, loginPage: true),
            'logout' => new Route(Pages\LogoutController::class, identity: Identity::Account, light: true),
            'lostpassword' => new Route(Pages\LostpasswordController::class, identity: Identity::None),
            'market' => new Route(Pages\MarketController::class),
            'merchant' => new Route(Pages\MerchantController::class),
            'messages' => new Route(Pages\MessagesController::class),
            'missile_attack' => new Route(Pages\MissileAttackController::class),
            'multi' => new Route(Pages\MultiController::class),
            'notes' => new Route(Pages\NotesController::class),
            'officers' => new Route(Pages\OfficersController::class),
            'options' => new Route(Pages\OptionsController::class),
            'overview' => new Route(Pages\OverviewController::class),
            'phalanx' => new Route(Pages\PhalanxController::class),
            'quickfleet' => new Route(Pages\FleetActionsController::class, action: 'recyclers'),
            'records' => new Route(Pages\RecordsController::class),
            'reg' => new Route(Pages\RegController::class, identity: Identity::None),
            'resources' => new Route(Pages\ResourcesController::class),
            'resources_json' => new Route(Pages\ResourcesJsonController::class),
            'rules' => new Route(Pages\RulesController::class),
            'search' => new Route(Pages\SearchController::class),
            'stat' => new Route(Pages\StatController::class),
            'stock_exchange' => new Route(Pages\StockExchangeController::class),
            'techdetails' => new Route(Pages\TechdetailsController::class),
            'techtree' => new Route(Pages\TechtreeController::class),
            'verify-email' => new Route(Pages\VerifyEmailController::class, identity: Identity::Account),
        ];
    }

    public static function find(string $name): ?Route
    {
        return self::all()[$name] ?? null;
    }
}
