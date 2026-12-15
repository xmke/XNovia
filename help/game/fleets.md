# Fleets

## Sending a fleet

1. **Fleet** page: choose the ships of the current planet (or "all ships").
2. **Destination**: coordinates, target type (planet, debris field, moon), speed (10 % to 100 %).
   The page shows distance, duration, arrival and return time, fuel and cargo space.
3. **Mission**: pick a mission among those allowed for this target, load resources, choose the stay
   time for hold and expedition missions, and send.

The fleet pays its fuel (deuterium) at departure. Shortcuts (*Fleet shortcuts*) store favourite
destinations, and the galaxy view sends probes or missiles in one click.

A fleet can be recalled while it is outbound (or holding): it turns back and needs as long to come
back as it has already flown.

## Fleet slots

At most `1 + computer technology level` fleets can be in flight at the same time (expeditions
included). The Commander officer adds 3 computer technology levels.

## Missions

| # | Mission | Allowed when | Effect |
|---|---|---|---|
| 1 | Attack | Foreign planet or moon, combat ships or probes | Battle, then the survivors loot resources and return. |
| 2 | Grouped attack | Foreign moon, fleet containing destroyers or death stars | Joins a grouped attack created on the *Fleet* page from a flying attack fleet (`fleet_group`); all fleets arrive together. |
| 3 | Transport | Any occupied planet or moon, cargo loaded | Unloads the resources and returns. |
| 4 | Deploy | One of your own planets or moons | Ships and resources stay at the destination. |
| 5 | Hold | Foreign planet with an alliance depot | The fleet stays 0, 1, 2, 4, 8, 16 or 32 hours to help defend, then returns. |
| 6 | Espionage | Foreign planet or moon, espionage probes | Espionage report (see [Combat](combat.md#espionage)). |
| 7 | Colonize | Free position, colony ship | Founds a new planet (see below). |
| 8 | Recycle | Debris field, recyclers | Collects debris. |
| 9 | Moon destruction | Foreign moon, death star or Supernova | Battle, then attempt to destroy the moon (see [Combat](combat.md#moon-destruction)). |
| 15 | Expedition | Position 16 of any system | Explores deep space for 1 or 2 hours (see below). |

Other rules:

* You cannot attack or spy on yourself, nor deploy to another player.
* Transport requires at least one resource unit loaded.
* Players in vacation mode cannot be targeted, except their debris fields.

### Newbie protection

Applies to attack, hold and espionage when the universe enables it (default: on, 5,000 points,
ratio 5). A mission is refused when the weaker player has fewer than
`protection time × 1,000` points (5,000,000 with the default 5,000) **and** the stronger player has
more than 5 times their points. With the default values the threshold is so high that the ratio rule
applies to nearly everybody; administrators lower the "protection time" setting to keep it for
beginners only.
In the galaxy view such players are marked *weak* (n) or *strong* (s).

## Distance

| Destination | Distance |
|---|---|
| Other galaxy | `20,000 × |Δgalaxy|` |
| Other system, same galaxy | `2,700 + 95 × |Δsystem|` |
| Other position, same system | `1,000 + 5 × |Δposition|` |
| Same position (planet ↔ moon or debris) | 5 |

## Speed

A fleet flies at the speed of its slowest ship. Ship speed = base speed × drive bonus:

| Drive | Bonus per level | Ships |
|---|---|---|
| Combustion | +10 % | Small cargo (until impulse 5), large cargo, small fighter, recycler, espionage probe |
| Impulsion | +20 % | Large fighter, cruiser, colony ship, bomber (until hyperspace drive 8), small cargo from impulse 5 (base speed 10,000) |
| Hyperspace | +30 % | Battleship, destroyer, death star, tracker, Supernova, bomber from hyperspace drive 8 (base speed 5,000) |

## Flight time

With `s` the chosen speed (1 = 10 % … 10 = 100 %), `v` the fleet speed, `d` the distance and
`f = fleet speed setting / 2500`:

```
duration (seconds) = round((35,000 / s × √(d × 10 / v) + 10) / f)
```

The return takes the same time. Total trip = `2 × duration + stay time`.

## Fuel

For each ship type (count `n`, consumption `c`):

```
v' = 35,000 / (duration × f − 10) × √(d × 10 / ship speed)
fuel += c × n × d / 35,000 × (v' / 10 + 1)²
```

The total is rounded and 1 is added. The small cargo burns 20 instead of 10 once it uses the impulse
drive. Fuel is taken from the departure planet and is not part of the cargo.

## Cargo

Cargo capacity is the sum of the ships' capacities (see [Shipyard](shipyard-defense.md#ships)).
Fuel does not use cargo space. When a fleet returns, its cargo is added to the planet without
storage limit.

## Colonization

* Requires a colony ship and a free position; you can own at most 9 planets (moons not counted).
* Sending a fleet does not reserve the position. The earliest arrival has priority.
  If the slot is taken, the planet limit is reached or founding fails, the entire fleet
  returns with its cargo. Flight fuel is spent in all cases.
* All ships contribute cargo space. On success, the colony receives all the metal, crystal
  and deuterium carried, in addition to its starting resources.
* One colony ship is dismantled. Each dismantled ship adds 30% of its construction cost
  to the colony (3,000 metal, 6,000 crystal and 3,000 deuterium).
* With multiple colony ships, choose whether to send the extra ones home (default) or
  dismantle them too. All other ship types always return empty after success.
* Size depends on the position. For the default 163-field setting, the random base ranges are:

| Positions | Base fields (before the random bonus of −100 to +110) |
|---|---|
| 1, 2, 3 | 40-90, 50-95, 55-95 |
| 4, 5, 6 | 100-240, 95-240, 80-230 |
| 7, 8, 9 | 115-180, 120-180, 125-190 |
| 10, 11, 12 | 75-125, 80-120, 85-130 |
| 13, 14, 15 | 60-160, 40-300, 50-150 |

  The range limits are scaled by the universe's initial fields setting; the diameter follows from the
  number of fields.
* Temperature: maximum = minimum + 40 °C, with the minimum drawn by position: 0 to 100 (1-3),
  −25 to 75 (4-6), −50 to 50 (7-9), −75 to 25 (10-12), −100 to 10 (13-15).

## Recycling

Recyclers collect at most their total cargo capacity (minus any cargo the other ships of the fleet
cannot carry) from the debris field: half metal and half crystal when both exceed half the capacity,
otherwise all of the smaller one and the rest of the other.

## Expedition

Requires expedition technology level 1; you can run `1 + floor(level / 3)` expeditions at once.
The fleet goes to position 16 of a system, stays 1 or 2 hours, and an outcome is drawn (0-10):

| Roll | Outcome |
|---|---|
| 0, 1 | Part of the fleet is lost (34 % at 0, 67 % at 1). |
| 2 | The whole fleet is lost. |
| 3, 7 | Nothing found. |
| 4, 5, 6 | Resources: between `capacity − 5,000` and `capacity`, split ½ metal, ¼ crystal, ⅙ deuterium. |
| 8, 9, 10 | Ships found, in proportion to the fleet's capacity (cargo and fighters often, big ships rarely). |

## Fleet events on the overview

The overview lists your fleets and the foreign fleets heading to your planets, with colours by
mission, and their arrival countdown.
