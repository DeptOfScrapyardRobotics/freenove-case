---
type: Reference
title: The FNK0107 expansion board
description: Its I2C registers and byte layouts, from Freenove's code, and how a V1.0 board on the bench behaves where the code and docs are silent or wrong.
tags: [registers, i2c, fans, leds, tachometer, temperature, firmware]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-27T07:30:00Z }
sources:
  - id: freenove
    resource: https://github.com/Freenove/Freenove_Computer_Case_Kit_Pro_for_Raspberry_Pi/blob/main/Code/api_expansion.py
    title: Freenove's api_expansion.py (CC BY-NC-SA; facts taken, no code)
  - id: docs
    resource: https://docs.freenove.com/projects/fnk0107/en/latest/
    title: Freenove FNK0107 documentation
  - id: commands
    resource: src/Enums/FreenoveCaseCommand.php
    title: FreenoveCaseCommand
  - id: readings
    resource: src/Enums/FreenoveCaseReading.php
    title: FreenoveCaseReading
  - id: bench
    resource: runbooks/hardware-smoke.md
    title: Hardware smoke
---

# The board

I2C, `0x21`, on the Pi's bus 1. Its microcontroller is not named anywhere. A write goes to a low register; what it set is read from a high one. Freenove's code reads with a repeated START and so does this package.[^freenove]

# Registers

| Write | Read | Bytes | What |
|---|---|---|---|
| `0x00` I2C_ADDRESS | `0xF3` (1) | `0xAA 0xBB` address | moves the board; never written here |
| `0x01` LED | `0xF4` (3) | number, r, g, b | one light, 0 to 5 |
| `0x02` ALL_LEDS | `0xF5` (18) | r, g, b | every light; the read is six triplets |
| `0x03` LED_MODE | `0xF6` (1) | 0 off, 1 fixed, 2 following, 3 breathing, 4 rainbow | |
| `0x04` FAN_MODE | `0xF7` (1) | 0 off, 1 manual, 2 case temperature, 3 the Pi's fan | |
| `0x05` FAN_FREQUENCY | `0xF8` (4) | 32 bits, least significant byte first | 100 to 1 000 000; ships 50 000 |
| `0x06` FAN_DUTIES | `0xF9` (3) | groups one, two, three | 0 to 255 |
| `0x07` FAN_THRESHOLDS | `0xFB` (3) | low, high, hysteresis | °C |
| `0x08` POWER_ON_CHECK | none | 1 or 0 | |
| `0x09` FAN_SPEEDS | `0xF1` (3) | low, middle, high | duties |
| `0x0A` FAN_POWER | `0xF0` (1) | 1 or 0 | |
| `0x0B` FAN_FOLLOW_RANGE | `0xFA` (2) | least, most | duties |
| none | `0xF2` (10) TACHOMETERS | five 16-bit, least significant byte first | |
| none | `0xFC` (1) TEMPERATURE | °C | |
| none | `0xFD` (9) BRAND, `0xFE` (14) VERSION | ASCII, zero-padded | `FREENOVE`, `20251015_V1.0` |
| `0xFF` SAVE | none | 1 | settings to flash |

Versions: `20251015_V1.0` and `20251125_V2.1` are the FNK0107. `20250317_V1.0` and `20250724_V1.1` are the FNK0100, at the same address: two fan channels, frequency most significant byte first, no hysteresis, no `0x09` to `0x0B`. Freenove's code has one FNK0107 class for both of its versions; V2.1 has not been on a bench here.[^freenove]

# What a V1.0 board does

Measured on the bench.[^bench] Freenove's code and docs say none of this.

## Six lights, numbered from 0

The docs say "2x6 ARGB LEDs"; the board holds six colors.[^docs]

## The one-light read does not work, and costs the light

Freenove's `get_led_color` writes the light's number alone to `0x01`, then reads `0xF4`. On V1.0, `0xF4` answers `00 00 00` whatever was set, with 0, 50 ms or 1.2 s between the two, and the write of the number alone sets that light to black. `led()` reads `0xF5` and takes one triplet.

## Fan groups

| Duty byte | Fans | Tachometers |
|---|---|---|
| one | fans 1 and 2 | 1, 2 |
| two | fans 3 and 4 | 3, 4 |
| three | the fifth connector | 5 (0 with no fan fitted) |

Duty 255 ran the four fans at 5 600 to 6 800 turns a minute, 125 at 2 600 to 3 300, 70 at 1 200 to 1 400, 0 stopped them. A fan reaches a new duty in about two seconds.

## Tachometers are one answer behind

Counts move in steps of 60. A read gives the count finished before the previous read: after 8 s of quiet bus with the fans at a new speed, the first read gave the old speed and one 200 ms later the new. Read, wait 200 ms, read again.

## The board's own period

The board works out its duties about once a second. After a change of mode, thresholds or speeds, `0xF9` shows the old duty for up to a second. It acts with the bus quiet: fans set to a duty reached it during 8 s in which nothing was read.

## Case-temperature mode

Speeds low / middle / high, thresholds low / high, hysteresis h, case temperature T:

| T | Duty |
|---|---|
| below low − h | 0 |
| within h of low | low |
| between the bands | middle |
| within h of high | high |
| above high + h | 255 |

With h = 3 and T rising: low speed up to low + 1, middle from low + 3, high at high and high + 1, 255 at high + 3. Falling: 255 down to high, high speed at high − 1 and high − 3, middle from high − 6, low speed from low + 1 to low − 2, 0 at low − 4. With h = 0: 0 below low, middle from low, 255 from high; the low and high speeds are never used.

Freenove describes the three speeds as the duties below, between and above the thresholds.[^freenove] The board stops the fans below the low band and runs them at 255 above the high one.

## The Pi's fan mode

With the Pi's own fan at 75 of 255 and a range of 0 to 255, the board ran its fans at 74: an even map of the Pi's signal onto the range.

## Save

The write takes 0.1 to 0.3 ms and the board answers every register correctly straight after; six saves, none refused. Freenove's code sleeps 0.5 s after its reset sequence; nothing here needed it. That a saved setting survives a power cut has not been checked.

## Bus speed

The bench's bus runs at 1 MHz (`dtparam=i2c_arm_baudrate=1000000`). 1 400 reads of every register: none refused, median 0.30 ms. 360 reads compared against known values, by repeated START and by STOP then START with 0, 1 and 5 ms between: none wrong.

## Seen once, not explained

The first reads ever made on the bench, with `i2ctransfer`, gave fan mode 4 (no such mode), temperature 0 and tachometers all 0; the next gave 2, 39 and real speeds. Reads after 5 to 60 s of quiet did not repeat it. `fanMode()` throws on a value it has no name for.

[^freenove]: Freenove's api_expansion.py
[^docs]: Freenove FNK0107 documentation
[^commands]: FreenoveCaseCommand
[^readings]: FreenoveCaseReading
[^bench]: Hardware smoke
