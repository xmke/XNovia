<?php

// Page code moved from options.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\UserText;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class OptionsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $game_config;

        Language::load('options');





        $mode = $_GET['mode'] ?? '';
        $languages = Language::available();
        $activeLanguage = Language::resolve($user['lang'] ?? null);
        $languageError = false;
        if ($mode === 'language') {
            Csrf::requirePost();
            $requested = $_POST['language'] ?? null;
            if (is_string($requested) && isset($languages[$requested])) {
                \Xmke\Xnova\Lobby\AccountSettings::setLanguage((int) $user['account_id'], $requested);
                $_SESSION['options_language_saved'] = true;
                header('Location: index.php?page=options', true, 303);
                exit;
            }
            http_response_code(400);
            $languageError = true;
        } elseif ($mode === 'exit') {
            Csrf::requirePost();
            $saved = ($_POST['exit_modus'] ?? null) === 'on' && self::endPlayerVacation((int) $user['id']);
            Page::message($lang[$saved ? 'succeful_save' : 'You_cant_exit_vmode'], $lang[$saved ? 'Options' : 'Error']);
        } elseif ($mode === 'change') {
            Csrf::requirePost();
            $result = self::savePlayerOptions($user, $_POST, $game_config);
            if ($result !== 'succeful_save') {
                http_response_code(400);
            }
            Page::message($lang[$result], $lang['Options']);
        }

        $parse = $lang + ['csrf_token' => Csrf::token()];
        $parse['language_options'] = [];
        foreach ($languages as $code => $label) {
            $parse['language_options'][] = ['code' => $code, 'label' => $label, 'selected' => $code === $activeLanguage];
        }
        $parse['language_error'] = $languageError;
        $parse['language_saved'] = !empty($_SESSION['options_language_saved']);
        unset($_SESSION['options_language_saved']);
        $parse['language_form'] = Template::render('options_language', $parse);

        $parse['opt_usern_data'] = $user['username'];
        $parse['opt_probe_data'] = $user['spy_probe_count'];
        $parse['opt_toolt_data'] = $user['settings_tooltiptime'];
        $parse['opt_fleet_data'] = $user['settings_fleetactions'];
        $parse['opt_allyl_data'] = (bool) $user['settings_allylogo'];
        $parse['opt_delac_data'] = (bool) $user['delete_account'];
        $parse['user_settings_esp'] = (bool) $user['settings_esp'];
        $parse['user_settings_wri'] = (bool) $user['settings_wri'];
        $parse['user_settings_mis'] = (bool) $user['settings_mis'];
        $parse['user_settings_bud'] = (bool) $user['settings_bud'];
        $parse['planetsort_id'] = (int) $user['planet_sort'] === 0;
        $parse['planetsort_name'] = (int) $user['planet_sort'] === 1;
        $parse['planetsort_coords'] = (int) $user['planet_sort'] === 2;
        $parse['planetsortorder_desc'] = (int) $user['planet_sort_order'] === 1;
        $parse['planetsortorder_asc'] = (int) $user['planet_sort_order'] === 0;
        $parse['vacation_until'] = date('d.m.Y G:i:s', (int) $user['vacation_until']);
        $parse['vacation_can_exit'] = (int) $user['vacation_until'] <= time();
        $template = $user['vacation_mode'] ? 'options_body_vmode' : 'options_body';
        Page::display(Template::renderString(Template::get($template), $parse), $lang['Options'], false);
        
    }

    private static function endPlayerVacation(int $userId): bool
    {
        return Database::transaction(static function () use ($userId): bool {
            $changed = Database::query(
                'UPDATE {{table}} SET vacation_mode = 0, vacation_until = 0
             WHERE universe_id = {{universe}} AND id = ? AND vacation_mode = 1 AND vacation_until <= ?',
                'users', [$userId, time()]
            );
            if ($changed->rowCount() !== 1) {
                return false;
            }

            Database::query(
                'UPDATE {{table}} SET energy_used = 10, energy_max = 10, metal_mine_percent = 10,
             crystal_mine_percent = 10, deuterium_synthesizer_percent = 10, solar_plant_percent = 10,
             fusion_plant_percent = 10, solar_satellite_percent = 10 WHERE universe_id = {{universe}} AND id_owner = ? AND planet_type = 1',
                'planets', [$userId]
            );
            return true;
        });
    }

    private static function savePlayerOptions(array $user, array $input, array $config): string
    {
        // Sign-in name, password and email belong to the lobby account (page lobby/account).
        $username = $input['db_character'] ?? '';
        if (!is_string($username)) {
            return 'options_invalid_settings';
        }
        $username = $username === '' || $username === $user['username'] ? $user['username'] : UserText::sanitize($username);
        if ($username !== $user['username'] && preg_match(\Xmke\Xnova\Lobby\PlayerFactory::NAME_PATTERN, $username) !== 1) {
            return 'options_invalid_settings';
        }
        $userId = (int) $user['id'];
        $enabled = static fn(string $key): int => (int) (($input[$key] ?? null) === 'on');
        $number = static function (string $key) use ($input, $user): int {
            $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
            return $value === false ? (int) $user[$key] : $value;
        };
        $sort = match ($input['settings_sort'] ?? null) {
            'sort_id' => 0, 'sort_name' => 1, 'sort_coord' => 2, default => (int) $user['planet_sort'],
        };
        $order = match ($input['settings_order'] ?? null) {
            'ASC' => 0, 'DESC' => 1, default => (int) $user['planet_sort_order'],
        };
        $vacation = $enabled('vacation_mode');

        return Database::transaction(static function () use (
            $user, $userId, $config, $username, $vacation, $sort, $order, $number, $enabled
        ): string {
            $current = Database::fetch('SELECT username, vacation_mode, delete_at FROM {{table}} WHERE universe_id = {{universe}} AND id = ? FOR UPDATE', 'users', [$userId]);
            if ($current === null || (int) $current['vacation_mode'] === 1) {
                return 'You_cant_exit_vmode';
            }
            if ($current['username'] !== $user['username']) {
                return 'options_invalid_settings';
            }
            if ($username !== $current['username'] && Database::fetch(
                'SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND username = ? AND id <> ? LIMIT 1', 'users', [$username, $userId]
            ) !== null) {
                return 'options_username_taken';
            }

            if ($vacation) {
                $activity = Database::fetch(
                    'SELECT EXISTS(SELECT 1 FROM {{table}}fleets WHERE universe_id = {{universe}} AND (fleet_owner = ? OR fleet_target_owner = ? OR fleet_taget_owner = ?))
                     OR EXISTS(SELECT 1 FROM {{table}}planets WHERE universe_id = {{universe}} AND id_owner = ? AND b_building <> 0)
                     OR EXISTS(SELECT 1 FROM {{table}}users WHERE universe_id = {{universe}} AND id = ? AND b_tech_planet <> 0) AS active',
                    '', array_fill(0, 5, $userId)
                );
                if ($activity['active']) {
                    return 'options_vacation_blocked';
                }

                $income = $config['metal_basic_income'];
                Database::query(
                    'UPDATE {{table}} SET metal_perhour = ?, crystal_perhour = ?, deuterium_perhour = ?,
                 energy_used = 0, energy_max = 0, metal_mine_percent = 0, crystal_mine_percent = 0,
                 deuterium_synthesizer_percent = 0, solar_plant_percent = 0, fusion_plant_percent = 0,
                 solar_satellite_percent = 0 WHERE universe_id = {{universe}} AND id_owner = ? AND planet_type = 1',
                    'planets', [$income, $income, $income, $userId]
                );
            }

            $leaving = $enabled('delete_account');
            $deleteAt = $leaving ? ((int) $current['delete_at'] ?: time() + \Xmke\Xnova\Game\PlayerCleanup::DELAY) : 0;
            Database::query(
                'UPDATE {{table}}users AS u JOIN {{table}}users_settings AS us ON us.player_id = u.id
             SET username = ?, planet_sort = ?, planet_sort_order = ?, spy_probe_count = ?,
             settings_tooltiptime = ?, settings_fleetactions = ?, settings_allylogo = ?,
             settings_esp = ?, settings_wri = ?, settings_bud = ?, settings_mis = ?,
             vacation_mode = ?, vacation_until = ?, delete_account = ?, delete_at = ?
             WHERE u.universe_id = {{universe}} AND u.id = ?',
                '', [$username, $sort, $order, $number('spy_probe_count'),
                    $number('settings_tooltiptime'), $number('settings_fleetactions'), $enabled('settings_allylogo'),
                    $enabled('settings_esp'), $enabled('settings_wri'), $enabled('settings_bud'), $enabled('settings_mis'),
                    $vacation, $vacation ? time() + 172800 : 0, $leaving, $deleteAt, $userId]
            );

            return 'succeful_save';
        });
    }
}
