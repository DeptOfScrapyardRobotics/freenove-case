# freenove-case

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/freenove-case.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/freenove-case)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/freenove-case.svg)](LICENSE)

Drive a Freenove FNK0107 computer case for the Raspberry Pi 5 from PHP, over I2C with the ScrapyardIO GPIO framework.

`dept-of-scrapyard-robotics/freenove-case` gives you the case as one object. Its expansion board runs the fans and the lights and reports the case temperature and the fan speeds. Its OLED is an [`SSD1306`](https://github.com/DeptOfScrapyardRobotics/ssd1306) on the same bus, booted with the case and handed out by `oled()`.

```
ext-posi, ext-chardev                  1:1 system calls
  → microscrap/scrapyard-linux         the `native` driver
    → scrapyard-io/framework           protocol managers, transports, the circuit catalog
      → dept-of-scrapyard-robotics/ssd1306        the OLED
        → dept-of-scrapyard-robotics/freenove-case   ← this package
```

It drives the FNK0107 board (firmware `20251015_V1.0` and `20251125_V2.1`). The older FNK0100 board answers at the same address with other registers, and is refused at boot by name.

## Requirements

- PHP 8.4.27+ or 8.5.12+
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components `gpio/i2c` and `gpio/integrated-circuits`
- An adapter: `microscrap/scrapyard-linux` (driver `native`, i2c-dev)
- I2C enabled on the Pi, and a user in the `i2c` group

## Installation

```bash
composer require dept-of-scrapyard-robotics/freenove-case
php computer vendor:publish --tag=freenove-case-config
```

The service provider is discovered automatically. It merges the config under `circuits.freenove-case` and registers `freenove-case` with the circuit catalog. The published `config/circuits/freenove-case.php` has `driver => 'none'` until you fill in your bus.

## Quick start

```php
// config/circuits/freenove-case.php
return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => ['driver' => 'native', 'device' => 1],
    ],
];
```

```php
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\LedColor;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FanMode;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\LedMode;

$case = app('circuit')->conjure('freenove-case');   // the board checked, the OLED booted

echo $case->temperature(), " C\n";                   // 41
print_r($case->tachometers()->speeds);               // [2640, 3300, 2580, 2760, 0]

$case->setLedMode(LedMode::FIXED);
$case->setLeds(new LedColor(0, 40, 0));

$case->setFanMode(FanMode::CASE_TEMPERATURE);

$case->oled()->transmit(0, 0, $frame);               // 1024 bytes, one bit a pixel
```

Boot reads the board's maker and version and writes nothing to it. A device that does not answer `FREENOVE`, an FNK0100 board, or firmware this package does not know throws a `FreenoveCaseException` before the OLED is touched.

## Connecting

`conjure()` calls the `i2c()` factory with the keys of the config entry:

| Key | Default | Meaning |
|---|---|---|
| `driver` | `'none'` | `native` on Linux |
| `device` | `''` | the bus number: 1 on a Pi 5's header |
| `slave` | `0x21` | the expansion board's address |
| `oled.enabled` | `true` | off builds a case with no OLED |
| `oled.slave` | `0x3C` | the OLED's address |
| `oled.contrast` | `191` | 0 to 255 |
| `oled.invert_display` | `false` | lit pixels dark, dark pixels lit |
| `boot_now` | `true` | off leaves `boot()` to you |

The board and the OLED share one bus. The factory connects it if your app has not, and both use that one connection.

The OLED's size (128×64) and the way it scans are the case's own, so config does not take them: any other `oled` key, such as `width` or `orientation`, throws. Contrast and inversion can also be changed on the running panel (`$case->oled()->contrast = 64`).

## Lights

The case holds a color for six lights, numbered 0 to 5.

```php
$case->setLedMode(LedMode::RAINBOW);        // OFF, FIXED, FOLLOWING, BREATHING, RAINBOW
$case->setLed(2, new LedColor(255, 0, 0));  // one light
$case->setLeds(new LedColor(0, 0, 50));     // all six
$case->leds();                              // list<LedColor>, light 0 first
$case->led(2);                              // one of them
```

Colors show in `FIXED`. `led()` takes its answer from a read of all six: the board's own register for one light answers zeros and turns that light black when asked.

## Fans

The board has three fan groups and five tachometers. Group one is fans 1 and 2, group two is fans 3 and 4, and group three is the fifth fan connector.

```php
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanDuties;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanFollowRange;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanSpeeds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanThresholds;

$case->setFanMode(FanMode::MANUAL);
$case->setFanDuties(new FanDuties(255, 70, 0));     // 0 stopped, 255 full

$case->setFanMode(FanMode::CASE_TEMPERATURE);
$case->setFanThresholds(new FanThresholds(low: 30, high: 45, hysteresis: 3));
$case->setFanSpeeds(new FanSpeeds(low: 75, middle: 125, high: 175));

$case->setFanMode(FanMode::PI_FAN);                 // follow the Pi's own fan
$case->setFanFollowRange(new FanFollowRange(least: 0, most: 255));

$case->setFanPower(false);                          // cut the fans' power
$case->setFanFrequency(25_000);                     // 100 to 1 000 000; ships at 50 000
```

| `FanMode` | What decides the speed |
|---|---|
| `OFF` | Nothing: the fans stop |
| `MANUAL` | The duties you set |
| `CASE_TEMPERATURE` | The case's own sensor against the thresholds |
| `PI_FAN` | The Pi's own fan signal, mapped evenly onto the follow range |

The board keeps to its mode by itself, with or without a program talking to it.

### Case-temperature mode

Measured on an FNK0107 V1.0 board, with `hysteresis` as the width, in degrees either side of a threshold, of the band that threshold's speed is used in:

| Case temperature | Fans |
|---|---|
| below `low - hysteresis` | stopped |
| within `hysteresis` of `low` | the low speed |
| between the two bands | the middle speed |
| within `hysteresis` of `high` | the high speed |
| above `high + hysteresis` | full (255), whatever the high speed is |

A band's edge is a degree or two later on the way in than on the way out. With a hysteresis of 0 there are no bands: stopped below `low`, the middle speed up to `high`, full from there.

**The fans stop below the low band.** Set `low` under the coolest your case runs if you want them always turning.

## Readings

```php
$case->temperature();            // whole degrees Celsius
$case->tachometers()->fan(1);    // turns a minute, in steps of 60; fans 1 to 5
$case->fanDuties();              // what each group runs at now, in any mode
```

- **Tachometers are one answer behind after a pause.** The board hands out the count it finished before the last time it was asked. After a quiet bus, read once, wait 200 ms and read again. A fan takes about two seconds to reach a new duty.
- **Duties follow about a second behind.** The board works out its duties about once a second, so a change of mode or setting shows in `fanDuties()` up to a second later.

## Keeping settings

```php
$case->save();   // the board keeps what it has now in flash, for its next power-on
```

Everything you set takes effect at once and lasts until the board loses power. `save()` makes it the board's starting point.

## Identity

```php
$case->brand();      // FREENOVE
$case->version();    // 20251015_V1.0
$case->firmware();   // FreenoveCaseFirmware::FNK0107_V1_0
$case->address();    // 0x21
```

The board has a register that moves it to another address. This package names it (`FreenoveCaseCommand::I2C_ADDRESS`) and never writes it.

## Errors

Every refusal is a `FreenoveCaseException`, which is a `CircuitException`. A read or write the bus does not take throws; nothing is answered in its place. A mode the board reports that this package has no name for throws too.

## Testing

```bash
composer update --prefer-stable
vendor/bin/pest
```

The suite runs on a model of the board behind a fake bus and touches no hardware.

## License

MIT. See [LICENSE](LICENSE).
