# Research

Technologies belong to the player: a level researched on one planet applies to all planets.

## Rules

* Only one research can run at a time, for the whole account, on the planet where it was started.
* Research requires a research lab on that planet. No research can start while that lab is in the
  building queue, and no research lab can be upgraded while a research runs (OGame rule; see
  [buildings.md](buildings.md)).
* Cost of level `L + 1`: `base cost × 2^L` (factor 3 for graviton technology).
* Graviton technology costs no resources but requires the planet to **produce** at least
  `300,000 × 3^L` energy; energy is not consumed.
* Cancelling a research refunds it.

## Research time

```
hours = (metal + crystal) / (game speed × 0.4) / (lab level + 1)
time  = hours × 3600 × (1 − 0.1 × scientist level), at least 1 second
```

At the default game speed this is `(metal + crystal) / (1000 × (1 + lab))` hours.

### Intergalactic Research Network (IRN)

With IRN level `n`, the lab level used above is the lab of the researching planet **plus** the
`n` highest research labs of your other planets.

## List of technologies

Costs are for level 1.

| Id | Name | Metal | Crystal | Deuterium | Energy | Factor | Requirements |
|---|---|---|---|---|---|---|---|
| 106 | Espionage Technology | 200 | 1,000 | 200 | 0 | 2 | Research Laboratory 3 |
| 108 | Computer Technology | 0 | 400 | 600 | 0 | 2 | Research Laboratory 1 |
| 109 | Weapons Technology | 800 | 200 | 0 | 0 | 2 | Research Laboratory 4 |
| 110 | Shielding Technology | 200 | 600 | 0 | 0 | 2 | Energy Technology 3, Research Laboratory 6 |
| 111 | Armor Technology | 1,000 | 0 | 0 | 0 | 2 | Research Laboratory 2 |
| 113 | Energy Technology | 0 | 800 | 400 | 0 | 2 | Research Laboratory 1 |
| 114 | Hyperspace Technology | 0 | 4,000 | 2,000 | 0 | 2 | Energy Technology 5, Shielding Technology 5, Research Laboratory 7 |
| 115 | Combustion Drive | 400 | 0 | 600 | 0 | 2 | Energy Technology 1, Research Laboratory 1 |
| 117 | Impulsion Drive | 2,000 | 4,000 | 600 | 0 | 2 | Energy Technology 1, Research Laboratory 2 |
| 118 | Hyperspace Drive | 10,000 | 20,000 | 6,000 | 0 | 2 | Hyperspace Technology 3, Research Laboratory 7 |
| 120 | Laser Technology | 200 | 100 | 0 | 0 | 2 | Research Laboratory 1, Energy Technology 2 |
| 121 | Ion Technology | 1,000 | 300 | 100 | 0 | 2 | Research Laboratory 4, Laser Technology 5, Energy Technology 4 |
| 122 | Plasma Technology | 2,000 | 4,000 | 1,000 | 0 | 2 | Research Laboratory 4, Energy Technology 8, Laser Technology 10, Ion Technology 5 |
| 123 | Intergalactic Research Network (IRN) | 240,000 | 400,000 | 160,000 | 0 | 2 | Research Laboratory 10, Computer Technology 8, Hyperspace Technology 8 |
| 124 | Expedition Technology | 4,000 | 8,000 | 4,000 | 0 | 2 | Research Laboratory 3, Computer Technology 4, Impulsion Drive 3 |
| 199 | Graviton Technology | 0 | 0 | 0 | 300,000 | 3 | Research Laboratory 12 |

## Effects

| Technology | Effect |
|---|---|
| Espionage | Depth of espionage reports and probe losses (see [Combat](combat.md#espionage)). |
| Computer | Fleet slots: `1 + level` fleets in flight at the same time. |
| Weapons | +10 % attack per level for ships and defenses; interplanetary missile damage +10 % per level. |
| Shielding | +10 % shield per level. |
| Armor | +10 % hull per level; also protects defenses against missiles. |
| Energy | Prerequisite of many buildings and drives. |
| Hyperspace | Prerequisite of advanced ships and the jump gate. |
| Combustion drive | +10 % speed per level for small and large cargo, small fighter, recycler, espionage probe. |
| Impulsion drive | +20 % speed per level for large fighter, cruiser, colony ship, bomber; small cargo switches to the impulsion drive at level 5. Missile range `5 × level − 1` systems. |
| Hyperspace drive | +30 % speed per level for battleship, destroyer, death star, tracker, Supernova; the bomber switches to it at level 8. |
| Laser, ion, plasma | Prerequisites of weapons and ships. |
| Intergalactic Research Network | Adds other planets' labs to research (see above). |
| Expedition | Allows expeditions: `1 + floor(level / 3)` at the same time (see [Fleets](fleets.md#expedition)). |
| Graviton | Prerequisite of the death star. |

Ship speeds per drive are detailed in [Fleets](fleets.md#speed).
