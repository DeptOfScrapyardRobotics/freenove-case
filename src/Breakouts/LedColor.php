<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

/** One light's color, each part 0 to 255, in the order the board takes them: red, green, blue. */
final readonly class LedColor
{
    /** @throws FreenoveCaseException for a part outside 0 to 255 */
    public function __construct(
        public int $red = 0,
        public int $green = 0,
        public int $blue = 0,
    ) {
        foreach (['red' => $red, 'green' => $green, 'blue' => $blue] as $part => $value) {
            FreenoveCaseException::ensureBetween("LED {$part}", $value, 0, 255);
        }
    }

    /** @throws FreenoveCaseException unless it is given three bytes */
    public static function fromBytes(string $bytes): static
    {
        if (strlen($bytes) !== 3) {
            throw FreenoveCaseException::wrongLength('LED color', 3, strlen($bytes));
        }

        return new static(ord($bytes[0]), ord($bytes[1]), ord($bytes[2]));
    }

    public function toBytes(): string
    {
        return chr($this->red).chr($this->green).chr($this->blue);
    }
}
