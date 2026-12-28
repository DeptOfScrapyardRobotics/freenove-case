<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanDuties;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanFollowRange;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanSpeeds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanTachometers;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanThresholds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\LedColor;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Concerns\ConjuresFreenoveCase;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FanMode;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseCommand;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseFirmware;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseLayout;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseReading;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\LedMode;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Transports\FreenoveCaseTransport;
use DeptOfScrapyardRobotics\Displays\SSD1306\SSD1306;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Actuator;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use GeneralPurposeIO\IntegratedCircuits\Bootable;

/**
 * A Freenove FNK0107 computer case for the Raspberry Pi 5: the expansion board that runs its fans and lights and
 * reports its temperature and fan speeds, and the SSD1306 OLED beside it on the same bus. conjure('freenove-case')
 * or the i2c() factory builds both from config.
 *
 * The board keeps its settings and acts on them by itself. Every getter here reads the board; nothing is cached but
 * the firmware version, which does not change while it runs.
 */
class FreenoveCase extends Bootable implements Actuator, Sensor
{
    use ConjuresFreenoveCase;

    private ?FreenoveCaseFirmware $firmware = null;

    public function __construct(
        protected readonly FreenoveCaseTransport $transport,
        protected readonly ?SSD1306 $oled = null,
        bool $boot_now = false,
    ) {
        parent::__construct($boot_now);
    }

    public function transport(): FreenoveCaseTransport
    {
        return $this->transport;
    }

    public function connected(): bool
    {
        return $this->hasBooted();
    }

    // --- the OLED ------------------------------------------------------------------------------------------------

    public function hasOled(): bool
    {
        return ! is_null($this->oled);
    }

    /**
     * The case's OLED, booted with the case.
     *
     * @throws FreenoveCaseException when the case was built without it
     */
    public function oled(): SSD1306
    {
        return $this->oled ?? throw FreenoveCaseException::noOled();
    }

    // --- identity ------------------------------------------------------------------------------------------------

    /** The maker the board names: FREENOVE. */
    public function brand(): string
    {
        return $this->text(FreenoveCaseReading::BRAND);
    }

    /** The version string as the board gives it, such as 20251015_V1.0. */
    public function version(): string
    {
        return $this->text(FreenoveCaseReading::VERSION);
    }

    /**
     * @throws FreenoveCaseException for a version this package does not know
     */
    public function firmware(): FreenoveCaseFirmware
    {
        return $this->firmware ??= FreenoveCaseFirmware::tryFrom($version = $this->version())
            ?? throw FreenoveCaseException::unknownFirmware($version);
    }

    /** The address the board says it answers at. */
    public function address(): int
    {
        return $this->byte(FreenoveCaseReading::I2C_ADDRESS);
    }

    // --- lights --------------------------------------------------------------------------------------------------

    public function ledMode(): LedMode
    {
        return LedMode::tryFrom($mode = $this->byte(FreenoveCaseReading::LED_MODE))
            ?? throw FreenoveCaseException::unknownValue('LED mode', $mode);
    }

    public function setLedMode(LedMode $mode): void
    {
        $this->transport->write(FreenoveCaseCommand::LED_MODE, chr($mode->value));
    }

    /**
     * One light's color, taken from a read of all six: the board's own register for one light answers zeros and
     * turns the light black when asked.
     *
     * @param  int  $led  0 to 5
     *
     * @throws FreenoveCaseException for a light the case does not have
     */
    public function led(int $led): LedColor
    {
        $this->ensureLed($led);

        return $this->leds()[$led];
    }

    /**
     * Gives one light its color. It shows in LedMode::FIXED.
     *
     * @param  int  $led  0 to 5
     *
     * @throws FreenoveCaseException for a light the case does not have
     */
    public function setLed(int $led, LedColor $color): void
    {
        $this->ensureLed($led);
        $this->transport->write(FreenoveCaseCommand::LED, chr($led).$color->toBytes());
    }

    /** @return list<LedColor> light 0 first */
    public function leds(): array
    {
        return array_map(LedColor::fromBytes(...), str_split($this->transport->read(FreenoveCaseReading::ALL_LEDS), 3));
    }

    /** Gives every light one color. */
    public function setLeds(LedColor $color): void
    {
        $this->transport->write(FreenoveCaseCommand::ALL_LEDS, $color->toBytes());
    }

    // --- fans ----------------------------------------------------------------------------------------------------

    public function fanMode(): FanMode
    {
        return FanMode::tryFrom($mode = $this->byte(FreenoveCaseReading::FAN_MODE))
            ?? throw FreenoveCaseException::unknownValue('fan mode', $mode);
    }

    public function setFanMode(FanMode $mode): void
    {
        $this->transport->write(FreenoveCaseCommand::FAN_MODE, chr($mode->value));
    }

    /** Whether the fans have power at all. */
    public function fanPower(): bool
    {
        return $this->byte(FreenoveCaseReading::FAN_POWER) !== 0;
    }

    public function setFanPower(bool $on): void
    {
        $this->transport->write(FreenoveCaseCommand::FAN_POWER, chr((int) $on));
    }

    /** The fans' PWM frequency. */
    public function fanFrequency(): int
    {
        return unpack('V', $this->transport->read(FreenoveCaseReading::FAN_FREQUENCY))[1];
    }

    /**
     * @param  int  $frequency  100 to 1 000 000, as Freenove bounds it; the board ships at 50 000
     *
     * @throws FreenoveCaseException for a frequency outside that
     */
    public function setFanFrequency(int $frequency): void
    {
        FreenoveCaseException::ensureBetween('fan frequency', $frequency, 100, 1_000_000);
        $this->transport->write(FreenoveCaseCommand::FAN_FREQUENCY, pack('V', $frequency));
    }

    /**
     * The duty each fan group runs at now: in FanMode::MANUAL what was set, in the other modes what the board chose.
     * The board works it out about once a second, so a change of mode or setting shows here up to a second later.
     */
    public function fanDuties(): FanDuties
    {
        return FanDuties::fromBytes($this->transport->read(FreenoveCaseReading::FAN_DUTIES));
    }

    /** The duties FanMode::MANUAL runs the fan groups at. */
    public function setFanDuties(FanDuties $duties): void
    {
        $this->transport->write(FreenoveCaseCommand::FAN_DUTIES, $duties->toBytes());
    }

    public function fanThresholds(): FanThresholds
    {
        return FanThresholds::fromBytes($this->transport->read(FreenoveCaseReading::FAN_THRESHOLDS));
    }

    /** The temperatures FanMode::CASE_TEMPERATURE changes speed at. Below the low one, less the hysteresis, the fans stop. */
    public function setFanThresholds(FanThresholds $thresholds): void
    {
        $this->transport->write(FreenoveCaseCommand::FAN_THRESHOLDS, $thresholds->toBytes());
    }

    public function fanSpeeds(): FanSpeeds
    {
        return FanSpeeds::fromBytes($this->transport->read(FreenoveCaseReading::FAN_SPEEDS));
    }

    /** The three duties FanMode::CASE_TEMPERATURE chooses between. */
    public function setFanSpeeds(FanSpeeds $speeds): void
    {
        $this->transport->write(FreenoveCaseCommand::FAN_SPEEDS, $speeds->toBytes());
    }

    public function fanFollowRange(): FanFollowRange
    {
        return FanFollowRange::fromBytes($this->transport->read(FreenoveCaseReading::FAN_FOLLOW_RANGE));
    }

    /** The duties FanMode::PI_FAN maps the Pi's own fan signal onto. */
    public function setFanFollowRange(FanFollowRange $range): void
    {
        $this->transport->write(FreenoveCaseCommand::FAN_FOLLOW_RANGE, $range->toBytes());
    }

    /** Has the board run its check of the fans when it powers on, or not. The board has no register to read it back. */
    public function setPowerOnCheck(bool $on): void
    {
        $this->transport->write(FreenoveCaseCommand::POWER_ON_CHECK, chr((int) $on));
    }

    // --- readings ------------------------------------------------------------------------------------------------

    /** The case's own temperature sensor, in whole degrees Celsius. */
    public function temperature(): int
    {
        return $this->byte(FreenoveCaseReading::TEMPERATURE);
    }

    /**
     * The speed of each of the five fan connectors, in turns a minute, in steps of 60. The board hands out the count
     * it finished before the last time it was asked, so after a pause the first answer is that old; ask again 200 ms
     * later for the speed now. A fan takes about two seconds to reach a new duty.
     */
    public function tachometers(): FanTachometers
    {
        return FanTachometers::fromBytes($this->transport->read(FreenoveCaseReading::TACHOMETERS));
    }

    // --- keeping -------------------------------------------------------------------------------------------------

    /** Has the board keep the settings it has now in flash, to start with them at its next power-on. */
    public function save(): void
    {
        $this->transport->write(FreenoveCaseCommand::SAVE, "\x01");
    }

    /** Releases the OLED. The bus connection belongs to its driver and stays open; the board goes on as it was set. */
    public function close(): void
    {
        $this->oled?->close();
    }

    /**
     * Reads the maker and the version, and refuses a device that is not an FNK0107 board before anything is written
     * to it. Then boots the OLED.
     *
     * @throws FreenoveCaseException when no FNK0107 board answers
     */
    protected function _boot(): void
    {
        if (($brand = $this->brand()) !== 'FREENOVE') {
            throw FreenoveCaseException::notFreenove($brand);
        }

        if (! ($firmware = $this->firmware())->supported()) {
            throw FreenoveCaseException::unsupportedBoard($firmware);
        }

        $this->oled?->boot();
    }

    private function byte(FreenoveCaseReading $register): int
    {
        return ord($this->transport->read($register));
    }

    /** A register of text: ASCII, padded with zero bytes. */
    private function text(FreenoveCaseReading $register): string
    {
        return rtrim($this->transport->read($register), "\0");
    }

    private function ensureLed(int $led): void
    {
        FreenoveCaseException::ensureBetween('LED', $led, 0, FreenoveCaseLayout::LEDS->value - 1);
    }
}
