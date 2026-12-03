# Fleet insurance
The **Orion Mutual Insurance** covers fleets against combat losses. On the last page of the fleet
dispatch (choice of the mission and of the cargo), tick *Insure the fleet*: the premium is debited
from the origin planet with the fleet, and the fleet list marks the fleet *[insured]*.

## Cover
* When ships of an insured fleet are destroyed in a combat (attack, group attack, moon
  destruction, interception of a market convoy), **50 %** of the cost of the ships destroyed is
  delivered to the origin planet (or to the home planet if the origin planet is gone), with a
  message from the insurer. Partial losses are covered as well as the destruction of the whole
  fleet.
* One claim per policy: a fleet fights once per trip. The policy ends when the fleet is back.
* Expeditions cannot be insured: the losses of an expedition are not combat losses.
* The premium is never refunded, even when the fleet is recalled.

## Premium
The premium is a share of the cost of the ships sent (metal, crystal and deuterium, each resource
in proportion):

`rate = 5 % × history × target`, kept between **1 %** and **30 %**

| Factor | Value |
| --- | --- |
| history | `1 + 2 × lost / (lost + insured)`: from ×1 (no loss) to almost ×3. `lost` is the cost of the ships the player lost in combat, attacking or defending, over the last 30 days; `insured` the cost of the ships sent. |
| target | `√(target points / own points)`, kept between ×0.5 and ×2. A free position (colonization, expedition slot, debris field) counts ×0.5. |

The page shows the rate, the premium and both factors before the fleet leaves; the premium is
computed again at departure.

## Settings of the universe
Every number on this page is the default. The staff can change them for each universe, and switch the
feature off: admin page *Game features* (operators and administrators), or the universe form of the
lobby administration. What is in progress when a feature is switched off is still settled.
