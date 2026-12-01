# Officers and merchant

## Experience

Two kinds of experience give **officer points**:

| Experience | Gained by | Next level at |
|---|---|---|
| Miner | Building mines and storage buildings: cost / 1,000 per level (demolishing removes 3 × cost / 1,000) | `current miner level × 5,000` experience |
| Raider | Each attack fought: +1 | `current raider level × 10` experience |

Each new level gives 1 officer point, announced on the overview. Miner and raider levels together
cannot exceed 100.

## Officers

On the *Officers* page, spend one point to add one level to an officer. Each officer has a maximum
level and may require levels of other officers.

| # | Officer | Max | Requires | Effect in the game |
|---|---|---|---|---|
| 601 | Geologist | 20 | | +5 % metal, crystal and deuterium production per level |
| 602 | Admiral | 20 | | +5 % attack, shield and hull of ships and defenses per level |
| 603 | Engineer | 10 | Geologist 5 | +5 % energy per level |
| 604 | Technocrat | 10 | Admiral 5 | −5 % ship build time per level |
| 605 | Constructor | 3 | Geologist 10, Engineer 2 | −10 % building time per level |
| 606 | Scientist | 3 | Geologist 10, Engineer 2 | −10 % research time per level |
| 607 | Storekeeper | 2 | Constructor 1 | +50 % storage capacity per level |
| 608 | Defender | 2 | Scientist 1 | −37.5 % defense build time per level |
| 609 | Bunker | 1 | Geologist 20, Engineer 10, Constructor 3, Scientist 3, Storekeeper 2, Defender 2 | No effect yet |
| 610 | Spy | 2 | Admiral 10, Technocrat 5 | +5 espionage technology levels per level |
| 611 | Commander | 2 | Admiral 10, Technocrat 5 | +3 computer technology levels (fleet slots) per level |
| 612 | Destroyer | 1 | Spy 1 | Death stars are built two at a time |
| 613 | General | 3 | Commander 1 | No effect yet |
| 614 | Raider | 1 | Admiral 20, Technocrat 10, Spy 2, Commander 2, Destroyer 1, General 3 | No effect yet |
| 615 | Emperor | 1 | Raider 1, Bunker 1 | No effect yet |

The in-game descriptions of the officers marked "No effect yet" announce bonuses that are not
implemented. The Spy and Commander levels are added to your technologies when you hire them.

## Merchant

When enabled by the administrator, the *Merchant* page exchanges resources on the current planet at
fixed rates (metal : crystal : deuterium = 4 : 2 : 1):

| You pay with | 1 metal costs | 1 crystal costs | 1 deuterium costs |
|---|---|---|---|
| Metal | | 2 metal | 4 metal |
| Crystal | 0.5 crystal | | 2 crystal |
| Deuterium | 0.25 deuterium | 0.5 deuterium | |

Choose the resource you pay with, enter the amounts you want, and the exchange happens immediately
if the planet holds enough. It is free and unlimited.
