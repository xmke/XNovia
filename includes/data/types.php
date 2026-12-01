<?php

use Xmke\Xnova\Game\Element;

return array(
//
// Buildings type
// {{{
    Element::TYPE_BUILDING => array(
        Element::ID_BUILDING_METAL_MINE,
        Element::ID_BUILDING_CRYSTAL_MINE,
        Element::ID_BUILDING_DEUTERIUM_SYNTHESIZER,
        Element::ID_BUILDING_SOLAR_PLANT,
        Element::ID_BUILDING_FUSION_REACTOR,
        Element::ID_BUILDING_ROBOTIC_FACTORY,
        Element::ID_BUILDING_NANITE_FACTORY,
        Element::ID_BUILDING_SHIPYARD,
        Element::ID_BUILDING_METAL_STORAGE,
        Element::ID_BUILDING_CRYSTAL_STORAGE,
        Element::ID_BUILDING_DEUTERIUM_TANK,
        Element::ID_BUILDING_RESEARCH_LAB,
        Element::ID_BUILDING_TERRAFORMER,
        Element::ID_BUILDING_ALLIANCE_DEPOT,
        Element::ID_BUILDING_LUNAR_BASE,
        Element::ID_BUILDING_SENSOR_PHALANX,
        Element::ID_BUILDING_JUMP_GATE,
        Element::ID_BUILDING_MISSILE_SILO
        ),
// }}}

//
// Research types
// {{{
    Element::TYPE_RESEARCH => array(
        Element::ID_RESEARCH_ESPIONAGE_TECHNOLOGY,
        Element::ID_RESEARCH_COMPUTER_TECHNOLOGY,
        Element::ID_RESEARCH_WEAPON_TECHNOLOGY,
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY,
        Element::ID_RESEARCH_ARMOUR_TECHNOLOGY,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY,
        Element::ID_RESEARCH_COMBUSTION_DRIVE,
        Element::ID_RESEARCH_IMPULSE_DRIVE,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE,
        Element::ID_RESEARCH_LASER_TECHNOLOGY,
        Element::ID_RESEARCH_ION_TECHNOLOGY,
        Element::ID_RESEARCH_PLASMA_TECHNOLOGY,
        Element::ID_RESEARCH_INTERGALACTIC_RESEARCH_NETWORK,
        Element::ID_RESEARCH_EXPEDITION_TECHNOLOGY,
        Element::ID_RESEARCH_GRAVITON_TECHNOLOGY
        ),
// }}}

//
// Ship types
// {{{
    Element::TYPE_SHIP => array(
        Element::ID_SHIP_LIGHT_TRANSPORT,
        Element::ID_SHIP_LARGE_TRANSPORT,
        Element::ID_SHIP_LIGHT_FIGHTER,
        Element::ID_SHIP_HEAVY_FIGHTER,
        Element::ID_SHIP_CRUISER,
        Element::ID_SHIP_BATTLESHIP,
        Element::ID_SHIP_COLONY_SHIP,
        Element::ID_SHIP_RECYCLER,
        Element::ID_SHIP_SPY_DRONE,
        Element::ID_SHIP_BOMBER,
        Element::ID_SHIP_SOLAR_SATELLITE,
        Element::ID_SHIP_DESTROYER,
        Element::ID_SHIP_DEATH_STAR,
        Element::ID_SHIP_BATTLECRUISER,
        Element::ID_SHIP_SUPERNOVA
        ),
// }}}

//
// Defense types
// {{{
    Element::TYPE_DEFENSE => array(
        Element::ID_DEFENSE_ROCKET_LAUNCHER,
        Element::ID_DEFENSE_LIGHT_LASER,
        Element::ID_DEFENSE_HEAVY_LASER,
        Element::ID_DEFENSE_GAUSS_CANNON,
        Element::ID_DEFENSE_ION_CANNON,
        Element::ID_DEFENSE_PLASMA_TURRET,
        Element::ID_DEFENSE_SMALL_SHIELD_DOME,
        Element::ID_DEFENSE_LARGE_SHIELD_DOME,
        Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE,
        Element::ID_SPECIAL_INTERPLANETARY_MISSILE
        ),
// }}}

//
// Special defenses types
// {{{
    Element::TYPE_SPECIAL => array(
        Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE,
        Element::ID_SPECIAL_INTERPLANETARY_MISSILE
        ),
// }}}

//
// Officers type
// {{{
    Element::TYPE_OFFICER => array(
        601, 602, 603,
        604, 605, 606,
        607, 608, 609,
        610, 611, 612,
        613, 614, 615
        ),
// }}}

//
// Production-able elements
// {{{
    Element::TYPE_PRODUCTION => array(
        Element::ID_BUILDING_METAL_MINE,
        Element::ID_BUILDING_CRYSTAL_MINE,
        Element::ID_BUILDING_DEUTERIUM_SYNTHESIZER,
        Element::ID_BUILDING_SOLAR_PLANT,
        Element::ID_BUILDING_FUSION_REACTOR,
        Element::ID_SHIP_SOLAR_SATELLITE
        )
// }}}
    );
