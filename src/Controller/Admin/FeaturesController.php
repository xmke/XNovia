<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\Lobby\UniverseSettings;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Game features of the current universe: every setting of the fleet insurance, the fleet
 * commanders and the player market (Game\Features), for the operators and administrators.
 * The lobby administration sets the same values when it creates or changes a universe.
 */
final class FeaturesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $game_config;

        if ((int) $user['authlevel'] < LEVEL_OPERATOR) {
            Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        }
        Language::load('admin/interface');
        Language::load('leftmenu');
        Language::load('features');

        $error = '';
        $values = $game_config;
        if (Request::isPost()) {
            Csrf::requirePost();
            $reset = (string) ($_POST['reset'] ?? '');
            if ($reset !== '' && isset(Features::GROUPS[$reset])) {
                $changes = $this->save(array_intersect_key(Features::DEFAULTS, array_flip(Features::group($reset))));
                StaffLog::record('features', StaffLog::TARGET_UNIVERSE, 0, '', "reset {$reset}" . ($changes === '' ? '' : ": {$changes}"));
                $this->done();
            }
            [$posted, $error] = self::posted($lang);
            if ($error === '') {
                $changes = $this->save($posted);
                if ($changes !== '') {
                    StaffLog::record('features', StaffLog::TARGET_UNIVERSE, 0, '', mb_substr($changes, 0, 1000));
                }
                $this->done();
            }
            // Show the values typed, with the error.
            $values = array_merge($values, array_filter($_POST, 'is_string'));
            foreach (array_keys(array_filter(Features::EDITABLE, static fn (?array $range): bool => $range === null)) as $switch) {
                $values[$switch] = isset($_POST[$switch]) ? '1' : '0';
            }
        }

        $page = Template::render('admin/features', $lang + [
            'groups' => Features::formGroups($values, $lang),
            'saved' => ($_GET['saved'] ?? '') === '1' && $error === '',
            'error' => $error,
        ]);
        Page::display($page, $lang['adm_features'], false, true);
    }

    /**
     * Values of the form, checked: [values, error message].
     *
     * @return array{array<string, string>, string}
     */
    private static function posted(array $lang): array
    {
        $values = [];
        foreach (Features::EDITABLE as $name => $range) {
            $value = UniverseSettings::clean($name, $_POST[$name] ?? '0');
            if ($value === null) {
                return [[], sprintf($lang['adm_features_invalid'], $lang['feat_' . $name] ?? $name, $range[0] ?? 0, $range[1] ?? 1)];
            }
            $values[$name] = $value;
        }
        $inconsistent = Features::inconsistent($values);
        if ($inconsistent !== '') {
            return [[], sprintf($lang['feat_inconsistent'], $lang['feat_' . $inconsistent] ?? $inconsistent)];
        }
        return [$values, ''];
    }

    /**
     * Store the settings that changed; returns "name: old -> new" of each.
     *
     * @param array<string, string> $values
     */
    private function save(array $values): string
    {
        global $game_config;

        $changes = [];
        foreach ($values as $name => $value) {
            $old = (string) ($game_config[$name] ?? Features::DEFAULTS[$name]);
            if ($old !== $value || !isset($game_config[$name])) {
                Config::set($name, $value);
                if ($old !== $value) {
                    $changes[] = "{$name}: {$old} -> {$value}";
                }
            }
        }
        Config::forgetCache();
        return implode(', ', $changes);
    }

    private function done(): never
    {
        header('Location: index.php?page=admin/features&saved=1', true, 303);
        exit;
    }
}
