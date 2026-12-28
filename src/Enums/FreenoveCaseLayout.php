<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/** How many of each thing the FNK0107 board drives or reports, and the size of the case's OLED. */
enum FreenoveCaseLayout: int
{
    /** Lights it holds a color for, numbered from 0. */
    case LEDS = 6;

    /** Duties it takes: fans 1 and 2, fans 3 and 4, the fifth fan connector. */
    case FAN_GROUPS = 3;

    /** Fan speeds it reports, numbered from 1. */
    case TACHOMETERS = 5;

    case OLED_WIDTH = 128;
    case OLED_HEIGHT = 64;
}
