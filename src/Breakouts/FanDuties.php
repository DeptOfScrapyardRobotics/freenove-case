<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

/**
 * The duty of each fan group, 0 (stopped) to 255 (full): group one is fans 1 and 2, group two fans 3 and 4, group
 * three the fifth fan connector.
 */
final readonly class FanDuties
{
    /** @throws FreenoveCaseException for a duty outside 0 to 255 */
    public function __construct(
        public int $one = 0,
        public int $two = 0,
        public int $three = 0,
    ) {
        foreach (['one' => $one, 'two' => $two, 'three' => $three] as $group => $duty) {
            FreenoveCaseException::ensureBetween("fan group {$group} duty", $duty, 0, 255);
        }
    }

    /** The same duty for every group. */
    public static function all(int $duty): static
    {
        return new static($duty, $duty, $duty);
    }

    /** @throws FreenoveCaseException unless it is given three bytes */
    public static function fromBytes(string $bytes): static
    {
        if (strlen($bytes) !== 3) {
            throw FreenoveCaseException::wrongLength('fan duties', 3, strlen($bytes));
        }

        return new static(ord($bytes[0]), ord($bytes[1]), ord($bytes[2]));
    }

    public function toBytes(): string
    {
        return chr($this->one).chr($this->two).chr($this->three);
    }
}
