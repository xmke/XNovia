<?php

declare(strict_types=1);

namespace Xmke\Xnova\Http;

/**
 * A page: its controller and what the front controller prepares before running it.
 */
final readonly class Route
{
    /**
     * @param class-string<Controller> $controller
     * @param bool $admin administration page (admin layout and menu)
     * @param bool $light skip the fleet processing and the planet loading (logout, cache tool)
     * @param bool $loginPage the sign-in page (no side menu)
     * @param bool $cli may also run from the command line: php index.php page=<name>
     * @param bool $lobbyAdmin lobby administration (accounts flagged lobby_admin only)
     * @param string $action method of the controller run for the page
     */
    public function __construct(
        public string $controller,
        public Identity $identity = Identity::Required,
        public bool $admin = false,
        public bool $light = false,
        public bool $loginPage = false,
        public bool $cli = false,
   // false only for endpoints browsers post to by themselves (CSP reports): they change nothing.
   public bool $csrf = true,
        public bool $lobbyAdmin = false,
        public string $action = 'handle',
    ) {
    }
}
