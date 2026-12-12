# Combat

A battle happens when an attack (or moon destruction) fleet arrives at a planet or moon. The
defender fights with the ships and defenses present on the target. Each attacking fleet fights
separately. The rules follow the [OGame combat guide](https://ogame.fandom.com/fr/wiki/Combat).

## Unit values

Each unit has:

* **Attack** = base attack × (1 + 0.1 × weapons technology + 0.05 × admiral level);
* **Shield** = base shield × (1 + 0.1 × shielding technology + 0.05 × admiral level);
* **Hull** = (metal + crystal) / 10 × (1 + 0.1 × armor technology + 0.05 × admiral level).

Base values are listed in [Shipyard and defense](shipyard-defense.md).

## Rounds

The battle lasts at most **6 rounds**, and stops earlier when one side has no unit left.

In each round, every unit of both sides fires once at a random enemy unit:

1. If the shot is weaker than 1 % of the target's full shield, it bounces off and does nothing.
2. Otherwise it removes shield first, then hull with the remainder.
3. If the target has less than 70 % hull left, each hit can trigger an explosion with probability
   `1 − hull / initial hull`, even when the regenerated shield absorbs the entire hit.
4. With rapid fire `R` against the target's type, the shooter fires again at a new random target
   with probability `(R − 1) / R`.

Destroyed units still fire until the end of the round. At the end of each round the shields of
the survivors are fully restored; hull damage stays.

## Result

| Outcome | Condition |
|---|---|
| Attacker wins | All defending units are destroyed. |
| Defender wins | All attacking units are destroyed, including when both sides are wiped out. |
| Draw | Both sides still have units after 6 rounds. The attacker returns without loot. |

After the battle:

* each destroyed **defense** is repaired with a 70 % chance;
* **debris**: 30 % of the metal and crystal of every destroyed ship and 0 % of destroyed defenses
  (universe settings) form a debris field at the position, collected with recyclers;
* both players receive the combat report. If the attacker loses the entire fleet in the first
  round, the attacker sees only the lost-contact notice when opening the report.

## Looting

When the attacker wins, the surviving ships take resources, limited by their free cargo space
(capacity minus what they already carry). At most half of each resource on the planet can be taken:

1. metal: up to a third of the free space;
2. crystal: up to half of the space left;
3. deuterium: the rest of the space;

Each step is limited to half the stock, rounded down. Remaining space is filled in the same
resource order, up to those limits.

## Moon creation

If the debris field created by the battle holds at least 100,000 metal and crystal, a moon may form:

```
chance = min(20, floor(debris / 100,000)) %
```

Only one moon per position. Its diameter is drawn between `2,000 + 100 × chance` and
`6,000 + 200 × chance` km, its temperatures are 10-45 °C below the planet's, and it starts with
one field.

## Espionage

An espionage fleet does not fight. On arrival:

* **Report depth**: with `P` probes, your espionage level `E` and the target's level `T`:
  * `E > T`: `ST = P + (E − T)²`;
  * `E < T`: `ST = P − (T − E)²`;
  * `E = T`: `ST = E`.

  | ST | Report shows |
  |---|---|
  | ≤ 1 | Resources |
  | 2 | + fleet |
  | 3-4 | + defenses |
  | 5-6 | + buildings |
  | ≥ 7 | + research |

* **Probe loss**: the defender's chance is a random number between 0 and
  `min(100, defender ships × probes / 4)`; if it is at least a random number between 0 and 100, all
  probes are destroyed and leave a crystal debris field.
* The target is told that a foreign fleet was seen near its planet.

The Spy officer adds 5 espionage technology levels.

## Moon destruction

A fleet with death stars (or a Supernova, worth 4 death stars) on the moon destruction mission
first fights like an attack. If it wins:

* the moon is destroyed with probability `(100 − √diameter) × √(death stars) %` (0-100 %); its
  buildings and units are lost, fleets heading to it are redirected to the planet;
* if the moon survives, the death stars are lost with probability `√diameter / 2 %`.

## Missile attack

Interplanetary missiles are fired from the galaxy view at a planet within
`5 × impulsion drive level − 1` systems of the launching planet, in the same galaxy. They fly
`(30 + 60 × Δsystems) × 2500 / game speed` seconds and hit on arrival:

1. each anti-ballistic missile of the target destroys one incoming missile;
2. the remaining missiles deal `12,000 × (1 + 0.1 × attacker weapons level)` damage each;
3. damage destroys defenses, starting with the primary target chosen at launch, then the others in
   order (rocket launcher, light laser, large laser, gauss cannon, ion cannon, plasma turret, small
   shield, large shield, then the target's own interplanetary missiles). Each unit absorbs its hull:
   `hull × (1 + 0.1 × defender armor level)`.

Missiles do not touch ships, buildings or resources, leave no debris, and destroyed defenses are
not repaired. Both players receive a report.
