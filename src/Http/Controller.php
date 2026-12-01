<?php

declare(strict_types=1);

namespace Xmke\Xnova\Http;

/**
 * A page of the game, run by the front controller (index.php) for its route.
 */
interface Controller
{
    public function handle(): void;
}
