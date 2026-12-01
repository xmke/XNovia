# Galaxy, moons and travel tools

## Galaxy view

The *Galaxy* page shows one solar system at a time (galaxy and system selectors, previous/next
buttons). For each of the 15 positions it lists:

* the planet (image, name, activity of the last minutes) and its moon;
* the debris field with its metal and crystal;
* the owner, their alliance and rank, with status markers;
* actions: send espionage probes, write a message, add as buddy, fire missiles, scan with the
  phalanx, open the fleet page with the coordinates filled in.

Opening a system costs nothing. Sending probes from the galaxy view uses the number of probes set
in the *Options* page and needs a free fleet slot.

### Player status

| Marker | Meaning |
|---|---|
| n (weak) | Protected by newbie protection against you. |
| s (strong) | You are protected against them; you cannot attack them. |
| u / vacation | Vacation mode: cannot be attacked. |
| i | Inactive for 7 days or more. |
| I | Inactive for 28 days or more. |
| b / banned | Account suspended. |

Destroyed moons stay visible for 48 hours.

## Moons

A moon is created by a battle with a large debris field (see [Combat](combat.md#moon-creation)), or
by an administrator. It has its own buildings, shipyard and resources (it produces none) and can be
targeted like a planet. Only these buildings can be built on a moon: fusion reactor, robot factory,
shipyard, storage buildings, alliance depot, lunar base, sensor phalanx, jump gate. Fields come only
from the lunar base (+4 per level, 1 used per level).

## Sensor phalanx

Built on a moon. From the galaxy view, a phalanx scan of a planet costs **10,000 deuterium** taken
from the moon and shows every fleet flying from or to that planet with its mission and arrival time
(returning fleets are shown only when they belong to the planet's owner).

```
range (systems) = level² − 1, same galaxy (level 1: no range)
```

## Jump gate

Built on a moon. On the *Jump gate* page, choose another of your moons with a jump gate and the
ships to send: they arrive instantly, without fuel. Both gates are then unavailable for:

```
cooldown (seconds) = 3600 / gate level
```

## Interplanetary missiles

Fired from the galaxy view at a planet in range: choose the number of missiles and a primary target.
Rules in [Combat](combat.md#missile-attack).
