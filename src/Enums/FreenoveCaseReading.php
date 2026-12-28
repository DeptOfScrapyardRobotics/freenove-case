<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/** The registers the expansion board answers reads on, each with the number of bytes it gives. Values are Freenove's. */
enum FreenoveCaseReading: int
{
    case FAN_POWER = 0xF0;
    case FAN_SPEEDS = 0xF1;
    case TACHOMETERS = 0xF2;
    case I2C_ADDRESS = 0xF3;
    /** Meant for one light's color. FNK0107 V1.0 answers zeros and turns the chosen light black, so this package reads ALL_LEDS. */
    case LED = 0xF4;
    case ALL_LEDS = 0xF5;
    case LED_MODE = 0xF6;
    case FAN_MODE = 0xF7;
    case FAN_FREQUENCY = 0xF8;
    case FAN_DUTIES = 0xF9;
    case FAN_FOLLOW_RANGE = 0xFA;
    case FAN_THRESHOLDS = 0xFB;
    case TEMPERATURE = 0xFC;
    case BRAND = 0xFD;
    case VERSION = 0xFE;

    /** How many bytes the board gives for it. */
    public function length(): int
    {
        return match ($this) {
            self::FAN_POWER, self::I2C_ADDRESS, self::LED_MODE, self::FAN_MODE, self::TEMPERATURE => 1,
            self::FAN_FOLLOW_RANGE => 2,
            self::FAN_SPEEDS, self::LED, self::FAN_DUTIES, self::FAN_THRESHOLDS => 3,
            self::FAN_FREQUENCY => 4,
            self::BRAND => 9,
            self::TACHOMETERS => FreenoveCaseLayout::TACHOMETERS->value * 2,
            self::VERSION => 14,
            self::ALL_LEDS => FreenoveCaseLayout::LEDS->value * 3,
        };
    }
}
