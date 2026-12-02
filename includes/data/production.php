<?php

use Xmke\Xnova\Game\Element;

return array(
//
// Buildings production
// {{{
    Element::ID_BUILDING_METAL_MINE => array(
        Element::RESOURCE_METAL      => 40,
        Element::RESOURCE_CRYSTAL    => 10,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.5,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) ((30 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor)),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (-(10 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor))
            )
        ),

    Element::ID_BUILDING_CRYSTAL_MINE => array(
        Element::RESOURCE_METAL      => 30,
        Element::RESOURCE_CRYSTAL    => 15,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.6,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) ((20 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor)),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (-(10 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor))
            )
        ),

    Element::ID_BUILDING_DEUTERIUM_SYNTHESIZER => array(
        Element::RESOURCE_METAL      => 150,
        Element::RESOURCE_CRYSTAL    => 50,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.5,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (((10 * $BuildLevel * pow((1.1), $BuildLevel)) * (-0.002 * $BuildTemp + 1.28)) * (0.1 * $BuildLevelFactor)),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (-(20 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor))
            )
        ),

    Element::ID_BUILDING_SOLAR_PLANT => array(
        Element::RESOURCE_METAL      => 50,
        Element::RESOURCE_CRYSTAL    => 20,
        Element::RESOURCE_DEUTERIUM  => 0,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.5,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) ((20 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor))
            )
        ),

    Element::ID_BUILDING_FUSION_REACTOR => array(
        Element::RESOURCE_METAL      => 500,
        Element::RESOURCE_CRYSTAL    => 200,
        Element::RESOURCE_DEUTERIUM  => 100,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 1.8,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (-(10 * $BuildLevel * pow((1.1), $BuildLevel)) * (0.1 * $BuildLevelFactor)),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) ((30 * $BuildLevel * pow((1.05 + 0.01 * $EnergyTech), $BuildLevel)) * (0.1 * $BuildLevelFactor))
            )
        ),
// }}}

//
// Ships production
// {{{
    Element::ID_SHIP_SOLAR_SATELLITE => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 2000,
        Element::RESOURCE_DEUTERIUM  => 500,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 0.5,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) ((($BuildTemp / 4) + 20) * $BuildLevel * (0.1 * $BuildLevelFactor))
            )
        ),
    Element::ID_SHIP_SUPERNOVA => array(
        Element::RESOURCE_METAL      => 0,
        Element::RESOURCE_CRYSTAL    => 2000,
        Element::RESOURCE_DEUTERIUM  => 500,
        Element::RESOURCE_ENERGY     => 0,
        Element::RESOURCE_MULTIPLIER => 0.5,
        Element::RESOURCE_FORMULA    => array(
            Element::RESOURCE_METAL     => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_CRYSTAL   => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_DEUTERIUM => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (0),
            Element::RESOURCE_ENERGY    => static fn (int|float $BuildLevel, int|float $BuildLevelFactor, int|float $BuildTemp, int|float $EnergyTech = 0): float => (float) (-(12500 * ($BuildTemp / 4) + 20) * $BuildLevel * (0.1 * $BuildLevelFactor))
            )
        )
// }}}
    );
