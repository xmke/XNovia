<?php

declare(strict_types=1);

namespace Xmke\Xnova\Controller\Lobby;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Game\Features;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\Lobby\Universes;
use Xmke\Xnova\Lobby\UniverseSettings;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

/**
 * Lobby administration: create universes, change their settings, archive them.
 */
final class UniversesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang;

        Language::load('lobby');
        Language::load('features');
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $universe = $id > 0 ? Universes::find($id) : null;
        if ($id > 0 && $universe === null) {
            http_response_code(404);
            exit;
        }
        $error = '';

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::requirePost();
            if (($_POST['action'] ?? '') === 'archive' && $universe !== null) {
                if (($_POST['confirm'] ?? '') !== 'on') {
                    $error = $lang['lobby_error_archive_confirm'];
                } else {
                    Universes::archive($id);
                    $this->done();
                }
            } else {
                $error = $this->save($universe);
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
                'name' => $name,
                'label' => $lang['lobby_setting_' . $name] ?? $name,
                'switch' => $range === null,
                'checked' => $range === null && ($value === '1' || $value === 'on'),
                'value' => $value,
                'min' => $range[0] ?? 0,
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
            'universes' => $rows,
            'editing' => $editing,
            'id' => $id,
            'is_new' => $universe === null,
            'archived' => $universe !== null && Universes::isArchived($universe),
            'name' => (string) ($_POST['name'] ?? $universe['name'] ?? ''),
            'opens_at' => (string) ($_POST['opens_at'] ?? ((int) ($universe['opens_at'] ?? 0) > 0 ? date('Y-m-d\TH:i', (int) $universe['opens_at']) : '')),
            'registration_open' => isset($_POST['name']) ? ($_POST['registration_open'] ?? '') === 'on' : (int) ($universe['registration_open'] ?? 1) === 1,
            'fields' => $fields,
            'feature_groups' => Features::formGroups($_POST !== [] ? array_map('strval', array_filter($_POST, 'is_string')) + array_fill_keys(self::switches(), '0') : $settings, $lang),
            'general_title' => $lang['feat_group_general'],
            'error' => $error,
        ]);
        Page::display($page, $lang['lobby_universes_title'], false);
    }

    /** @param array<string, mixed>|null $universe */
    private function save(?array $universe): string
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
                return sprintf($lang['lobby_error_setting'], $lang['lobby_setting_' . $setting] ?? $lang['feat_' . $setting] ?? $setting);
            }
            // Planets already placed must stay inside the universe.
            if (in_array($setting, UniverseSettings::SIZE, true) && isset($current[$setting]) && (int) $value < (int) $current[$setting]) {
                return sprintf($lang['lobby_error_shrink'], $lang['lobby_setting_' . $setting] ?? $setting);
            }
            $settings[$setting] = $value;
        }
        $inconsistent = Features::inconsistent($settings);
        if ($inconsistent !== '') {
            return sprintf($lang['feat_inconsistent'], $lang['feat_' . $inconsistent] ?? $inconsistent);
        }
        $open = ($_POST['registration_open'] ?? '') === 'on';
        if ($universe === null) {
            Universes::create($name, $opensAt, $open, $settings);
        } elseif (!Universes::isArchived($universe)) {
            Universes::update((int) $universe['id'], $name, $opensAt, $open, $settings);
        }
        $this->done();
    }

    /**
     * Feature switches: an unticked box is not posted, so a form sent back shows it off.
     *
     * @return list<string>
     */
    private static function switches(): array
    {
        return array_keys(array_filter(Features::EDITABLE, static fn (?array $range): bool => $range === null));
    }

    private function done(): never
    {
        header('Location: ' . Kernel::url('lobby/universes'), true, 303);
        exit;
    }
}
