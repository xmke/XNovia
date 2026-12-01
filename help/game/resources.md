# Resources

| Resource | Produced by | Used for |
|---|---|---|
| Metal | Metal mine, basic income | Almost everything. |
| Crystal | Crystal mine, basic income | Electronics, research, ships. |
| Deuterium | Deuterium synthesizer | Research, advanced ships, fleet fuel, phalanx scans. |
| Energy | Solar power plant, fusion reactor, solar satellites | Running the mines. Energy is not stored. |

Each planet has its own stock. Moons produce nothing.

## Production per hour

`L` is the building level and `p` the production setting chosen on the *Resources* page
(0 % to 100 % in steps of 10 %, written `p/10` below as a factor from 0 to 1).

| Building | Production per hour | Energy per hour |
|---|---|---|
| Metal mine | `30 × L × 1.1^L × p` | `−10 × L × 1.1^L × p` |
| Crystal mine | `20 × L × 1.1^L × p` | `−10 × L × 1.1^L × p` |
| Deuterium synthesizer | `10 × L × 1.1^L × (1.28 − 0.002 × Tmax) × p` | `−20 × L × 1.1^L × p` |
| Solar power plant | | `+20 × L × 1.1^L × p` |
| Fusion reactor | `−10 × L × 1.1^L × p` deuterium | `+50 × L × 1.1^L × p` |
| Solar satellite (n satellites) | | `+(Tmax / 4 + 20) × n × p` |

`Tmax` is the planet's maximum temperature: cold planets produce more deuterium, hot planets get
more energy from satellites.

Then:

* every value (resources and energy, produced or consumed) is multiplied by the **resource
  multiplier** of the universe;
* metal, crystal and deuterium are multiplied by `1 + 0.05 × geologist level`;
* energy (both produced and consumed) is multiplied by `1 + 0.05 × engineer level`;
* each value is rounded down.

Every planet also receives the **basic income** (default 20 metal and 10 crystal per hour,
multiplied by the resource multiplier) whatever its buildings.

## Energy

The production factor is `energy produced / energy consumed`, capped at 100 %. With 600 energy
produced and 800 needed, the three mines run at 75 %. Fusion reactor consumption is affected the
same way.

A planet that produces no energy at all only receives its basic income.

Lowering the setting of a mine on the *Resources* page reduces both its production and its energy
needs, which lets you give the energy to the mines you prefer.

## Storage

| Building | Capacity |
|---|---|
| Metal storage, crystal storage, deuterium tank | `100,000 × 1.5^L × (1 + 0.5 × storekeeper level)` |

Production stops when the stock reaches 110 % of the capacity. Resources delivered by fleets,
looting or the merchant are not limited by storage.

## Resources page

The *Resources* page lists, for the current planet:

* each producing building with its level, its production of each resource and its energy balance;
* a percentage selector per building (0-100 %);
* the basic income, the storage capacities and the totals per hour, per day and per week.

## Known issue

In the current code the per-hour value already includes the resource multiplier and the update
applies it once more, so the effective mine production is multiplied by the square of the
multiplier (no difference on universes with multiplier 1). A planet with no energy production also
receives its basic income twice. Both are tracked as bugs.
