<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/** What the board does with its lights on its own. Names are Freenove's. */
enum LedMode: int
{
    case OFF = 0;

    /** Each light holds the color it was given. */
    case FIXED = 1;

    case FOLLOWING = 2;
    case BREATHING = 3;
    case RAINBOW = 4;
}
