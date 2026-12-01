<?php

declare(strict_types=1);

namespace Xmke\Xnova\Http;

/**
 * Whether a page needs a signed-in player.
 */
enum Identity
{
    /** Signed-in players only: visitors are sent to the login page. */
    case Required;
    /** Public page that still recognises a signed-in player (contact). */
    case Optional;
    /** Public page that does not look at the session's player (login, registration). */
    case None;
}
