<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/** Where the expansion board answers as shipped. Its address register can move it; this package does not. */
enum FreenoveCaseI2CAddress: int
{
    case DEFAULT = 0x21;
}
