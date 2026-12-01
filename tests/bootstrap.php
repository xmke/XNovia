<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/error-reporting.php';
require dirname(__DIR__) . '/vendor/autoload.php';

// Constants the game defines at start (Http\Kernel::boot()).
\Xmke\Xnova\Http\Kernel::defineConstants();

// Tests read the templates without writing cache/.
define('NO_TEMPLATE_CACHE', true);
