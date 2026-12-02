# Page reference

Every page is `index.php?page=<name>`. Pages marked "public" work without signing in.

## Empire

| Page | What it does |
|---|---|
| `overview` | Current planet (image, diameter, fields, temperature, coordinates), points and rank, fleet events, running construction, officer level-ups; rename or abandon the planet (not while it holds a [stock exchange](stock-exchange.md) account). |
| `empire` | All your planets side by side: resources, production, buildings, research, ships, defenses. |
| `resources` | Production per building, production settings (0-100 %), storage, totals. See [Resources](resources.md). |
| `buildings` | Building list and queue of the current planet. See [Buildings](buildings.md). |
| `buildings&mode=research` | Research list and running research. See [Research](research.md). |
| `buildings&mode=fleet` | Shipyard: order ships, current orders. See [Shipyard](shipyard-defense.md). |
| `buildings&mode=defense` | Order defenses and missiles. |
| `techtree` | Every element with its requirements, met or not. |
| `techdetails` | Requirement tree of one element. |
| `infos` | Description and characteristics of an element: production/energy table by level, combat values and rapid fire, missile silo or jump gate tools, demolition. |
| `officers` | Hire officers with officer points. See [Officers](officers-merchant.md). |
| `merchant` | Resource exchange (when enabled). |
| `stock_exchange` | Savings accounts of the planets and daily dividends (when enabled). See [Stellar Exchange](stock-exchange.md). |

## Fleet

| Page | What it does |
|---|---|
| `fleet` | Ships of the current planet, fleets in flight (recall, grouped attack), slots. |
| `fleet_destination` | Step 2: coordinates, target type, speed, duration and fuel preview. |
| `fleet_mission` | Step 3: mission, cargo, stay time. |
| `fleet_send` | Validates and launches the fleet. |
| `fleetback` | Recalls a fleet. |
| `fleet_group` | Creates or renames a grouped attack from one of your attack fleets and invites players. |
| `fleetshortcut` | Saved destinations. |
| `fleet_ajax`, `quickfleet` | Quick missions sent from the galaxy view (probes, recyclers). |
| `jumpgate` | Jump gate transfer between your moons. See [Galaxy](galaxy.md#jump-gate). |
| `phalanx` | Phalanx scan result. |
| `missile_attack` | Missile launch from the galaxy view. |
| `combat_report` | Full battle report. |

## Universe

| Page | What it does |
|---|---|
| `galaxy` | Solar system view. See [Galaxy](galaxy.md). |
| `galaxy2` | Work-in-progress version of the galaxy view. |
| `stat` | Player and alliance rankings. See [Statistics](statistics.md). |
| `records` | Highest levels and largest counts in the universe. |
| `search` | Find players, planets and alliances. |
| `banned` | Public list of bans. |

## Social

| Page | What it does |
|---|---|
| `messages` | Mailbox and writing messages. See [Communication](communication.md). |
| `alliance` | Alliance creation, search, application, administration. See [Alliances](alliances.md). |
| `buddy` | Buddy list and requests. |
| `notes` | Personal notes (when enabled). |
| `announcements` | Trade announcements (when enabled). |
| `contact` | Staff list (public). |

## Account

| Page | What it does |
|---|---|
| `reg` | Registration (public). |
| `login` | Sign-in (public); the default page for visitors. |
| `lostpassword` | Password recovery by email (public). |
| `verify-email` | Confirms your email address with the code sent to it. |
| `options` | Account settings, vacation mode, deletion. See [Account](account.md). |
| `declare_shared_ip`, `multi` | Declare accounts sharing your connection. |
| `rules` | Universe rules. |
| `changelog` | Version history. |
| `logout` | Sign out. |

## Tools

| Page | What it does |
|---|---|
| `banner` | Signature image with a player's planet, points and rank, for forums (public, `&id=<player id>`). |
| `calc` | Cost calculator for levels and units (public). |

The administration pages (`admin/...`) are described in
[../tech/maintenance.md](../tech/maintenance.md#administration-panel).
