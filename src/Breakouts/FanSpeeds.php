<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

/**
 * The three duties of FanMode::CASE_TEMPERATURE, 0 to 255: around the low threshold, between the two, around the
 * high one. Below the low one the fans stop and above the high one they run at 255; FanThresholds has the bands.
 */
final readonly class FanSpeeds
{
    /** @throws FreenoveCaseException for a duty outside 0 to 255 */
    public function __construct(
        public int $low = 75,
        public int $middle = 125,
        public int $high = 175,
    ) {
        foreach (['low' => $low, 'middle' => $middle, 'high' => $high] as $part => $duty) {
            FreenoveCaseException::ensureBetween("fan {$part} speed", $duty, 0, 255);
        }
    }

    /** @throws FreenoveCaseException unless it is given three bytes */
    public static function fromBytes(string $bytes): static
    {
        if (strlen($bytes) !== 3) {
            throw FreenoveCaseException::wrongLength('fan speeds', 3, strlen($bytes));
        }

        return new static(ord($bytes[0]), ord($bytes[1]), ord($bytes[2]));
    }

    public function toBytes(): string
    {
        return chr($this->low).chr($this->middle).chr($this->high);
    }
}
