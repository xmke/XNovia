<?php

declare(strict_types=1);

/**
 * Adds timing probes to a COPY of the code (bench/profile.sh makes a throwaway worktree):
 *   php bench/profile-instrument.php <dir>
 * Each request appends one line to /tmp/xnovia-prof.log: page, total ms, SQL ms, SQL count, then
 * the time spent in each phase (front controller steps, controller, menu, top bar, layout, CSRF).
 * Never commit an instrumented tree.
 */

$dir = rtrim($argv[1], '/');
$patch = static function (string $file, string $anchor, string $insert, bool $before = false) use ($dir): void {
    $path = "{$dir}/{$file}";
    $code = (string) file_get_contents($path);
    $code = str_replace("\r\n", "\n", $code);
    if (substr_count($code, $anchor) !== 1) {
        fwrite(STDERR, "anchor not found once in {$file}: {$anchor}\n");
        exit(1);
    }
    file_put_contents($path, str_replace($anchor, $before ? $insert . $anchor : $anchor . $insert, $code));
};

// The probe: marks with hrtime, one line written at shutdown.
$patch('index.php', "declare(strict_types=1);\n", <<<'PHP'

$GLOBALS['xnprof'] = [['start', hrtime(true)]];
$GLOBALS['xnprof_sql'] = [0, 0];
function xnprof(string $label): void { $GLOBALS['xnprof'][] = [$label, hrtime(true)]; }
register_shutdown_function(static function (): void {
    $marks = $GLOBALS['xnprof'];
    $line = [preg_replace('/[^a-z0-9\/_=&-]/i', '', (string) ($_GET['page'] ?? 'overview') . (isset($_GET['mode']) ? '&mode=' . $_GET['mode'] : '')),
        round((hrtime(true) - $marks[0][1]) / 1e6, 3), round($GLOBALS['xnprof_sql'][0] / 1e6, 3), $GLOBALS['xnprof_sql'][1]];
    for ($i = 1; $i < count($marks); $i++) {
        $line[] = $marks[$i][0] . '=' . round(($marks[$i][1] - $marks[$i - 1][1]) / 1e6, 3);
    }
    $line[] = 'end=' . round((hrtime(true) - end($marks)[1]) / 1e6, 3);
    @file_put_contents('/tmp/xnovia-prof.log', implode("\t", $line) . "\n", FILE_APPEND | LOCK_EX);
});

PHP);
$patch('src/Core/Database.php', '        self::$queryCount++;', "\n        \$xnprofStart = hrtime(true);");
$patch('src/Core/Database.php', "        return \$statement;\n    }\n\n    /**\n     * Tables of the game", "        \$GLOBALS['xnprof_sql'][0] += hrtime(true) - \$xnprofStart; \$GLOBALS['xnprof_sql'][1]++;\n", true);

$k = 'src/Http/Kernel.php';
$patch($k, '        self::boot($route);', "        xnprof('route');\n", true);
$patch($k, '        (new $route->controller())->handle();', "        xnprof('boot');\n", true);
$patch($k, '        if (Request::isPost() && $route->csrf) {', "        xnprof('init');\n", true);
$patch($k, '        $migrationsPending = \Xmke\Xnova\Install\Migrator::isPending($game_config);', "        xnprof('config');\n", true);
$patch($k, '        $dueAt = time();', "        xnprof('account+universe');\n", true);
$patch($k, '        // Ranks and alliance totals follow the points', "        xnprof('due_fleets');\n", true);
$patch($k, '        // All planets and moons of the player in one query', "        xnprof('ticks');\n", true);
$patch($k, '        PlanetFields::refresh($planetrow);', "\n        xnprof('planets');");

$p = 'src/View/Page.php';
$patch($p, '        $menu = self::leftMenu();', "        xnprof('controller');\n", true);
$patch($p, '        $main = $topNavigation ? TopNavigation::render($user, $planetrow) : \'\';', "        xnprof('menu+header');\n", true);
$patch($p, '        $main .= "<center>\n" . $content . "\n</center>\n";', "        xnprof('topnav');\n", true);
$patch($p, '        echo Csrf::injectIntoForms($page);', "        xnprof('layout');\n", true);
echo "instrumented {$dir}\n";
