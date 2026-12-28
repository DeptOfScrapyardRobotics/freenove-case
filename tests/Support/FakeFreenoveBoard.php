<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support;

/**
 * The FNK0107 expansion board's registers as Freenove's code and a V1.0 board on the bench describe them: a write
 * lands on a low register, and what it set is read from a high one. Where the two differ it is the board: a light's
 * number alone on 0x01 turns the light black, and 0xF4 answers zeros. It starts as the board ships. Everything it is
 * sent and asked is kept in $log.
 */
final class FakeFreenoveBoard
{
    /** Off the bus: every transaction is refused. */
    public bool $present = true;

    public string $brand = 'FREENOVE';

    public string $version = '20251015_V1.0';

    public int $address = 0x21;

    /** @var list<string> three bytes a light */
    public array $leds;

    public int $led_mode = 4;

    public int $fan_mode = 3;

    public int $fan_frequency = 50_000;

    public string $fan_duties = "\x00\x00\x00";

    public string $fan_thresholds = "\x1E\x32\x03";

    public string $fan_speeds = "\x4B\x7D\xAF";

    public string $fan_follow_range = "\x00\x96";

    public int $fan_power = 1;

    public int $power_on_check = 1;

    public int $temperature = 39;

    /** @var list<int> */
    public array $tachometers = [2640, 3300, 2580, 2760, 0];

    public int $saves = 0;

    /** A write register the board answers with a NACK, or null. */
    public ?int $refuses = null;

    /** How many bytes it gives for a read, when not the number asked for. */
    public ?int $short_reads = null;

    /** @var list<string> */
    public array $log = [];

    public function __construct()
    {
        $this->leds = array_fill(0, 6, "\x00\x00\x32");
    }

    public function log(string $line): void
    {
        $this->log[] = $line;
    }

    /** @return bool whether the board took it */
    public function write(int $register, string $bytes): bool
    {
        if ($bytes !== '') {
            $this->log(sprintf('write 0x%02X %s', $register, bin2hex($bytes)));
        }

        if ($register === $this->refuses) {
            return false;
        }

        match (true) {
            $bytes === '' => null,
            $register === 0x01 && strlen($bytes) === 1 => $this->leds[ord($bytes)] = "\x00\x00\x00",
            $register === 0x01 => $this->leds[ord($bytes[0])] = substr($bytes, 1, 3),
            $register === 0x02 => $this->leds = array_fill(0, 6, $bytes),
            $register === 0x03 => $this->led_mode = ord($bytes),
            $register === 0x04 => $this->fan_mode = ord($bytes),
            $register === 0x05 => $this->fan_frequency = unpack('V', $bytes)[1],
            $register === 0x06 => $this->fan_duties = $bytes,
            $register === 0x07 => $this->fan_thresholds = $bytes,
            $register === 0x08 => $this->power_on_check = ord($bytes),
            $register === 0x09 => $this->fan_speeds = $bytes,
            $register === 0x0A => $this->fan_power = ord($bytes),
            $register === 0x0B => $this->fan_follow_range = $bytes,
            $register === 0xFF => $this->saves += ord($bytes),
            default => null,
        };

        return true;
    }

    public function read(int $register, int $length): string
    {
        $this->log(sprintf('read 0x%02X %d', $register, $length));

        $bytes = match ($register) {
            0xF0 => chr($this->fan_power),
            0xF1 => $this->fan_speeds,
            0xF2 => pack('v*', ...$this->tachometers),
            0xF3 => chr($this->address),
            0xF4 => "\x00\x00\x00",
            0xF5 => implode('', $this->leds),
            0xF6 => chr($this->led_mode),
            0xF7 => chr($this->fan_mode),
            0xF8 => pack('V', $this->fan_frequency),
            0xF9 => $this->fan_duties,
            0xFA => $this->fan_follow_range,
            0xFB => $this->fan_thresholds,
            0xFC => chr($this->temperature),
            0xFD => str_pad($this->brand, 9, "\0"),
            0xFE => str_pad($this->version, 14, "\0"),
            default => '',
        };

        return substr(str_pad($bytes, $length, "\0"), 0, $this->short_reads ?? $length);
    }
}
