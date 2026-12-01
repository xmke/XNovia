<?php
/**
 * Tis file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

require_once dirname(__DIR__) . '/includes/error-reporting.php';
header('Content-Type: text/html; charset=UTF-8');

require_once dirname(__DIR__) . '/vendor/autoload.php';
$configPath = \Xmke\Xnova\Core\Config::path();
$mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : 'intro';
$page = (int) ($_GET['page'] ?? 1);
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

session_start(['use_strict_mode' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Strict']);
$configured = is_file($configPath) && filesize($configPath) > 0;
$creatingAdmin = $mode === 'ins' && in_array($page, [3, 4], true);
if ($configured ? (!$creatingAdmin || empty($_SESSION['installer_pending_admin'])) : $creatingAdmin) {
    http_response_code(404);
    exit;
}
$_SESSION['installer_csrf'] ??= bin2hex(random_bytes(32));
$writes = ($mode === 'ins' && in_array($page, [2, 4], true)) || ($mode === 'goto' && $page === 3);
if ($writes && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || !is_string($_POST['installer_csrf'] ?? null)
    || !hash_equals($_SESSION['installer_csrf'], $_POST['installer_csrf']))) {
    http_response_code(403);
    exit;
}

require realpath(dirname(dirname(__FILE__))) . '/vendor/autoload.php';

use Xmke\Xnova\Core\Database;
use Mustache\Engine;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Install\Schema;
use Xmke\Xnova\Install\AuthenticationSchema;
use Xmke\Xnova\Install\PointsSchema;

define('INSIDE' , true);
define('INSTALL', false);
define('IN_INSTALL', true);
define('NO_TEMPLATE_CACHE', true);

define('ROOT_PATH', dirname(dirname(__FILE__)) . DIRECTORY_SEPARATOR);

define('DEFAULT_SKINPATH', '../skins/epicblue/');
define('TEMPLATE_DIR', realpath(ROOT_PATH . '/templates/'));
define('TEMPLATE_NAME', 'OpenGame');

$MustacheEngine = new Engine();


include(ROOT_PATH . 'includes/constants.php');
include(ROOT_PATH . 'language/' . Language::DEFAULT_LANGUAGE . '/lang_info.cfg');
include(ROOT_PATH . 'includes/vars.php');

include(ROOT_PATH . 'includes/migrateinfo.php');

$nextPage = $page + 1;

$mainTpl = Template::get('install/ins_body');
Language::load('install/install');
switch ($mode) {
    case 'intro':
            $subTpl = Template::get('install/ins_intro');
            $bloc = $lang;
            $frame  = $MustacheEngine->render($subTpl, $bloc);
         break;

    case 'ins':
        if ($page == 1) {
            if (isset($_GET['error']) && intval($_GET['error']) == 1) {
	            Page::adminMessage($lang['ins_error1'], $lang['ins_error']);
            }
            elseif (isset($_GET['error']) && intval($_GET['error']) == 2) {
	            Page::adminMessage($lang['ins_error2'], $lang['ins_error']);
            }

            $subTpl = Template::get('install/ins_form');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render($subTpl, $bloc);
        } else if ($page == 2) {
            $host   = $_POST['host'];
            $user   = $_POST['user'];
            $pass   = $_POST['passwort'];
            $prefix = $_POST['prefix'];
            $db     = $_POST['db'];
            
            try {
                if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
                    throw new InvalidArgumentException('Invalid database table prefix.');
                }
                $connection = Database::connect($host, $user, $pass, $db);
            } catch (PDOException | InvalidArgumentException $exception) {
                header("Location: ?mode=ins&page=1&error=1");
                exit();
            }

            try {
                $definitions = Schema::definitions();
                Schema::install($connection, $prefix, $definitions['tables'], $definitions['seed'], $definitions['triggers'], $definitions['foreignKey']);
            } catch (PDOException $exception) {
                $code = (int) ($exception->errorInfo[1] ?? 0);
                error_log("XNova installer schema failed (MySQL {$code}).");
                http_response_code(500);
                $message = match ($code) {
                    1419 => $lang['ins_error_trigger_binlog'],
                    1142, 1227 => $lang['ins_error_schema_permissions'],
                    default => sprintf($lang['ins_error_schema'], $code),
                };
                Page::adminMessage($message, $lang['ins_error']);
            }

            @mkdir(dirname($configPath), 0750, true);
            $dz = fopen($configPath, 'c');
            if (!$dz || !flock($dz, LOCK_EX) || fstat($dz)['size'] !== 0) {
	            header("Location: ?mode=ins&page=1&error=2");
	            exit();
            }
            $fileData = '<?php return ' . var_export([
                'global' => ['database' => [
                    'engine' => 'mysql',
                    'options' => ['hostname' => $host, 'username' => $user, 'password' => $pass, 'database' => $db],
                    'table_prefix' => $prefix,
                ]],
            ], true) . ';' . PHP_EOL;
            fwrite($dz, $fileData);
            fclose($dz);
            session_regenerate_id(true);
            $_SESSION['installer_pending_admin'] = true;

            $subTpl = Template::get('install/ins_form_done');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render ( $subTpl, $bloc );
        } elseif ($page == 3) {
            if (isset($_GET['error']) && intval($_GET['error']) == 3) {
            Page::adminMessage($lang['ins_error3'], $lang['ins_error']);
            }

            $subTpl = Template::get('install/ins_acc');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render ( $subTpl, $bloc );
        } elseif ($page == 4) {
            $adm_user   = $_POST['adm_user'];
            $adm_pass   = $_POST['adm_pass'];
            $adm_email  = $_POST['adm_email'];
            $adm_planet = $_POST['adm_planet'];

            if (!isset($_POST['adm_user'])) {
                header("Location: ?mode=ins&page=3&error=3");
                exit();
            }
            if (!isset($_POST['adm_pass'])) {
                header("Location: ?mode=ins&page=3&error=3");
                exit();
            }
            if (!isset($_POST['adm_email'])) {
                header("Location: ?mode=ins&page=3&error=3");
                exit();
            }
            if (!isset($_POST['adm_planet'])) {
                header("Location: ?mode=ins&page=3&error=3");
                exit();
            }

            $config = include($configPath);
            $db_host   = $config['global']['database']['options']['hostname'];
            $db_user   = $config['global']['database']['options']['username'];
            $db_pass   = $config['global']['database']['options']['password'];
            $db_db     = $config['global']['database']['options']['database'];
            $db_prefix = $config['global']['database']['table_prefix'];

            try {
                Database::connect($db_host, $db_user, $db_pass, $db_db);
            } catch (PDOException | InvalidArgumentException $exception) {
                header("Location: ?mode=ins&page=1&error=1");
                exit();
            }

            $QryInsertAdm  = "INSERT INTO {{table}} SET ";
            $QryInsertAdm .= "`id`                = '1', ";
            $QryInsertAdm .= "`username`          = ?, ";
            $QryInsertAdm .= "`email`             = ?, ";
            $QryInsertAdm .= "`authlevel`         = '3', ";
            $QryInsertAdm .= "`id_planet`         = '1', ";
            $QryInsertAdm .= "`galaxy`            = '1', ";
            $QryInsertAdm .= "`system`            = '1', ";
            $QryInsertAdm .= "`planet`            = '1', ";
            $QryInsertAdm .= "`current_planet`    = '1', ";
            $QryInsertAdm .= "`register_time`     = '". time() ."', ";
            $QryInsertAdm .= "`password`          = ?;";
            Database::query($QryInsertAdm, 'users', [$adm_user, $adm_email, Authentication::hash($adm_pass)]);
            unset($_SESSION['installer_pending_admin'], $_SESSION['installer_csrf']);

            $QryAddAdmPlt  = "INSERT INTO {{table}} SET ";
            $QryAddAdmPlt .= "`name`              = ?, ";
            $QryAddAdmPlt .= "`id_owner`          = '1', ";
            $QryAddAdmPlt .= "`galaxy`            = '1', ";
            $QryAddAdmPlt .= "`system`            = '1', ";
            $QryAddAdmPlt .= "`planet`            = '1', ";
            $QryAddAdmPlt .= "`last_update`       = '". time() ."', ";
            $QryAddAdmPlt .= "`planet_type`       = '1', ";
            $QryAddAdmPlt .= "`image`             = 'normaltempplanet02', ";
            $QryAddAdmPlt .= "`diameter`          = '12750', ";
            $QryAddAdmPlt .= "`field_max`         = '163', ";
            $QryAddAdmPlt .= "`temp_min`          = '47', ";
            $QryAddAdmPlt .= "`temp_max`          = '87', ";
            $QryAddAdmPlt .= "`metal`             = '500', ";
            $QryAddAdmPlt .= "`metal_perhour`     = '0', ";
            $QryAddAdmPlt .= "`metal_max`         = '1000000', ";
            $QryAddAdmPlt .= "`crystal`           = '500', ";
            $QryAddAdmPlt .= "`crystal_perhour`   = '0', ";
            $QryAddAdmPlt .= "`crystal_max`       = '1000000', ";
            $QryAddAdmPlt .= "`deuterium`         = '500', ";
            $QryAddAdmPlt .= "`deuterium_perhour` = '0', ";
            $QryAddAdmPlt .= "`deuterium_max`     = '1000000';";
            Database::query($QryAddAdmPlt, 'planets', [$adm_planet]);

            $QryAddAdmGlx  = "INSERT INTO {{table}} SET ";
            $QryAddAdmGlx .= "`galaxy`            = '1', ";
            $QryAddAdmGlx .= "`system`            = '1', ";
            $QryAddAdmGlx .= "`planet`            = '1', ";
            $QryAddAdmGlx .= "`id_planet`         = '1'; ";
            Database::query($QryAddAdmGlx, 'galaxy');

            Database::query("UPDATE {{table}} SET `config_value` = '1' WHERE `config_name` = 'LastAssignedGalaxyPos';", 'config');
            Database::query("UPDATE {{table}} SET `config_value` = '1' WHERE `config_name` = 'LastAssignedSystemPos';", 'config');
            Database::query("UPDATE {{table}} SET `config_value` = '1' WHERE `config_name` = 'LastAssignedPlanetPos';", 'config');
            Database::query("UPDATE {{table}} SET `config_value` = `config_value` + '1' WHERE `config_name` = 'users_amount' LIMIT 1;", 'config');

            $subTpl = Template::get('install/ins_acc_done');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render ( $subTpl, $bloc );
        }
        break;

    case 'goto':
        if ($page == 1) {
            $subTpl = Template::get('install/ins_goto_intro');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render ( $subTpl, $bloc );
        } elseif ($page == 2) {
            if ($_GET['error'] == 1) {
            Page::adminMessage($lang['ins_error1'], $lang['ins_error']);
            }
            elseif ($_GET['error'] == 2) {
            Page::adminMessage($lang['ins_error2'], $lang['ins_error']);
            }

            $subTpl = Template::get('install/ins_goto_form');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render ( $subTpl, $bloc );
        } elseif ($page == 3) {
            $host   = $_POST['host'];
            $user   = $_POST['user'];
            $pass   = $_POST['passwort'];
            $prefix = $_POST['prefix'];
            $db     = $_POST['db'];

            try {
                if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
                    throw new InvalidArgumentException('Invalid database table prefix.');
                }
                $connection = Database::connect($host, $user, $pass, $db);
            } catch (PDOException | InvalidArgumentException $exception) {
                header("Location: ?mode=goto&page=2&error=1");
                exit();
            }

            try {
                foreach ($QryMigrate as $query) {
                    $connection->exec(str_replace('{{prefix}}', $prefix, $query));
                }
                Schema::applyUnicodeMigration($connection, Schema::unicodeMigrationPlan($connection, $prefix));
                AuthenticationSchema::install($connection, $prefix);
                PointsSchema::install($connection, $prefix);
                \Xmke\Xnova\Install\BannedSchema::install($connection, $prefix);
            } catch (PDOException $exception) {
                $code = (int) ($exception->errorInfo[1] ?? 0);
                error_log("XNova legacy migration failed (MySQL {$code}).");
                http_response_code(500);
                Page::adminMessage(sprintf($lang['ins_error_schema'], $code), $lang['ins_error']);
            }

            @mkdir(dirname($configPath), 0750, true);
            $dz = fopen($configPath, 'c');
            if (!$dz || !flock($dz, LOCK_EX) || fstat($dz)['size'] !== 0) {
                header("Location: ?mode=ins&page=1&error=2");
                exit();
            }

            $fileData = '<?php return ' . var_export([
                'global' => ['database' => [
                    'engine' => 'mysql',
                    'options' => ['hostname' => $host, 'username' => $user, 'password' => $pass, 'database' => $db],
                    'table_prefix' => $prefix,
                ]],
            ], true) . ';' . PHP_EOL;
            fwrite($dz, $fileData);
            fclose($dz);

            $subTpl = Template::get('install/ins_goto_done');
            $bloc   = $lang;
            $frame  = $MustacheEngine->render($subTpl, $bloc);
         }
         break;

    case 'bye':
            header("Location: ../");
         break;

    default:
        header('Location: ?mode=intro');
        die();
}


$parse                 = $lang;
$parse['ins_state']    = $page;
$parse['ins_page']     = $frame;
$parse['dis_ins_btn']  = "?mode=$mode&page=$nextPage";
$parse['installer_csrf'] = $_SESSION['installer_csrf'] ?? '';
$data                 = $MustacheEngine->render($mainTpl, $parse);

Page::display($data, "Installeur", false, false);
