# Shipyard and defense

Ships and defenses are built in the shipyard of a planet or moon, as units (not levels).

## Rules

* Cost per unit is the base cost (no factor). Everything is paid when the order is placed.
* Orders are processed in sequence; each unit takes:

  ```
  hours = (metal + crystal) / game speed / (shipyard level + 1) × 0.5^nanite factory
  ships:    time = hours × 3600 × (1 − 0.05 × technocrat level)
  defenses: time = hours × 3600 × (1 − 0.375 × defender level)
  ```

  with a minimum of one second per unit; several fast units can finish in the same second.
* At most 100,000,000 units of one type per order.
* Small and large shield domes: one of each per planet.
* Missile silo capacity: `10 × level` anti-ballistic missiles and `5 × level` interplanetary
  missiles.
* With the Destroyer officer, each death star ordered is built twice.

## Ships

`Hull` = (metal + crystal) / 10. Speed and fuel show the base value and, after the slash, the
value with the improved drive (see [Fleets](fleets.md#speed)). Cargo is the capacity in resources.

| Id | Name | Metal | Crystal | Deuterium | Hull | Shield | Attack | Speed | Cargo | Fuel | Requirements |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 202 | Small Cargo | 2,000 | 2,000 | 0 | 400 | 10 | 5 | 5,000 / 10,000 | 5,000 | 10 / 20 | Shipyard 2, Combustion Drive 2 |
| 203 | Large Cargo | 6,000 | 6,000 | 0 | 1,200 | 25 | 5 | 7,500 / 7,500 | 25,000 | 50 | Shipyard 4, Combustion Drive 6 |
| 204 | Small Fighter | 3,000 | 1,000 | 0 | 400 | 10 | 50 | 12,500 / 12,500 | 50 | 20 | Shipyard 1, Combustion Drive 1 |
| 205 | Large Fighter | 6,000 | 4,000 | 0 | 1,000 | 25 | 150 | 10,000 / 10,000 | 100 | 75 | Shipyard 3, Armor Technology 2, Impulsion Drive 2 |
| 206 | Cruiser | 20,000 | 7,000 | 2,000 | 2,700 | 50 | 400 | 15,000 / 15,000 | 800 | 300 | Shipyard 5, Impulsion Drive 4, Ion Technology 2 |
| 207 | Battleship | 45,000 | 15,000 | 0 | 6,000 | 200 | 1,000 | 10,000 / 10,000 | 1,500 | 500 | Shipyard 7, Hyperspace Drive 4 |
| 208 | Colony Ship | 10,000 | 20,000 | 10,000 | 3,000 | 100 | 50 | 2,500 / 2,500 | 7,500 | 1,000 | Shipyard 4, Impulsion Drive 3 |
| 209 | Recycler | 10,000 | 6,000 | 2,000 | 1,600 | 10 | 1 | 2,000 / 2,000 | 20,000 | 300 | Shipyard 4, Combustion Drive 6, Shielding Technology 2 |
| 210 | Espionage Probe | 0 | 1,000 | 0 | 100 | 0 | 0 | 100,000,000 / 100,000,000 | 5 | 1 | Shipyard 3, Combustion Drive 3, Espionage Technology 2 |
| 211 | Bomber | 50,000 | 25,000 | 15,000 | 7,500 | 500 | 1,000 | 4,000 / 5,000 | 500 | 1,000 | Impulsion Drive 6, Shipyard 8, Plasma Technology 5 |
| 212 | Solar Satellite | 0 | 2,000 | 500 | 200 | 1 | 1 | 0 / 0 | 0 | 0 | Shipyard 1 |
| 213 | Destroyer | 60,000 | 50,000 | 15,000 | 11,000 | 500 | 2,000 | 5,000 / 5,000 | 2,000 | 1,000 | Shipyard 9, Hyperspace Drive 6, Hyperspace Technology 5 |
| 214 | Death Star | 5,000,000 | 4,000,000 | 1,000,000 | 900,000 | 50,000 | 200,000 | 100 / 100 | 1,000,000 | 1 | Shipyard 12, Hyperspace Drive 7, Hyperspace Technology 6, Graviton Technology 1 |
| 215 | Tracker | 30,000 | 40,000 | 15,000 | 7,000 | 400 | 700 | 10,000 / 10,000 | 750 | 250 | Hyperspace Technology 5, Laser Technology 12, Hyperspace Drive 5, Shipyard 8 |
| 216 | Supernova | 150,000,000 | 300,000,000 | 450,000,000 | 45,000,000 | 400 | 700 | 1,000 / 1,000 | 1,000,000 | 100,000 | Shipyard 25, Hyperspace Drive 18, Hyperspace Technology 14, Graviton Technology 3 |

Notes:

* **Solar satellites** do not fly; they produce energy (see [Resources](resources.md)) and are
  destroyed easily in battle.
* **Espionage probes** carry the espionage mission; **recyclers** collect debris; the **colony ship**
  founds a new planet and is dismantled there for 30% of its cost.
  See [Colonization](fleets.md#colonization) for surplus ships and cargo.
* **Death stars** and the **Supernova** can destroy moons.

## Defenses

Defenses never leave their planet. After a battle, 70 % of the destroyed defenses are repaired
(see [Combat](combat.md)).

| Id | Name | Metal | Crystal | Deuterium | Hull | Shield | Attack | Speed | Cargo | Fuel | Requirements |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 401 | Rocket Launcher | 2,000 | 0 | 0 | 200 | 20 | 80 | - | - | - | Shipyard 1 |
| 402 | Light Laser | 1,500 | 500 | 0 | 200 | 25 | 100 | - | - | - | Energy Technology 1, Shipyard 2, Laser Technology 3 |
| 403 | Large Laser | 6,000 | 2,000 | 0 | 800 | 100 | 250 | - | - | - | Energy Technology 3, Shipyard 4, Laser Technology 6 |
| 404 | Gauss Cannon | 20,000 | 15,000 | 2,000 | 3,500 | 200 | 1,100 | - | - | - | Shipyard 6, Energy Technology 6, Weapons Technology 3, Shielding Technology 1 |
| 405 | Ion Cannon | 2,000 | 6,000 | 0 | 800 | 500 | 150 | - | - | - | Shipyard 4, Ion Technology 4 |
| 406 | Plasma Turret | 50,000 | 50,000 | 30,000 | 10,000 | 300 | 3,000 | - | - | - | Shipyard 8, Plasma Technology 7 |
| 407 | Small Shield | 10,000 | 10,000 | 0 | 2,000 | 2,000 | 1 | - | - | - | Shielding Technology 2, Shipyard 1 |
| 408 | Large Shield | 50,000 | 50,000 | 0 | 10,000 | 10,000 | 1 | - | - | - | Shielding Technology 6, Shipyard 6 |
| 502 | Anti-Ballistic Missile | 8,000 | 2,000 | 0 | 1,000 | 1 | 1 | - | - | - | Missile Silo 2 |
| 503 | Interplanetary Missile | 12,500 | 2,500 | 10,000 | 1,500 | 1 | 12,000 | - | - | - | Missile Silo 4, Impulsion Drive 1 |

* **Anti-ballistic missiles** (502) intercept incoming interplanetary missiles one for one.
* **Interplanetary missiles** (503) are launched from the galaxy view at defenses of a planet
  within range (see [Combat](combat.md#missile-attack)).

## Rapid fire

A unit with rapid fire `R` against a target type gets another shot with probability
`(R − 1) / R` each time it hits such a target (×5 means 80 %, ×250 means 99.6 %).

| Unit | Rapid fire against |
|---|---|
| Small Cargo | Espionage Probe ×5, Solar Satellite ×5 |
| Large Cargo | Espionage Probe ×5, Solar Satellite ×5 |
| Small Fighter | Espionage Probe ×5, Solar Satellite ×5 |
| Large Fighter | Small Cargo ×3, Espionage Probe ×5, Solar Satellite ×5 |
| Cruiser | Small Fighter ×6, Espionage Probe ×5, Solar Satellite ×5, Rocket Launcher ×10 |
| Battleship | Espionage Probe ×5, Solar Satellite ×5 |
| Colony Ship | Espionage Probe ×5, Solar Satellite ×5 |
| Recycler | Espionage Probe ×5, Solar Satellite ×5 |
| Bomber | Espionage Probe ×5, Solar Satellite ×5, Rocket Launcher ×20, Light Laser ×20, Large Laser ×10, Ion Cannon ×10 |
| Destroyer | Espionage Probe ×5, Solar Satellite ×5, Tracker ×2, Light Laser ×10 |
| Death Star | Small Cargo ×250, Large Cargo ×250, Small Fighter ×200, Large Fighter ×100, Cruiser ×33, Battleship ×30, Colony Ship ×250, Recycler ×250, Espionage Probe ×1250, Bomber ×25, Solar Satellite ×1250, Destroyer ×5, Tracker ×15, Rocket Launcher ×200, Light Laser ×200, Large Laser ×100, Gauss Cannon ×50, Ion Cannon ×100 |
| Tracker | Small Cargo ×3, Large Cargo ×3, Large Fighter ×4, Cruiser ×4, Battleship ×7, Espionage Probe ×5, Solar Satellite ×5 |
| Supernova | Small Cargo ×1250, Large Cargo ×1250, Small Fighter ×1000, Large Fighter ×500, Cruiser ×165, Battleship ×150, Colony Ship ×1250, Recycler ×1250, Espionage Probe ×6250, Bomber ×125, Solar Satellite ×6250, Destroyer ×25, Death Star ×5, Tracker ×75, Rocket Launcher ×1000, Light Laser ×1000, Large Laser ×500, Gauss Cannon ×250, Ion Cannon ×500, Plasma Turret ×5 |
