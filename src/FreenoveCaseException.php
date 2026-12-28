<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseFirmware;
use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use Throwable;

/** Every refusal of the case's expansion board. */
class FreenoveCaseException extends CircuitException
{
    public static function refused(string $what): static
    {
        return new static("Freenove case {$what}: the bus did not take it. Check the board's power, its cable and its address.");
    }

    public static function busCannotSend(string $bus, Throwable $previous): static
    {
        return new static("Freenove case cannot talk on its bus [{$bus}]: {$previous->getMessage()}", previous: $previous);
    }

    public static function wrongLength(string $what, int $expected, int $actual): static
    {
        return new static("Freenove case {$what} is {$expected} bytes; got {$actual}.");
    }

    public static function notFreenove(string $brand): static
    {
        return new static("The device at the case's address names its maker [{$brand}], not [FREENOVE]. Another device may be answering there.");
    }

    public static function unknownFirmware(string $version): static
    {
        return new static("Freenove case firmware [{$version}] is not one this package knows. It knows the FNK0107 board's ".FreenoveCaseFirmware::FNK0107_V1_0->value.' and '.FreenoveCaseFirmware::FNK0107_V2_1->value.'.');
    }

    public static function unsupportedBoard(FreenoveCaseFirmware $firmware): static
    {
        return new static("The board answers as an {$firmware->board()} [{$firmware->value}]. Its registers are not the FNK0107's, and this package drives the FNK0107 only.");
    }

    public static function unknownValue(string $what, int $value): static
    {
        return new static(sprintf('Freenove case %s reads 0x%02X, which is none this package knows.', $what, $value));
    }

    public static function noOled(): static
    {
        return new static("This case was built without its OLED: the config's oled.enabled is off.");
    }

    public static function notAnOledSetting(string $key): static
    {
        return new static("The case's oled config has no [{$key}]. It takes enabled, slave, contrast and invert_display; the OLED's size and the way it scans are the case's own.");
    }

    public static function notConnected(string $driver, string|int $device): static
    {
        return new static("Freenove case could not get an I2C connection from driver [{$driver}] on device [{$device}].");
    }

    public static function outOfOrder(string $what, string $lesser, int $lesser_value, string $greater, int $greater_value): static
    {
        return new static("Freenove case {$what}: {$lesser} {$lesser_value} is above {$greater} {$greater_value}.");
    }

    /** @throws static when $value is outside $least to $most */
    public static function ensureBetween(string $what, int $value, int $least, int $most): void
    {
        if ($value < $least || $value > $most) {
            throw new static("Freenove case {$what} {$value} is outside {$least} to {$most}.");
        }
    }
}
