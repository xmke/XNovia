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
            'admin/ClearTplCache' => new Route(Pages\Admin\ClearTplCacheController::class, admin: true, light: true),
            'admin/ElementQueueFixer' => new Route(Pages\Admin\ElementQueueFixerController::class, admin: true),
            'admin/ShowFlyingFleets' => new Route(Pages\Admin\ShowFlyingFleetsController::class, admin: true),
            'admin/active_planets' => new Route(Pages\Admin\ActivePlanetsController::class, admin: true),
            'admin/add_money' => new Route(Pages\Admin\AddMoneyController::class, admin: true),
            'admin/add_moon' => new Route(Pages\Admin\AddMoonController::class, admin: true),
            'admin/banned' => new Route(Pages\Admin\BannedController::class, admin: true),
            'admin/change_password' => new Route(Pages\Admin\ChangePasswordController::class, admin: true),
            'admin/declare_list' => new Route(Pages\Admin\DeclareListController::class, admin: true),
            'admin/errors' => new Route(Pages\Admin\ErrorsController::class, admin: true),
            'admin/mass_message' => new Route(Pages\Admin\MassMessageController::class, admin: true),
            'admin/messagelist' => new Route(Pages\Admin\MessagelistController::class, admin: true),
            'admin/moonlist' => new Route(Pages\Admin\MoonlistController::class, admin: true),
            'admin/multi' => new Route(Pages\Admin\MultiController::class, admin: true),
            'admin/overview' => new Route(Pages\Admin\OverviewController::class, admin: true),
            'admin/panel' => new Route(Pages\Admin\PanelController::class, admin: true),
            'admin/planetlist' => new Route(Pages\Admin\PlanetlistController::class, admin: true),
            'admin/random_players' => new Route(Pages\Admin\RandomPlayersController::class, admin: true),
            'admin/reset_universe' => new Route(Pages\Admin\ResetUniverseController::class, admin: true),
            'admin/settings' => new Route(Pages\Admin\SettingsController::class, admin: true),
            'admin/sales' => new Route(Pages\Admin\SalesController::class, admin: true),
            'admin/migrations' => new Route(Pages\Admin\MigrationsController::class, admin: true),
            'admin/statbuilder' => new Route(Pages\Admin\StatbuilderController::class, admin: true, cli: true),
            'admin/unbanned' => new Route(Pages\Admin\UnbannedController::class, admin: true),
            'admin/userlist' => new Route(Pages\Admin\UserlistController::class, admin: true),
            'admin/restore' => new Route(Pages\Admin\RestoreController::class, admin: true),
            'admin/health' => new Route(Pages\Admin\HealthController::class, admin: true),
            'admin/tickets' => new Route(Pages\Admin\TicketsController::class, admin: true),
            'admin/statistics' => new Route(Pages\Admin\StatisticsController::class, admin: true),
            'admin/events' => new Route(Pages\Admin\EventsController::class, admin: true),
            'admin/features' => new Route(Pages\Admin\FeaturesController::class, admin: true),
            'admin/announcements' => new Route(Pages\Admin\AnnouncementsController::class, admin: true),
            'admin/anomalies' => new Route(Pages\Admin\AnomaliesController::class, admin: true),
            'admin/multi_detect' => new Route(Pages\Admin\MultiDetectController::class, admin: true),
            'admin/alliances' => new Route(Pages\Admin\AlliancesController::class, admin: true),
            'admin/editor' => new Route(Pages\Admin\EditorController::class, admin: true),
            'admin/sanctions' => new Route(Pages\Admin\SanctionsController::class, admin: true),
            'admin/search' => new Route(Pages\Admin\SearchController::class, admin: true),
            'admin/player' => new Route(Pages\Admin\PlayerSheetController::class, admin: true),
            'admin/staff_log' => new Route(Pages\Admin\StaffLogController::class, admin: true),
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
            'fleet_ajax' => new Route(Pages\FleetAjaxController::class),
            'fleet_destination' => new Route(Pages\FleetDestinationController::class),
            'fleet_group' => new Route(Pages\FleetGroupController::class),
            'fleet_mission' => new Route(Pages\FleetMissionController::class),
            'fleet_send' => new Route(Pages\FleetSendController::class),
            'fleetback' => new Route(Pages\FleetbackController::class),
            'fleetshortcut' => new Route(Pages\FleetshortcutController::class),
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
            'quickfleet' => new Route(Pages\QuickfleetController::class),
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
