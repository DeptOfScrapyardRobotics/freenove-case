<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

/** The least and the most duty, 0 to 255, the Pi's own fan signal is mapped onto in FanMode::PI_FAN. */
final readonly class FanFollowRange
{
    /** @throws FreenoveCaseException for a duty outside 0 to 255, or a least above the most */
    public function __construct(
        public int $least = 0,
        public int $most = 255,
    ) {
        FreenoveCaseException::ensureBetween('fan follow range least', $least, 0, 255);
        FreenoveCaseException::ensureBetween('fan follow range most', $most, 0, 255);

        if ($least > $most) {
            throw FreenoveCaseException::outOfOrder('fan follow range', 'least', $least, 'most', $most);
        }
    }

    /** @throws FreenoveCaseException unless it is given two bytes */
    public static function fromBytes(string $bytes): static
    {
        if (strlen($bytes) !== 2) {
            throw FreenoveCaseException::wrongLength('fan follow range', 2, strlen($bytes));
        }

        return new static(ord($bytes[0]), ord($bytes[1]));
    }

    public function toBytes(): string
    {
        return chr($this->least).chr($this->most);
    }
}
