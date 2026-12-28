<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseLayout;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

/** The speed the board measures for each of its five fan connectors, in turns a minute; 0 for one that is stopped or has no fan. */
final readonly class FanTachometers
{
    /** @param  list<int>  $speeds  fan 1 first */
    private function __construct(public array $speeds) {}

    /**
     * Five 16-bit counts, least significant byte first.
     *
     * @throws FreenoveCaseException unless it is given ten bytes
     */
    public static function fromBytes(string $bytes): static
    {
        $expected = FreenoveCaseLayout::TACHOMETERS->value * 2;

        if (strlen($bytes) !== $expected) {
            throw FreenoveCaseException::wrongLength('fan tachometers', $expected, strlen($bytes));
        }

        return new static(array_values(unpack('v*', $bytes)));
    }

    /**
     * @param  int  $fan  1 to 5
     *
     * @throws FreenoveCaseException for a fan the board has no connector for
     */
    public function fan(int $fan): int
    {
        FreenoveCaseException::ensureBetween('fan', $fan, 1, FreenoveCaseLayout::TACHOMETERS->value);

        return $this->speeds[$fan - 1];
    }

    public function toBytes(): string
    {
        return pack('v*', ...$this->speeds);
    }
}
