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
\Xmke\Xnova\Security\ContentSecurityPolicy::send();
$configPath = \Xmke\Xnova\Core\Config::path();
$mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : 'intro';
$page = (int) ($_GET['page'] ?? 1);
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Strict',
    'cookie_secure' => \Xmke\Xnova\Security\Session::https()]);
if (is_file($configPath) && filesize($configPath) > 0) {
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
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\Authentication;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Install\Schema;
use Xmke\Xnova\Install\AuthenticationSchema;
use Xmke\Xnova\Install\PointsSchema;

define('INSTALL', false);
define('IN_INSTALL', true);
define('NO_TEMPLATE_CACHE', true);

// INSIDE, ROOT_PATH, DEFAULT_SKINPATH, TEMPLATE_DIR, TEMPLATE_NAME: same values as the game.
\Xmke\Xnova\Http\Kernel::defineConstants();


include(ROOT_PATH . 'includes/constants.php');
// Server language, chosen at step 1: that of the installer, then of every new player.
$languages = Language::available();
if (is_string($_GET['lang'] ?? null) && isset($languages[$_GET['lang']])) {
    $_SESSION['installer_lang'] = $_GET['lang'];
}
Language::useServer((string) ($_SESSION['installer_lang'] ?? Language::DEFAULT_LANGUAGE));
include(ROOT_PATH . 'language/' . Language::server() . '/lang_info.cfg');
include(ROOT_PATH . 'includes/vars.php');

include(ROOT_PATH . 'includes/migrateinfo.php');

$nextPage = $page + 1;

$mainTpl = Template::get('install/ins_body');
Language::load('install/install');
switch ($mode) {
    case 'intro':
            $subTpl = Template::get('install/ins_intro');
            $bloc = $lang;
            $frame  = Template::renderString($subTpl, $bloc);
         break;

    case 'ins':
        if ($page == 1) {
            $errors = [1 => 'ins_error1', 2 => 'ins_error2', 3 => 'ins_error3', 4 => 'ins_error_tables_exist'];
            $error = (int) ($_GET['error'] ?? 0);
            if (isset($errors[$error])) {
                Page::adminMessage($lang[$errors[$error]], $lang['ins_error']);
            }

            $subTpl = Template::get('install/ins_form');
            $bloc = $lang;
            $bloc['languages'] = [];
            foreach ($languages as $code => $name) {
                $bloc['languages'][] = ['code' => $code, 'name' => $name, 'selected' => $code === Language::server()];
            }
            $frame = Template::renderString($subTpl, $bloc);
        } elseif ($page == 2) {
            $fields = [];
            foreach (['host', 'user', 'passwort', 'prefix', 'db', 'adm_user', 'adm_pass', 'adm_email', 'adm_planet'] as $field) {
                $fields[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
            }
            foreach (['adm_user', 'adm_pass', 'adm_email', 'adm_planet'] as $field) {
                if ($fields[$field] === '') {
                    header("Location: ?mode=ins&page=1&error=3");
                    exit();
                }
            }

            try {
                if (!preg_match('/^[A-Za-z0-9_]*$/D', $fields['prefix'])) {
                    throw new InvalidArgumentException('Invalid database table prefix.');
                }
                $connection = Database::connect($fields['host'], $fields['user'], $fields['passwort'], $fields['db']);
            } catch (PDOException | InvalidArgumentException $exception) {
                header("Location: ?mode=ins&page=1&error=1");
                exit();
            }

            $server = \Xmke\Xnova\Install\DatabaseServer::detect($connection);
            if (!$server->isSupported()) {
                http_response_code(500);
                Page::adminMessage(sprintf($lang['ins_error_server_version'], $server->label(), \Xmke\Xnova\Install\DatabaseServer::requirements()), $lang['ins_error']);
            }

            // All or nothing: on failure, the tables created and the settings file are removed.
            try {
                (new \Xmke\Xnova\Install\Installation($connection, $fields['prefix']))->run(
                    $configPath,
                    ['host' => $fields['host'], 'user' => $fields['user'], 'password' => $fields['passwort'], 'database' => $fields['db']],
                    $fields['adm_user'],
                    $fields['adm_email'],
                    $fields['adm_pass'],
                    $fields['adm_planet'],
                    Language::server(),
                );
            } catch (Throwable $exception) {
                if ($exception instanceof RuntimeException && $exception->getCode() === \Xmke\Xnova\Install\Installation::TABLES_EXIST) {
                    header("Location: ?mode=ins&page=1&error=4");
                    exit();
                }
                if ($exception instanceof RuntimeException && $exception->getCode() === \Xmke\Xnova\Install\Installation::CONFIG_NOT_WRITTEN) {
                    header("Location: ?mode=ins&page=1&error=2");
                    exit();
                }
                $cause = $exception;
                while (!$cause instanceof PDOException && $cause->getPrevious() !== null) {
                    $cause = $cause->getPrevious();
                }
                $code = $cause instanceof PDOException ? (int) ($cause->errorInfo[1] ?? 0) : 0;
                error_log("XNova installer failed (database error {$code}).");
                http_response_code(500);
                $message = match ($code) {
                    1419 => $lang['ins_error_trigger_binlog'],
                    1142, 1227 => $lang['ins_error_schema_permissions'],
                    default => sprintf($lang['ins_error_schema'], $code),
                };
                Page::adminMessage($message, $lang['ins_error']);
            }
            session_regenerate_id(true);
            unset($_SESSION['installer_csrf']);

            $subTpl = Template::get('install/ins_acc_done');
            $bloc   = $lang;
            $frame  = Template::renderString($subTpl, $bloc );
        }
        break;

    case 'goto':
        if ($page == 1) {
            $subTpl = Template::get('install/ins_goto_intro');
            $bloc   = $lang;
            $frame  = Template::renderString($subTpl, $bloc );
        } elseif ($page == 2) {
            if ($_GET['error'] == 1) {
            Page::adminMessage($lang['ins_error1'], $lang['ins_error']);
            }
            elseif ($_GET['error'] == 2) {
            Page::adminMessage($lang['ins_error2'], $lang['ins_error']);
            }

            $subTpl = Template::get('install/ins_goto_form');
            $bloc   = $lang;
            $frame  = Template::renderString($subTpl, $bloc );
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

            $server = \Xmke\Xnova\Install\DatabaseServer::detect($connection);
            if (!$server->isSupported()) {
                http_response_code(500);
                Page::adminMessage(sprintf($lang['ins_error_server_version'], $server->label(), \Xmke\Xnova\Install\DatabaseServer::requirements()), $lang['ins_error']);
            }

            try {
                foreach ($QryMigrate as $query) {
                    $connection->exec(str_replace('{{prefix}}', $prefix, $query));
                }
                Schema::applyUnicodeMigration($connection, Schema::unicodeMigrationPlan($connection, $prefix));
                (new \Xmke\Xnova\Install\Migrator($connection, $prefix))->migrate();
            } catch (PDOException $exception) {
                $code = (int) ($exception->errorInfo[1] ?? 0);
                error_log("XNova legacy migration failed (database error {$code}).");
                http_response_code(500);
                Page::adminMessage(sprintf($lang['ins_error_schema'], $code), $lang['ins_error']);
            }

            if (!\Xmke\Xnova\Install\ConfigFile::write($configPath, $host, $user, $pass, $db, $prefix)) {
                header("Location: ?mode=ins&page=1&error=2");
                exit();
            }

            $subTpl = Template::get('install/ins_goto_done');
            $bloc   = $lang;
            $frame  = Template::renderString($subTpl, $bloc);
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
$data                 = Template::renderString($mainTpl, $parse);

Page::display($data, "Installeur", false, false);
