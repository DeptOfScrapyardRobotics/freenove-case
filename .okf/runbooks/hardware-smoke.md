---
type: Runbook
title: Hardware smoke
description: Proving the package on an FNK0107 case on a Raspberry Pi 5 with a scratch project booted through the real providers; the checks, and what was proven.
tags: [hardware, smoke, raspberry-pi, i2c, fans, leds, oled]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-27T07:30:00Z }
sources:
  - id: case
    resource: src/FreenoveCase.php
    title: FreenoveCase
---

# Rule

The suite stays hardware-free. The case is proven by a scratch project outside this repo, never committed here. Fans and readings prove themselves through the tachometers. Lights and the OLED are proven only when someone watched them: a run with no eyes on it proves the bus took the bytes and the board read them back.

# Bench

Raspberry Pi 5 (`fnk`) in an FNK0107 case with the 4.3-inch screen, Debian 13, kernel 6.18, I2C bus 1 at 1 MHz: the board at `0x21` (firmware `20251015_V1.0`), the OLED at `0x3C`. Four fans on connectors 1 to 4, none on the fifth. PHP from apt (`/usr/bin/php8.4-zts`) with `php8.4-zts-chardev`, `-drm`, `-gpiod`, `-posi` from the php-io-extensions repository; `/usr/local/bin/php` on that machine is an older build with 0.11 extensions and is not the one to use.

# Scratch project

A Composer project on the Pi: this package by path repository (`symlink` false), `microscrap/scrapyard-linux`, `gpio/i2c`, `venusian-voyager/config`, `venusian-voyager/contracts`, everything else from Packagist. Boot like an app: a stub `FrameworkCore` container with `config` (`driver` `native`, `device` 1), then `register()` and `boot()` of `I2CServiceProvider`, `SPIServiceProvider`, `UARTServiceProvider`, `DigitalIOServiceProvider`, `PWMServiceProvider`, `MemoryServiceProvider`, `IntegratedCircuitsServiceProvider`, `ScrapyardLinuxServiceProvider`, `SSD1306ServiceProvider`, `FreenoveCaseServiceProvider`. Define `config()` over the container's repository. Then `app('circuit')->conjure('freenove-case')`.

A changed package copied over the path repository is not picked up by `composer update` when its version is the same: copy `src` over `vendor/dept-of-scrapyard-robotics/freenove-case` too.

# Checks

Read every setting first and put every one back in a `finally`.

1. `conjure()`, timed; brand, version, firmware, address; every getter.
2. Every reading register 100 times: refusals, time.
3. Each `LedMode` set and read back. `FIXED`, all one color, then a different color on each light: `leds()` and `led()` for each agree. Someone watches the lights.
4. `MANUAL`: all 255, all 70, each group alone at 255 with the others at 70, all 0; a tachometer sample a second for 12 s each. `setFanPower(false)`, then on.
5. Frequency, thresholds, speeds and follow range written and read back.
6. `CASE_TEMPERATURE` with thresholds placed around the case's temperature so it falls below, in and above each band; `PI_FAN` against the Pi's `pwm1`; `OFF`.
7. `save()`, then every register read straight after.
8. A frame on the OLED that no turn of makes look like another (a border, a block F top left, a wedge bottom right), timed. Someone watches the glass.

# Proven

| Date | Bench | Result |
|---|---|---|
| 2026-12-27 | fnk Pi 5, I2C 1 at 1 MHz, 0.12.0, native, PHP 8.4.28 ZTS | `FREENOVE`, `20251015_V1.0`, `0x21`; boot with the OLED 8 ms, 90 ms on a cold start. 1 400 reads, none refused, median 0.30 ms, slowest 1.36 ms. Every `LedMode` and `FanMode` read back as set. Six lights each given its own color read back right together and singly. Group one drove fans 1 and 2, group two fans 3 and 4, group three nothing fitted; 255 gave 5 600 to 6 800 turns a minute, 70 gave 1 200 to 1 400, 0 and power off gave 0. Frequency 100, 25 000 and 1 000 000, thresholds, speeds and follow range read back as written. Case-temperature bands and the Pi's-fan map as [the board](/board.md) records. Six saves: 0.1 to 0.3 ms, every register right straight after. OLED frame 14.3 ms, 20 in a row. Every setting was put back. |

Not proven in that run: nobody watched the lights, so the look of each `LedMode` and the order of the lights around the case are unconfirmed. The frame of check 8 was left on the glass with `ROTATED_180`; Angel looked afterward and the F was upside down, so the package fixes `NORMAL`; the frame sent again that way he confirmed upright: the F top left, the wedge bottom right. A saved setting surviving a power cut, a fan on the fifth connector and firmware V2.1 were not run.

The first version of `led()` did what Freenove's code does and turned each light it read black; the run that found it put the lights back. It reads `ALL_LEDS` since.
