# Fleet commanders
Officers give bonuses to the whole account; a **commander** leads a single fleet. Commanders are
recruited on the *Commanders* page (left menu), then chosen on the last page of the fleet dispatch
(*Commander* list, idle commanders only).

## Recruitment
* At most **5** commanders alive (available, leading a fleet or prisoner). *Dismiss* frees a place.
* The first costs 20,000 metal, 20,000 crystal and 10,000 deuterium, paid by the current planet;
  each commander alive doubles the cost of the next one.

## Experience and skills
* Each combat of his fleet (attack, group attack, moon destruction, interception) gives experience:
  **60** won, **40** drawn, **20** lost, plus 1 per 10,000 resources of enemy units destroyed
  (200 at most).
* Level `L` needs `100 × L²` experience (level 1: 100, level 2: 400, ... level 15 at most).
* Each level gives a skill point, spent on the *Commanders* page (10 points at most per skill):

| Skill | Per point | Applied |
| --- | --- | --- |
| Attack | +3 % weapons | in the combats of the fleet, added to the weapons research and the admiral |
| Speed | +3 % fleet speed | at departure: shorter flight |
| Fuel saving | −3 % deuterium | at departure, on the fuel of the fleet without the speed bonus |

The page of the mission does not show the bonuses yet: the confirmation page shows the real flight
time and fuel.

## Death and capture
When the whole fleet is destroyed, its commander is **killed** or **captured** (one chance in
two; always killed when the enemy is not a player).

* A captured commander is held by the winner, who sees him under *Your prisoners*.
* His owner can pay a **ransom** of `(level + 1) ×` 10,000 metal, 10,000 crystal and 5,000
  deuterium, debited from the current planet and delivered to the home planet of the captor; the
  commander is free at once.
* Without ransom, he is freed after **7 days** and the captor gets nothing.

A commander leading a fleet is available again once the fleet is back (or recalled and landed).

## Settings of the universe
Every number on this page is the default. The staff can change them for each universe, and switch the
feature off: admin page *Game features* (operators and administrators), or the universe form of the
lobby administration. What is in progress when a feature is switched off is still settled.
