<?php

declare(strict_types=1);

/**
 * Front controller: every page of the game is index.php?page=<name> (see Xmke\Xnova\Http\Routes).
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GNU GPL v3 or later
 */

require_once __DIR__ . '/includes/error-reporting.php';
require_once __DIR__ . '/vendor/autoload.php';

\Xmke\Xnova\Http\Kernel::run();
