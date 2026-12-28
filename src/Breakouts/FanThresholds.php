<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

/**
 * The two case temperatures, in whole degrees Celsius, FanMode::CASE_TEMPERATURE works from, and the hysteresis: the
 * width, in degrees either side of each, of the band its speed is used in. As an FNK0107 V1.0 board does it:
 *
 *   below low - hysteresis         stopped
 *   within hysteresis of low       the low speed
 *   between the two bands          the middle speed
 *   within hysteresis of high      the high speed
 *   above high + hysteresis        full, 255, whatever the high speed is
 *
 * A band's edge is a degree or two later on the way in than on the way out. With no hysteresis there are no bands:
 * stopped below low, the middle speed up to high, full from there.
 */
final readonly class FanThresholds
{
    /** @throws FreenoveCaseException for a value outside 0 to 255, or a low above the high */
    public function __construct(
        public int $low = 30,
        public int $high = 50,
        public int $hysteresis = 3,
    ) {
        foreach (['low' => $low, 'high' => $high, 'hysteresis' => $hysteresis] as $part => $value) {
            FreenoveCaseException::ensureBetween("fan threshold {$part}", $value, 0, 255);
        }

        if ($low > $high) {
            throw FreenoveCaseException::outOfOrder('fan thresholds', 'low', $low, 'high', $high);
        }
    }

    /** @throws FreenoveCaseException unless it is given three bytes */
    public static function fromBytes(string $bytes): static
    {
        if (strlen($bytes) !== 3) {
            throw FreenoveCaseException::wrongLength('fan thresholds', 3, strlen($bytes));
        }

        return new static(ord($bytes[0]), ord($bytes[1]), ord($bytes[2]));
    }

    public function toBytes(): string
    {
        return chr($this->low).chr($this->high).chr($this->hysteresis);
    }
}
