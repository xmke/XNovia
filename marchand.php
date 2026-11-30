<?php
/**
 * This file is part of XNova:Legacies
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

define('INSIDE' , true);
define('INSTALL' , false);
require_once dirname(__FILE__) .'/common.php';

function ModuleMarchand(array $CurrentPlanet): string
{
    global $lang, $MustacheEngine, $game_config, $user;

    includeLang('marchand');
    if ((int) $game_config['enable_marchand'] !== 1) {
        http_response_code(403);
        exit;
    }
    $parse = $lang + ['csrf_token' => csrfToken()];
    if (isset($_POST['ress'])) {
        requireCsrfPost();
        $payment = $_POST['ress'];
        $rates = ['metal' => ['cristal' => 2, 'deut' => 4],
            'cristal' => ['metal' => 0.5, 'deut' => 2],
            'deuterium' => ['metal' => 0.25, 'cristal' => 0.5]];
        if (!is_string($payment) || !isset($rates[$payment])) {
            http_response_code(400);
            exit;
        }
        $columns = ['metal' => 'metal', 'cristal' => 'crystal', 'deut' => 'deuterium'];
        $assignments = [];
        $counts = [];
        $cost = 0;
        foreach ($rates[$payment] as $field => $rate) {
            $value = $_POST[$field] ?? '';
            $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0, 'max_range' => intdiv(PHP_INT_MAX, 8)]]);
            if ($count === false) {
                http_response_code(400);
                exit;
            }
            $column = $columns[$field];
            $assignments[] = "`{$column}` = `{$column}` + ?";
            $counts[] = $count;
            $cost += $count * $rate;
        }
        if ($cost <= 0) {
            http_response_code(400);
            exit;
        }
        $debit = ['metal' => 'metal', 'cristal' => 'crystal', 'deuterium' => 'deuterium'][$payment];
        $assignments[] = "`{$debit}` = `{$debit}` - ?";
        $trade = Database::query(
            'UPDATE {{table}} SET ' . implode(', ', $assignments)
            . " WHERE id = ? AND id_owner = ? AND destruyed = 0 AND `{$debit}` >= ?",
            'planets', [...$counts, $cost, $CurrentPlanet['id'], $user['id'], $cost]
        );
        $success = $trade->rowCount() === 1;
        $parse['title'] = $lang[$success ? 'mod_ma_donet' : 'mod_ma_error'];
        $parse['mes'] = $success ? $lang['mod_ma_done'] : $lang['mod_ma_noten'];
        $PageTPL = gettemplate('message_body');
	} else {
		if (!isset($_POST['action'])) {
			$PageTPL = gettemplate('marchand_main');
		} else {
			$parse['mod_ma_res']   = "1";
			switch ($_POST['choix'] ?? '') {
				case 'metal':
					$PageTPL = gettemplate('marchand_metal');
					$parse['mod_ma_res_a'] = "2";
					$parse['mod_ma_res_b'] = "4";
					break;
				case 'cristal':
					$PageTPL = gettemplate('marchand_cristal');
					$parse['mod_ma_res_a'] = "0.5";
					$parse['mod_ma_res_b'] = "2";
					break;
				case 'deut':
					$PageTPL = gettemplate('marchand_deuterium');
					$parse['mod_ma_res_a'] = "0.25";
					$parse['mod_ma_res_b'] = "0.5";
					break;
                default:
                    http_response_code(400);
                    exit;
			}
		}
	}

	$Page    = $MustacheEngine->render ( $PageTPL, $parse );
	return  $Page;
}

	$Page = ModuleMarchand ( $planetrow );
	display ( $Page, $lang['mod_marchand'], true, '', false );

// -----------------------------------------------------------------------------------------------------------
// History version
// 1.0 - Version originelle (Tom1991)
// 1.1 - Version 2.0 de Tom1991 ajout java
// 1.2 - Chlorel moved rendering to templates and optimized calls and SQL queries.