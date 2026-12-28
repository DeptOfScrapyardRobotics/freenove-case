<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Concerns;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseI2CAddress;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseLayout;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Transports\FreenoveCaseTransport;
use DeptOfScrapyardRobotics\Displays\SSD1306\Enums\SSD1306I2CAddress;
use DeptOfScrapyardRobotics\Displays\SSD1306\Enums\SSD1306Orientation;
use DeptOfScrapyardRobotics\Displays\SSD1306\SSD1306;
use Voyager\Vessel\ControlPanel;

/**
 * The i2c() factory the circuit catalog calls. Its parameters are the keys of a config/circuits/freenove-case.php
 * entry, so app('circuit')->conjure('freenove-case') builds a wired, booted case from the app's config alone. The
 * board and the OLED are on one bus: it is connected once, here or by the app before, and both share it.
 */
trait ConjuresFreenoveCase
{
    /**
     * @param  array{enabled?: bool, slave?: int, contrast?: int, invert_display?: bool}  $oled  whether the OLED is
     *                                                                                          built, its address, and the two settings of it a case leaves open. Its size and the way it scans are the
     *                                                                                          case's, and are not taken from config
     *
     * @throws FreenoveCaseException when the driver hands back no bus, or $oled holds a key that is not one of those
     */
    public static function i2c(
        string $driver,
        string|int $device,
        int $slave = FreenoveCaseI2CAddress::DEFAULT->value,
        array $oled = [],
        bool $boot_now = true,
    ): static {
        foreach (array_keys($oled) as $key) {
            if (! in_array($key, ['enabled', 'slave', 'contrast', 'invert_display'], true)) {
                throw FreenoveCaseException::notAnOledSetting((string) $key);
            }
        }

        $bus = ControlPanel::getInstance()->make('gpio.i2c')->driver($driver);
        $i2c = $bus->device($device, $slave) ?? $bus->connectTo($device)->register()->device($device, $slave);

        if (is_null($i2c)) {
            throw FreenoveCaseException::notConnected($driver, $device);
        }

        $panel = ($oled['enabled'] ?? true)
            ? SSD1306::i2c($driver, $device, $oled['slave'] ?? SSD1306I2CAddress::SAO_GROUNDED->value, static::glass($oled), false)
            : null;

        return new static(new FreenoveCaseTransport($i2c), $panel, $boot_now);
    }

    /**
     * The case's OLED as SSD1306Configuration's arguments: 128×64, scanning the way the case mounts it, with the
     * contrast and inversion config gave, if any.
     *
     * @param  array{contrast?: int, invert_display?: bool}  $oled
     * @return array<string, mixed>
     */
    protected static function glass(array $oled): array
    {
        return [
            'width' => FreenoveCaseLayout::OLED_WIDTH->value,
            'height' => FreenoveCaseLayout::OLED_HEIGHT->value,
            'orientation' => SSD1306Orientation::NORMAL,
            ...array_intersect_key($oled, ['contrast' => true, 'invert_display' => true]),
        ];
    }
}
