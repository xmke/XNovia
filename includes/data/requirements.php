<?php

use Xmke\Xnova\Game\Element;

return array(
//
// Planet buildings requirements
// {{{
    Element::ID_BUILDING_FUSION_REACTOR => array(
        Element::ID_BUILDING_DEUTERIUM_SYNTHESIZER => 5,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY     => 3
        ),

    Element::ID_BUILDING_NANITE_FACTORY => array(
        Element::ID_BUILDING_ROBOTIC_FACTORY     => 10,
        Element::ID_RESEARCH_COMPUTER_TECHNOLOGY => 10
        ),

    Element::ID_BUILDING_SHIPYARD => array(
        Element::ID_BUILDING_ROBOTIC_FACTORY => 2
        ),

    Element::ID_BUILDING_MISSILE_SILO => array(
        Element::ID_BUILDING_SHIPYARD => 1
        ),

    Element::ID_BUILDING_TERRAFORMER => array(
        Element::ID_BUILDING_NANITE_FACTORY    => 1,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 12
        ),
// }}}

//
// Moon buildings requirements
// {{{
     Element::ID_BUILDING_SENSOR_PHALANX => array(
        Element::ID_BUILDING_LUNAR_BASE => 1
        ),

     Element::ID_BUILDING_JUMP_GATE => array(
        Element::ID_BUILDING_LUNAR_BASE            => 1,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 7
        ),
// }}}

//
// Technologies requirements
// {{{
    Element::ID_RESEARCH_ESPIONAGE_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB => 3
        ),

    Element::ID_RESEARCH_COMPUTER_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB => 1
        ),

    Element::ID_RESEARCH_WEAPON_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB => 4
        ),

    Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => array(
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 3,
        Element::ID_BUILDING_RESEARCH_LAB      => 6
        ),

    Element::ID_RESEARCH_ARMOUR_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB => 2
        ),

    Element::ID_RESEARCH_ENERGY_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB => 1
        ),

    Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => array(
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 5,
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY  => 5,
        Element::ID_BUILDING_RESEARCH_LAB      => 7
        ),

    Element::ID_RESEARCH_COMBUSTION_DRIVE => array(
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 1,
        Element::ID_BUILDING_RESEARCH_LAB      => 1
        ),

    Element::ID_RESEARCH_IMPULSE_DRIVE => array(
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 1,
        Element::ID_BUILDING_RESEARCH_LAB      => 2
        ),

    Element::ID_RESEARCH_HYPERSPACE_DRIVE => array(
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 3,
        Element::ID_BUILDING_RESEARCH_LAB          => 7
        ),

    Element::ID_RESEARCH_LASER_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB      => 1,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 2
        ),

    Element::ID_RESEARCH_ION_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB      => 4,
        Element::ID_RESEARCH_LASER_TECHNOLOGY  => 5,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 4
        ),

    Element::ID_RESEARCH_PLASMA_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB      => 4,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 8,
        Element::ID_RESEARCH_LASER_TECHNOLOGY  => 10,
        Element::ID_RESEARCH_ION_TECHNOLOGY    => 5
        ),

    Element::ID_RESEARCH_INTERGALACTIC_RESEARCH_NETWORK => array(
        Element::ID_BUILDING_RESEARCH_LAB          => 10,
        Element::ID_RESEARCH_COMPUTER_TECHNOLOGY   => 8,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 8
        ),

    Element::ID_RESEARCH_EXPEDITION_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB        => 3,
        Element::ID_RESEARCH_COMPUTER_TECHNOLOGY => 4,
        Element::ID_RESEARCH_IMPULSE_DRIVE       => 3
        ),

    Element::ID_RESEARCH_GRAVITON_TECHNOLOGY => array(
        Element::ID_BUILDING_RESEARCH_LAB => 12
        ),
// }}}

//
// Fleets requirements
// {{{
    Element::ID_SHIP_LIGHT_TRANSPORT => array(
        Element::ID_BUILDING_SHIPYARD         => 2,
        Element::ID_RESEARCH_COMBUSTION_DRIVE => 2
        ),

    Element::ID_SHIP_LARGE_TRANSPORT => array(
        Element::ID_BUILDING_SHIPYARD         => 4,
        Element::ID_RESEARCH_COMBUSTION_DRIVE => 6
        ),

    Element::ID_SHIP_LIGHT_FIGHTER => array(
        Element::ID_BUILDING_SHIPYARD         => 1,
        Element::ID_RESEARCH_COMBUSTION_DRIVE => 1
        ),

    Element::ID_SHIP_HEAVY_FIGHTER => array(
        Element::ID_BUILDING_SHIPYARD          => 3,
        Element::ID_RESEARCH_ARMOUR_TECHNOLOGY => 2,
        Element::ID_RESEARCH_IMPULSE_DRIVE     => 2
        ),

    Element::ID_SHIP_CRUISER => array(
        Element::ID_BUILDING_SHIPYARD       => 5,
        Element::ID_RESEARCH_IMPULSE_DRIVE  => 4,
        Element::ID_RESEARCH_ION_TECHNOLOGY => 2
        ),

    Element::ID_SHIP_BATTLESHIP => array(
        Element::ID_BUILDING_SHIPYARD         => 7,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE => 4
        ),

    Element::ID_SHIP_COLONY_SHIP => array(
        Element::ID_BUILDING_SHIPYARD      => 4,
        Element::ID_RESEARCH_IMPULSE_DRIVE => 3
        ),

    Element::ID_SHIP_RECYCLER => array(
        Element::ID_BUILDING_SHIPYARD             => 4,
        Element::ID_RESEARCH_COMBUSTION_DRIVE     => 6,
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => 2
        ),

    Element::ID_SHIP_SPY_DRONE => array(
        Element::ID_BUILDING_SHIPYARD             => 3,
        Element::ID_RESEARCH_COMBUSTION_DRIVE     => 3,
        Element::ID_RESEARCH_ESPIONAGE_TECHNOLOGY => 2
        ),

    Element::ID_SHIP_BOMBER => array(
        Element::ID_RESEARCH_IMPULSE_DRIVE     => 6,
        Element::ID_BUILDING_SHIPYARD          => 8,
        Element::ID_RESEARCH_PLASMA_TECHNOLOGY => 5
        ),

    Element::ID_SHIP_SOLAR_SATELLITE => array(
        Element::ID_BUILDING_SHIPYARD => 1
        ),

    Element::ID_SHIP_DESTROYER => array(
        Element::ID_BUILDING_SHIPYARD              => 9,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE      => 6,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 5
        ),

    Element::ID_SHIP_DEATH_STAR => array(
        Element::ID_BUILDING_SHIPYARD              => 12,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE      => 7,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 6,
        Element::ID_RESEARCH_GRAVITON_TECHNOLOGY   => 1
        ),

    Element::ID_SHIP_BATTLECRUISER => array(
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 5,
        Element::ID_RESEARCH_LASER_TECHNOLOGY      => 12,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE      => 5,
        Element::ID_BUILDING_SHIPYARD              => 8
        ),

    Element::ID_SHIP_SUPERNOVA => array(
        Element::ID_BUILDING_SHIPYARD              => 25,
        Element::ID_RESEARCH_HYPERSPACE_DRIVE      => 18,
        Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => 14,
        Element::ID_RESEARCH_GRAVITON_TECHNOLOGY   => 3
        ),
// }}}

//
// Defenses requirements
// {{{
    Element::ID_DEFENSE_ROCKET_LAUNCHER => array(
        Element::ID_BUILDING_SHIPYARD => 1
        ),

    Element::ID_DEFENSE_LIGHT_LASER => array(
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 1,
        Element::ID_BUILDING_SHIPYARD          => 2,
        Element::ID_RESEARCH_LASER_TECHNOLOGY  => 3
        ),

    Element::ID_DEFENSE_HEAVY_LASER => array(
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY => 3,
        Element::ID_BUILDING_SHIPYARD          => 4,
        Element::ID_RESEARCH_LASER_TECHNOLOGY  => 6
        ),

    Element::ID_DEFENSE_GAUSS_CANNON => array(
        Element::ID_BUILDING_SHIPYARD             => 6,
        Element::ID_RESEARCH_ENERGY_TECHNOLOGY    => 6,
        Element::ID_RESEARCH_WEAPON_TECHNOLOGY    => 3,
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => 1
        ),

    Element::ID_DEFENSE_ION_CANNON => array(
        Element::ID_BUILDING_SHIPYARD       => 4,
        Element::ID_RESEARCH_ION_TECHNOLOGY => 4
        ),

    Element::ID_DEFENSE_PLASMA_TURRET => array(
        Element::ID_BUILDING_SHIPYARD          => 8,
        Element::ID_RESEARCH_PLASMA_TECHNOLOGY => 7
        ),

    Element::ID_DEFENSE_SMALL_SHIELD_DOME => array(
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => 2,
        Element::ID_BUILDING_SHIPYARD             => 1
        ),

    Element::ID_DEFENSE_LARGE_SHIELD_DOME => array(
        Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => 6,
        Element::ID_BUILDING_SHIPYARD             => 6
        ),

    Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE => array(
        Element::ID_BUILDING_MISSILE_SILO => 2
        ),

    Element::ID_SPECIAL_INTERPLANETARY_MISSILE => array(
        Element::ID_BUILDING_MISSILE_SILO  => 4,
        Element::ID_RESEARCH_IMPULSE_DRIVE => 1
        ),
// }}}

//
// Officers requirements
// {{{
    603 => array(601 => 5),
    604 => array(602 => 5),
    605 => array(601 => 10, 603 => 2),
    606 => array(601 => 10, 603 => 2),
    607 => array(605 => 1),
    608 => array(606 => 1),
    609 => array(601 => 20, 603 => 10, 605 => 3, 606 => 3, 607 => 2, 608 => 2),
    610 => array(602 => 10, 604 => 5),
    611 => array(602 => 10, 604 => 5),
    612 => array(610 => 1),
    613 => array(611 => 1),
    614 => array(602 => 20, 604 => 10, 610 => 2, 611 => 2, 612 => 1, 613 => 3),
    615 => array(614 => 1, 609 => 1)
    );
