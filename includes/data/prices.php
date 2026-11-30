<?php

use Xmke\Xnova\Game\Element;

return array(
//
// Buildings costs
// {{{
    Element::ID_BUILDING_METAL_MINE => array(
        Element::RESOURCE_METAL      => 60,
        Element::RESOURCE_CRYSTAL    => 15,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.5
        ),

    Element::ID_BUILDING_CRYSTAL_MINE => array(
        Element::RESOURCE_METAL      => 48,
        Element::RESOURCE_CRYSTAL    => 24,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.6
        ),

    Element::ID_BUILDING_DEUTERIUM_SYNTHESIZER => array(
        Element::RESOURCE_METAL      => 225,
        Element::RESOURCE_CRYSTAL    => 75,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.5
        ),

    Element::ID_BUILDING_SOLAR_PLANT => array(
        Element::RESOURCE_METAL      => 75,
        Element::RESOURCE_CRYSTAL    => 30,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.5
        ),

    Element::ID_BUILDING_FUSION_REACTOR => array(
        Element::RESOURCE_METAL      => 900,
        Element::RESOURCE_CRYSTAL    => 360,
        Element::RESOURCE_DEUTERIUM  => 180,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.8
        ),

    Element::ID_BUILDING_ROBOTIC_FACTORY => array(
        Element::RESOURCE_METAL      => 400,
        Element::RESOURCE_CRYSTAL    => 120,
        Element::RESOURCE_DEUTERIUM  => 200,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_NANITE_FACTORY => array(
        Element::RESOURCE_METAL      => 1000000,
        Element::RESOURCE_CRYSTAL    => 500000,
        Element::RESOURCE_DEUTERIUM  => 100000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_SHIPYARD => array(
        Element::RESOURCE_METAL      => 400,
        Element::RESOURCE_CRYSTAL    => 200,
        Element::RESOURCE_DEUTERIUM  => 100,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_METAL_STORAGE => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 0,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_CRYSTAL_STORAGE => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 1000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_DEUTERIUM_TANK => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 2000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_RESEARCH_LAB => array(
        Element::RESOURCE_METAL      => 200,
        Element::RESOURCE_CRYSTAL    => 400,
        Element::RESOURCE_DEUTERIUM  => 200,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_TERRAFORMER => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 50000,
        Element::RESOURCE_DEUTERIUM  => 100000,
        Element::RESOURCE_ENERGY     => 1000,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_BUILDING_ALLIANCE_DEPOT => array(
        Element::RESOURCE_METAL      => 20000,
        Element::RESOURCE_CRYSTAL    => 40000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),
    Element::ID_BUILDING_LUNAR_BASE => array(
        Element::RESOURCE_METAL      => 20000,
        Element::RESOURCE_CRYSTAL    => 40000,
        Element::RESOURCE_DEUTERIUM  => 20000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),
    Element::ID_BUILDING_SENSOR_PHALANX => array(
        Element::RESOURCE_METAL      => 20000,
        Element::RESOURCE_CRYSTAL    => 40000,
        Element::RESOURCE_DEUTERIUM  => 20000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),
    Element::ID_BUILDING_JUMP_GATE => array(
        Element::RESOURCE_METAL      => 2000000,
        Element::RESOURCE_CRYSTAL    => 4000000,
        Element::RESOURCE_DEUTERIUM  => 2000000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),
    Element::ID_BUILDING_MISSILE_SILO => array(
        Element::RESOURCE_METAL      => 20000,
        Element::RESOURCE_CRYSTAL    => 20000,
        Element::RESOURCE_DEUTERIUM  => 1000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),
// }}}

//
// Researches costs
// {{{
    Element::ID_RESEARCH_ESPIONAGE_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 200,
        Element::RESOURCE_CRYSTAL    => 1000,
        Element::RESOURCE_DEUTERIUM  => 200,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_COMPUTER_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 400,
        Element::RESOURCE_DEUTERIUM  => 600,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_WEAPON_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 800,
        Element::RESOURCE_CRYSTAL    => 200,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_SHIELDING_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 200,
        Element::RESOURCE_CRYSTAL    => 600,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_ARMOUR_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 1000,
        Element::RESOURCE_CRYSTAL    => 0,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_ENERGY_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 800,
        Element::RESOURCE_DEUTERIUM  => 400,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_HYPERSPACE_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 4000,
        Element::RESOURCE_DEUTERIUM  => 2000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_COMBUSTION_DRIVE => array(
        Element::RESOURCE_METAL      => 400,
        Element::RESOURCE_CRYSTAL    => 0,
        Element::RESOURCE_DEUTERIUM  => 600,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_IMPULSE_DRIVE => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 4000,
        Element::RESOURCE_DEUTERIUM => 600,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_HYPERSPACE_DRIVE => array(
        Element::RESOURCE_METAL      => 10000,
        Element::RESOURCE_CRYSTAL    => 20000,
        Element::RESOURCE_DEUTERIUM  => 6000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_LASER_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 200,
        Element::RESOURCE_CRYSTAL    => 100,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_ION_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 1000,
        Element::RESOURCE_CRYSTAL    => 300,
        Element::RESOURCE_DEUTERIUM  => 100,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_PLASMA_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 4000,
        Element::RESOURCE_DEUTERIUM  => 1000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_INTERGALACTIC_RESEARCH_NETWORK => array(
        Element::RESOURCE_METAL      => 240000,
        Element::RESOURCE_CRYSTAL    => 400000,
        Element::RESOURCE_DEUTERIUM  => 160000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_EXPEDITION_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 4000,
        Element::RESOURCE_CRYSTAL    => 8000,
        Element::RESOURCE_DEUTERIUM  => 4000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 2
        ),

    Element::ID_RESEARCH_GRAVITON_TECHNOLOGY => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 0,
        Element::RESOURCE_DEUTERIUM  => 0,
        'energy_max'                => 300000, // FIXME:
        Element::RESOURCE_MULTIPLIER => 3
        ),
// }}}

//
// Ship costs & technical properties
// {{{
    Element::ID_SHIP_LIGHT_TRANSPORT => array(
        Element::RESOURCE_METAL              => 2000,
        Element::RESOURCE_CRYSTAL            => 2000,
        Element::RESOURCE_DEUTERIUM          => 0,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 20,
        Element::SHIPS_CONSUMPTION_SECONDARY => 40,
        Element::SHIPS_CELERITY_PRIMARY      => 5000,
        Element::SHIPS_CELERITY_SECONDARY    => 10000,
        Element::SHIPS_CAPACITY              => 5000
        ),

    Element::ID_SHIP_LARGE_TRANSPORT => array(
        Element::RESOURCE_METAL              => 6000,
        Element::RESOURCE_CRYSTAL            => 6000,
        Element::RESOURCE_DEUTERIUM          => 0,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 50,
        Element::SHIPS_CONSUMPTION_SECONDARY => 50,
        Element::SHIPS_CELERITY_PRIMARY      => 7500,
        Element::SHIPS_CELERITY_SECONDARY    => 7500,
        Element::SHIPS_CAPACITY              => 25000
        ),

    Element::ID_SHIP_LIGHT_FIGHTER => array(
        Element::RESOURCE_METAL              => 3000,
        Element::RESOURCE_CRYSTAL            => 1000,
        Element::RESOURCE_DEUTERIUM          => 0,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 20,
        Element::SHIPS_CONSUMPTION_SECONDARY => 20,
        Element::SHIPS_CELERITY_PRIMARY      => 12500,
        Element::SHIPS_CELERITY_SECONDARY    => 12500,
        Element::SHIPS_CAPACITY              => 50
        ),

    Element::ID_SHIP_HEAVY_FIGHTER => array(
        Element::RESOURCE_METAL              => 6000,
        Element::RESOURCE_CRYSTAL            => 4000,
        Element::RESOURCE_DEUTERIUM          => 0,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 75,
        Element::SHIPS_CONSUMPTION_SECONDARY => 75,
        Element::SHIPS_CELERITY_PRIMARY      => 10000,
        Element::SHIPS_CELERITY_SECONDARY    => 15000,
        Element::SHIPS_CAPACITY              => 100
        ),

    Element::ID_SHIP_CRUISER => array(
        Element::RESOURCE_METAL              => 20000,
        Element::RESOURCE_CRYSTAL            => 7000,
        Element::RESOURCE_DEUTERIUM          => 2000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 300 ,
        Element::SHIPS_CONSUMPTION_SECONDARY => 300,
        Element::SHIPS_CELERITY_PRIMARY      => 15000,
        Element::SHIPS_CELERITY_SECONDARY    => 15000,
        Element::SHIPS_CAPACITY              => 800
        ),

    Element::ID_SHIP_BATTLESHIP => array(
        Element::RESOURCE_METAL              => 45000,
        Element::RESOURCE_CRYSTAL            => 15000,
        Element::RESOURCE_DEUTERIUM          => 0,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 500,
        Element::SHIPS_CONSUMPTION_SECONDARY => 500,
        Element::SHIPS_CELERITY_PRIMARY      => 10000,
        Element::SHIPS_CELERITY_SECONDARY    => 10000,
        Element::SHIPS_CAPACITY              => 1500
        ),

    Element::ID_SHIP_COLONY_SHIP => array(
        Element::RESOURCE_METAL              => 10000,
        Element::RESOURCE_CRYSTAL            => 20000,
        Element::RESOURCE_DEUTERIUM          => 10000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 1000,
        Element::SHIPS_CONSUMPTION_SECONDARY => 1000,
        Element::SHIPS_CELERITY_PRIMARY      => 2500,
        Element::SHIPS_CELERITY_SECONDARY    => 2500,
        Element::SHIPS_CAPACITY              => 7500
        ),

    Element::ID_SHIP_RECYCLER => array(
        Element::RESOURCE_METAL              => 10000,
        Element::RESOURCE_CRYSTAL            => 6000,
        Element::RESOURCE_DEUTERIUM          => 2000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 300,
        Element::SHIPS_CONSUMPTION_SECONDARY => 300,
        Element::SHIPS_CELERITY_PRIMARY      => 2000,
        Element::SHIPS_CELERITY_SECONDARY    => 2000,
        Element::SHIPS_CAPACITY              => 20000
        ),

    Element::ID_SHIP_SPY_DRONE => array(
        Element::RESOURCE_METAL              => 0,
        Element::RESOURCE_CRYSTAL            => 1000,
        Element::RESOURCE_DEUTERIUM          => 0,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 1,
        Element::SHIPS_CONSUMPTION_SECONDARY => 1,
        Element::SHIPS_CELERITY_PRIMARY      => 100000000,
        Element::SHIPS_CELERITY_SECONDARY    => 100000000,
        Element::SHIPS_CAPACITY              => 5
        ),

    Element::ID_SHIP_BOMBER => array(
        Element::RESOURCE_METAL              => 50000,
        Element::RESOURCE_CRYSTAL            => 25000,
        Element::RESOURCE_DEUTERIUM          => 15000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 1000,
        Element::SHIPS_CONSUMPTION_SECONDARY => 1000,
        Element::SHIPS_CELERITY_PRIMARY      => 4000,
        Element::SHIPS_CELERITY_SECONDARY    => 5000,
        Element::SHIPS_CAPACITY              => 500
        ),

    Element::ID_SHIP_SOLAR_SATELLITE => array(
        Element::RESOURCE_METAL              => 0,
        Element::RESOURCE_CRYSTAL            => 2000,
        Element::RESOURCE_DEUTERIUM          => 500,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 0,
        Element::SHIPS_CONSUMPTION_SECONDARY => 0,
        Element::SHIPS_CELERITY_PRIMARY      => 0,
        Element::SHIPS_CELERITY_SECONDARY    => 0,
        Element::SHIPS_CAPACITY              => 0
        ),

    Element::ID_SHIP_DESTROYER => array(
        Element::RESOURCE_METAL              => 60000,
        Element::RESOURCE_CRYSTAL            => 50000,
        Element::RESOURCE_DEUTERIUM          => 15000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 1000,
        Element::SHIPS_CONSUMPTION_SECONDARY => 1000,
        Element::SHIPS_CELERITY_PRIMARY      => 5000,
        Element::SHIPS_CELERITY_SECONDARY    => 5000,
        Element::SHIPS_CAPACITY              => 2000
        ),

    Element::ID_SHIP_DEATH_STAR => array(
        Element::RESOURCE_METAL              => 5000000,
        Element::RESOURCE_CRYSTAL            => 4000000,
        Element::RESOURCE_DEUTERIUM          => 1000000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 1,
        Element::SHIPS_CONSUMPTION_SECONDARY => 1,
        Element::SHIPS_CELERITY_PRIMARY      => 100,
        Element::SHIPS_CELERITY_SECONDARY    => 100,
        Element::SHIPS_CAPACITY              => 1000000
        ),

    Element::ID_SHIP_BATTLECRUISER => array(
        Element::RESOURCE_METAL              => 30000,
        Element::RESOURCE_CRYSTAL            => 40000,
        Element::RESOURCE_DEUTERIUM          => 15000,
        Element::RESOURCE_ENERGY             => 0,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 250,
        Element::SHIPS_CONSUMPTION_SECONDARY => 250,
        Element::SHIPS_CELERITY_PRIMARY      => 10000,
        Element::SHIPS_CELERITY_SECONDARY    => 10000,
        Element::SHIPS_CAPACITY              => 750
        ),

    Element::ID_SHIP_SUPERNOVA => array(
        Element::RESOURCE_METAL              => 150000000,
        Element::RESOURCE_CRYSTAL            => 300000000,
        Element::RESOURCE_DEUTERIUM          => 450000000,
        Element::RESOURCE_ENERGY             => 1000000000,
        Element::RESOURCE_MULTIPLIER         => 1,
        Element::SHIPS_CONSUMPTION_PRIMARY   => 100000,
        Element::SHIPS_CONSUMPTION_SECONDARY => 100000,
        Element::SHIPS_CELERITY_PRIMARY      => 1000,
        Element::SHIPS_CELERITY_SECONDARY    => 1000,
        Element::SHIPS_CAPACITY              => 1000000
        ),
// }}}

//
// Defenses
// {{{
    Element::ID_DEFENSE_ROCKET_LAUNCHER => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 0,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_LIGHT_LASER => array(
        Element::RESOURCE_METAL      => 1500,
        Element::RESOURCE_CRYSTAL    => 500,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_HEAVY_LASER => array(
        Element::RESOURCE_METAL      => 6000,
        Element::RESOURCE_CRYSTAL    => 2000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_ION_CANNON => array(
        Element::RESOURCE_METAL      => 20000,
        Element::RESOURCE_CRYSTAL    => 15000,
        Element::RESOURCE_DEUTERIUM  => 2000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_GAUSS_CANNON => array(
        Element::RESOURCE_METAL      => 2000,
        Element::RESOURCE_CRYSTAL    => 6000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_PLASMA_TURRET => array(
        Element::RESOURCE_METAL      => 50000,
        Element::RESOURCE_CRYSTAL    => 50000,
        Element::RESOURCE_DEUTERIUM  => 30000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_SMALL_SHIELD_DOME => array(
        Element::RESOURCE_METAL      => 10000,
        Element::RESOURCE_CRYSTAL    => 10000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_DEFENSE_LARGE_SHIELD_DOME => array(
        Element::RESOURCE_METAL      => 50000,
        Element::RESOURCE_CRYSTAL    => 50000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE => array(
        Element::RESOURCE_METAL      => 8000,
        Element::RESOURCE_CRYSTAL    => 2000,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),

    Element::ID_SPECIAL_INTERPLANETARY_MISSILE => array(
        Element::RESOURCE_METAL      => 12500,
        Element::RESOURCE_CRYSTAL    => 2500,
        Element::RESOURCE_DEUTERIUM  => 10000,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1
        ),
// }}}

//
// Officers
// {{
    601 => array('max' => 20),
    602 => array('max' => 20),
    603 => array('max' => 10),
    604 => array('max' => 10),
    605 => array('max' => 3),
    606 => array('max' => 3),
    607 => array('max' => 2),
    608 => array('max' => 2),
    609 => array('max' => 1),
    610 => array('max' => 2),
    611 => array('max' => 2),
    612 => array('max' => 1),
    613 => array('max' => 3),
    614 => array('max' => 1),
    615 => array('max' => 1)
// }}}
    );
