<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/**
 * The registers the expansion board takes writes on. What was written is read back from another register, on
 * FreenoveCaseReading. Values are Freenove's, from the FNK0107 class of api_expansion.py.
 */
enum FreenoveCaseCommand: int
{
    /** 0xAA, 0xBB, then the new address. Not sent by this package. */
    case I2C_ADDRESS = 0x00;

    /** A light's number, then red, green, blue. The number alone turns that light black. */
    case LED = 0x01;

    /** Red, green, blue, for every light. */
    case ALL_LEDS = 0x02;

    /** A LedMode. */
    case LED_MODE = 0x03;

    /** A FanMode. */
    case FAN_MODE = 0x04;

    /** Four bytes, least significant first. */
    case FAN_FREQUENCY = 0x05;

    /** One duty for each of the three fan groups. */
    case FAN_DUTIES = 0x06;

    /** The low temperature, the high temperature, the hysteresis. */
    case FAN_THRESHOLDS = 0x07;

    /** 1 or 0. */
    case POWER_ON_CHECK = 0x08;

    /** The duty below the low temperature, between the two, above the high one. */
    case FAN_SPEEDS = 0x09;

    /** 1 or 0. */
    case FAN_POWER = 0x0A;

    /** The least duty and the most, for the mode that follows the Pi's own fan. */
    case FAN_FOLLOW_RANGE = 0x0B;

    /** 1 keeps the settings in flash. */
    case SAVE = 0xFF;
}
