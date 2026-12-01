# Buildings

## Cost

The cost of level `L + 1` of a building is `base cost × factor^L` for each resource (rounded down).
For example the metal mine (60 metal, 15 crystal, factor 1.5) costs 60/15 for level 1, 90/22 for
level 2, 135/33 for level 3.

Demolishing a level costs half the price of that level and takes the same time.

## Construction time

```
hours = (metal + crystal) / game speed × 1 / (robot factory + 1) × 0.5^nanite factory
time  = hours × 3600 × (1 − 0.1 × constructor level), at least 1 second
```

With the default game speed (2500) a building costing 2,500 metal and crystal takes one hour
without robot factory, 30 minutes with robot factory 1, 15 minutes with robot factory 1 and nanite
factory 1.

## Queue

* Up to 5 constructions can be queued per planet; they are built one after another.
* Resources are paid when a construction starts, not when it is queued; if they are missing at that
  moment the entry is dropped and a construction queue message explains why. Cancelling the running construction refunds it.
* A construction needs a free field (demolishing frees one).
* As in OGame, the research lab cannot be upgraded or demolished, on any planet, while a research is
  running, and no research can start on a planet whose research lab is in the building queue (even
  behind other buildings). The administrator can lift both rules with the `BuildLabWhileRun` setting.

## Fields

Every building level uses one field. A planet's usable fields are `size + 5 × terraformer level`.
The home planet has 163 fields; colony sizes depend on their position (see
[Fleets](fleets.md#colonization)). A moon starts with 1 field; each lunar base level uses one and
adds 4.

## What can be built where

| Planets | Moons |
|---|---|
| Metal mine, crystal mine, deuterium synthesizer, solar power plant, fusion reactor, robot factory, nanite factory, shipyard, storage buildings, research lab, terraformer, alliance depot, missile silo | Fusion reactor, robot factory, shipyard, storage buildings, alliance depot, lunar base, sensor phalanx, jump gate |

## List of buildings

Costs are for level 1; `Factor` multiplies the cost for each further level.

| Id | Name | Metal | Crystal | Deuterium | Energy | Factor | Requirements |
|---|---|---|---|---|---|---|---|
| 1 | Metal Mine | 60 | 15 | 0 | 0 | 1.5 | - |
| 2 | Crystal Mine | 48 | 24 | 0 | 0 | 1.6 | - |
| 3 | Deuterium Synthesizer | 225 | 75 | 0 | 0 | 1.5 | - |
| 4 | Solar Power Plant | 75 | 30 | 0 | 0 | 1.5 | - |
| 12 | Fusion Power Plant | 900 | 360 | 180 | 0 | 1.8 | Deuterium Synthesizer 5, Energy Technology 3 |
| 14 | Robot Factory | 400 | 120 | 200 | 0 | 2 | - |
| 15 | Nanite Factory | 1,000,000 | 500,000 | 100,000 | 0 | 2 | Robot Factory 10, Computer Technology 10 |
| 21 | Shipyard | 400 | 200 | 100 | 0 | 2 | Robot Factory 2 |
| 22 | Metal Storage | 2,000 | 0 | 0 | 0 | 2 | - |
| 23 | Crystal Storage | 2,000 | 1,000 | 0 | 0 | 2 | - |
| 24 | Deuterium Reservoir | 2,000 | 2,000 | 0 | 0 | 2 | - |
| 31 | Research Laboratory | 200 | 400 | 200 | 0 | 2 | - |
| 33 | Terraformer | 0 | 50,000 | 100,000 | 1,000 | 2 | Nanite Factory 1, Energy Technology 12 |
| 34 | Alliance Depot | 20,000 | 40,000 | 0 | 0 | 2 | - |
| 41 | Lunar Base | 20,000 | 40,000 | 20,000 | 0 | 2 | - |
| 42 | Sensor Phalanx | 20,000 | 40,000 | 20,000 | 0 | 2 | Lunar Base 1 |
| 43 | Jump Gate | 2,000,000 | 4,000,000 | 2,000,000 | 0 | 2 | Lunar Base 1, Hyperspace Technology 7 |
| 44 | Missile Silo | 20,000 | 20,000 | 1,000 | 0 | 2 | Shipyard 1 |

## Effects

| Building | Effect |
|---|---|
| Metal mine, crystal mine, deuterium synthesizer | Produce resources (see [Resources](resources.md)). |
| Solar power plant, fusion reactor | Produce energy. |
| Robot factory | Divides building time by `level + 1`. |
| Nanite factory | Halves building, ship and defense time per level. |
| Shipyard | Builds ships and defenses; divides their build time by `level + 1`. |
| Metal storage, crystal storage, deuterium tank | Storage capacity `100,000 × 1.5^L`. |
| Research lab | Required for research; divides research time by `level + 1`. |
| Terraformer | +5 fields per level. |
| Alliance depot | Lets other players send fleets to hold (stay) at this planet; without it the hold mission is refused. |
| Missile silo | Stores 10 anti-ballistic missiles or 5 interplanetary missiles per level (each type counted separately). |
| Lunar base | Moon only: +4 fields per level. |
| Sensor phalanx | Moon only: scans fleet movements around a planet (see [Galaxy](galaxy.md#sensor-phalanx)). |
| Jump gate | Moon only: instant fleet transfer between two of your moons (see [Galaxy](galaxy.md#jump-gate)). |

## Experience

Building or upgrading a mine or a storage building gives miner experience equal to its cost
divided by 1,000; demolishing one removes three times as much. See
[Officers](officers-merchant.md#experience).
