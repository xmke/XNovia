<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use RuntimeException;

/**
 * No free planet slot was found for a generated player.
 */
final class UniverseFullException extends RuntimeException
{
}
