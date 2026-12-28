<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/** What decides the fans' speed. The board keeps to it on its own once set. */
enum FanMode: int
{
    case OFF = 0;

    /** The duties given with setFanDuties(). */
    case MANUAL = 1;

    /**
     * The case's own temperature against the thresholds: stopped below the low one, the low speed around it, the
     * middle speed between the two, the high speed around the high one, full above it. FanThresholds has the bands.
     */
    case CASE_TEMPERATURE = 2;

    /** The Pi's own fan signal, mapped evenly onto the follow range. */
    case PI_FAN = 3;
}
