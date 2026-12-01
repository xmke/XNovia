<?php

declare(strict_types=1);

namespace Xmke\Xnova\Http;

/**
 * Whether a page needs a signed-in player.
 */
enum Identity
{
    /** Players of the universe of the session: visitors go to the login page, accounts without a universe to the lobby. */
    case Required;
    /** Signed-in accounts (lobby pages): no universe is selected. */
    case Account;
    /** Public page that still recognises a signed-in player (contact). */
    case Optional;
    /** Public page that does not look at the session's player (login, registration). */
    case None;
}
