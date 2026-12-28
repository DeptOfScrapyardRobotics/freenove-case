---
type: Package
title: dept-of-scrapyard-robotics/freenove-case
description: FNK0107 case package for scrapyard-io 0.12 — identity, requires, classes, boot, errors.
resource: composer.json
tags: [freenove, fnk0107, case, fan, led, oled, i2c, package]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-27T07:30:00Z }
sources:
  - id: composer
    resource: composer.json
    title: Package manifest
  - id: case
    resource: src/FreenoveCase.php
    title: FreenoveCase
  - id: factory
    resource: src/Concerns/ConjuresFreenoveCase.php
    title: ConjuresFreenoveCase
  - id: firmware
    resource: src/Enums/FreenoveCaseFirmware.php
    title: FreenoveCaseFirmware
---

# Identity

`dept-of-scrapyard-robotics/freenove-case` 0.12.0, `dev-main` → `0.12.x-dev`, namespace `DeptOfScrapyardRobotics\Actuators\FreenoveCase\`.[^composer] Requires `dept-of-scrapyard-robotics/ssd1306`, `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Catalog slug `freenove-case`.

# The product

FNK0107 is a line of twelve cases: A, B, C, H, K, L without a screen and P, Q, R, U, V, W with a 4.3-inch DSI touchscreen, differing by NVMe slots and whether an SSD is in the box. Every one has the expansion board, the 0.96-inch OLED, ARGB fans and lights and a case temperature sensor. The screen is not on the I2C bus and is no part of this package.

# Classes

| Class | Role |
|---|---|
| `FreenoveCase` | `Bootable` + `Actuator` + `Sensor` holding the transport and an optional `SSD1306`; identity, lights, fans, readings, `save()`, `oled()`, `close()`[^case] |
| `Transports\FreenoveCaseTransport` | `read()` and `write()`, each one checked transaction |
| `Breakouts\LedColor`, `FanDuties`, `FanThresholds`, `FanSpeeds`, `FanFollowRange`, `FanTachometers` | registers of more than one byte |
| `Enums\FreenoveCaseCommand`, `FreenoveCaseReading` | write and read registers |
| `Enums\LedMode`, `FanMode` | the board's modes |
| `Enums\FreenoveCaseFirmware`, `FreenoveCaseLayout`, `FreenoveCaseI2CAddress` | version strings of both boards; 6 lights, 3 fan groups, 5 tachometers, the OLED's 128×64; 0x21 |
| `Concerns\ConjuresFreenoveCase` | `i2c()`[^factory] |
| `Providers\FreenoveCaseServiceProvider` | config merge, publish, catalog |
| `FreenoveCaseException` | every refusal |

# Boot

BRAND, then VERSION, both reads; nothing is written to the board. `FREENOVE` and an FNK0107 version, or it throws: `notFreenove`, `unknownFirmware` (the string is named), `unsupportedBoard` (an FNK0100).[^firmware] Then the OLED's own boot. Bench, Pi 5: 8 ms with the OLED, 90 ms on a cold start of PHP.

The board keeps its settings and acts on them with no program attached, so boot does not set any.

# Errors

`FreenoveCaseException` → `CircuitException` → `GPIOLevelException`. Refused transaction, short read, a bus that cannot perform a segment, no bus from the driver, not Freenove, unknown or unsupported firmware, a mode the board reports that has no name here, a value outside its range, a low above its high, `oled()` on a case built without one.

[^composer]: Package manifest
[^case]: FreenoveCase
[^factory]: ConjuresFreenoveCase
[^firmware]: FreenoveCaseFirmware
