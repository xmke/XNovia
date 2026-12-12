<?php

use Xmke\Xnova\Game\Element;

/*
 * Combat capacities: base shield and weapon points, and rapid fire.
 * Rapid fire R against a target type: after hitting such a target the unit fires
 * again with probability (R - 1) / R. Types without rapid fire are omitted.
 * Source: comparison table at https://ogame.fandom.com/fr/wiki/Feu_rapide
 * (takes precedence over individual descriptions). Supernova is game-specific.
 * The hull is (metal + crystal) / 10 and comes from the price table.
 */
return array(
// Ships
    Element::ID_SHIP_LIGHT_TRANSPORT => array(
        Element::ID_COMBAT_SHIELDS   => 10,
        Element::ID_COMBAT_FIREPOWER => 5,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_LARGE_TRANSPORT => array(
        Element::ID_COMBAT_SHIELDS   => 25,
        Element::ID_COMBAT_FIREPOWER => 5,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_LIGHT_FIGHTER => array(
        Element::ID_COMBAT_SHIELDS   => 10,
        Element::ID_COMBAT_FIREPOWER => 50,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_HEAVY_FIGHTER => array(
        Element::ID_COMBAT_SHIELDS   => 25,
        Element::ID_COMBAT_FIREPOWER => 150,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_CRUISER => array(
        Element::ID_COMBAT_SHIELDS   => 50,
        Element::ID_COMBAT_FIREPOWER => 400,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_LIGHT_FIGHTER      => 6,
            Element::ID_SHIP_SPY_DRONE          => 5,
            Element::ID_SHIP_SOLAR_SATELLITE    => 5,
            Element::ID_DEFENSE_ROCKET_LAUNCHER => 10
            )
        ),
    Element::ID_SHIP_BATTLESHIP => array(
        Element::ID_COMBAT_SHIELDS   => 200,
        Element::ID_COMBAT_FIREPOWER => 1000,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_COLONY_SHIP => array(
        Element::ID_COMBAT_SHIELDS   => 100,
        Element::ID_COMBAT_FIREPOWER => 50,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_RECYCLER => array(
        Element::ID_COMBAT_SHIELDS   => 10,
        Element::ID_COMBAT_FIREPOWER => 1,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_SPY_DRONE => array(
        Element::ID_COMBAT_SHIELDS   => 0,
        Element::ID_COMBAT_FIREPOWER => 0,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_SHIP_BOMBER => array(
        Element::ID_COMBAT_SHIELDS   => 500,
        Element::ID_COMBAT_FIREPOWER => 1000,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE          => 5,
            Element::ID_SHIP_SOLAR_SATELLITE    => 5,
            Element::ID_DEFENSE_ROCKET_LAUNCHER => 20,
            Element::ID_DEFENSE_LIGHT_LASER     => 20,
            Element::ID_DEFENSE_HEAVY_LASER     => 10,
            Element::ID_DEFENSE_GAUSS_CANNON    => 5,
            Element::ID_DEFENSE_ION_CANNON      => 10,
            Element::ID_DEFENSE_PLASMA_TURRET   => 5
            )
        ),
    Element::ID_SHIP_SOLAR_SATELLITE => array(
        Element::ID_COMBAT_SHIELDS   => 1,
        Element::ID_COMBAT_FIREPOWER => 1,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_SHIP_DESTROYER => array(
        Element::ID_COMBAT_SHIELDS   => 500,
        Element::ID_COMBAT_FIREPOWER => 2000,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5,
            Element::ID_SHIP_BATTLECRUISER   => 2,
            Element::ID_DEFENSE_LIGHT_LASER  => 10
            )
        ),
    Element::ID_SHIP_DEATH_STAR => array(
        Element::ID_COMBAT_SHIELDS   => 50000,
        Element::ID_COMBAT_FIREPOWER => 200000,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_LIGHT_TRANSPORT    => 250,
            Element::ID_SHIP_LARGE_TRANSPORT    => 250,
            Element::ID_SHIP_LIGHT_FIGHTER      => 200,
            Element::ID_SHIP_HEAVY_FIGHTER      => 100,
            Element::ID_SHIP_CRUISER            => 33,
            Element::ID_SHIP_BATTLESHIP         => 30,
            Element::ID_SHIP_COLONY_SHIP        => 250,
            Element::ID_SHIP_RECYCLER           => 250,
            Element::ID_SHIP_SPY_DRONE          => 1250,
            Element::ID_SHIP_BOMBER             => 25,
            Element::ID_SHIP_SOLAR_SATELLITE    => 1250,
            Element::ID_SHIP_DESTROYER          => 5,
            Element::ID_SHIP_BATTLECRUISER      => 15,
            Element::ID_DEFENSE_ROCKET_LAUNCHER => 200,
            Element::ID_DEFENSE_LIGHT_LASER     => 200,
            Element::ID_DEFENSE_HEAVY_LASER     => 100,
            Element::ID_DEFENSE_GAUSS_CANNON    => 50,
            Element::ID_DEFENSE_ION_CANNON      => 100
            )
        ),
    Element::ID_SHIP_BATTLECRUISER => array(
        Element::ID_COMBAT_SHIELDS   => 400,
        Element::ID_COMBAT_FIREPOWER => 700,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_LIGHT_TRANSPORT => 3,
            Element::ID_SHIP_LARGE_TRANSPORT => 3,
            Element::ID_SHIP_HEAVY_FIGHTER   => 4,
            Element::ID_SHIP_CRUISER         => 4,
            Element::ID_SHIP_BATTLESHIP      => 7,
            Element::ID_SHIP_SPY_DRONE       => 5,
            Element::ID_SHIP_SOLAR_SATELLITE => 5
            )
        ),
    Element::ID_SHIP_SUPERNOVA => array(
        Element::ID_COMBAT_SHIELDS   => 400,
        Element::ID_COMBAT_FIREPOWER => 700,
        Element::ID_COMBAT_RAPID_FIRE => array(
            Element::ID_SHIP_LIGHT_TRANSPORT    => 1250,
            Element::ID_SHIP_LARGE_TRANSPORT    => 1250,
            Element::ID_SHIP_LIGHT_FIGHTER      => 1000,
            Element::ID_SHIP_HEAVY_FIGHTER      => 500,
            Element::ID_SHIP_CRUISER            => 165,
            Element::ID_SHIP_BATTLESHIP         => 150,
            Element::ID_SHIP_COLONY_SHIP        => 1250,
            Element::ID_SHIP_RECYCLER           => 1250,
            Element::ID_SHIP_SPY_DRONE          => 6250,
            Element::ID_SHIP_BOMBER             => 125,
            Element::ID_SHIP_SOLAR_SATELLITE    => 6250,
            Element::ID_SHIP_DESTROYER          => 25,
            Element::ID_SHIP_DEATH_STAR         => 5,
            Element::ID_SHIP_BATTLECRUISER      => 75,
            Element::ID_DEFENSE_ROCKET_LAUNCHER => 1000,
            Element::ID_DEFENSE_LIGHT_LASER     => 1000,
            Element::ID_DEFENSE_HEAVY_LASER     => 500,
            Element::ID_DEFENSE_GAUSS_CANNON    => 250,
            Element::ID_DEFENSE_ION_CANNON      => 500,
            Element::ID_DEFENSE_PLASMA_TURRET   => 5
            )
        ),

// Defenses
    Element::ID_DEFENSE_ROCKET_LAUNCHER => array(
        Element::ID_COMBAT_SHIELDS   => 20,
        Element::ID_COMBAT_FIREPOWER => 80,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_LIGHT_LASER => array(
        Element::ID_COMBAT_SHIELDS   => 25,
        Element::ID_COMBAT_FIREPOWER => 100,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_HEAVY_LASER => array(
        Element::ID_COMBAT_SHIELDS   => 100,
        Element::ID_COMBAT_FIREPOWER => 250,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_GAUSS_CANNON => array(
        Element::ID_COMBAT_SHIELDS   => 200,
        Element::ID_COMBAT_FIREPOWER => 1100,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_ION_CANNON => array(
        Element::ID_COMBAT_SHIELDS   => 500,
        Element::ID_COMBAT_FIREPOWER => 150,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_PLASMA_TURRET => array(
        Element::ID_COMBAT_SHIELDS   => 300,
        Element::ID_COMBAT_FIREPOWER => 3000,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_SMALL_SHIELD_DOME => array(
        Element::ID_COMBAT_SHIELDS   => 2000,
        Element::ID_COMBAT_FIREPOWER => 1,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),
    Element::ID_DEFENSE_LARGE_SHIELD_DOME => array(
        Element::ID_COMBAT_SHIELDS   => 10000,
        Element::ID_COMBAT_FIREPOWER => 1,
        Element::ID_COMBAT_RAPID_FIRE => array()
        ),

// Missiles
    Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE => array(
        Element::ID_COMBAT_SHIELDS   => 1,
        Element::ID_COMBAT_FIREPOWER => 1
        ),
    Element::ID_SPECIAL_INTERPLANETARY_MISSILE => array(
        Element::ID_COMBAT_SHIELDS   => 1,
        Element::ID_COMBAT_FIREPOWER => 12000
        )
    );
