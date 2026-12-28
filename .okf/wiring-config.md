---
type: Reference
title: Wiring config
description: circuits.freenove-case keys, the i2c() factory that takes them, how the OLED is built on the same bus with its glass fixed, the provider.
tags: [config, factory, oled, provider, publish]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-27T07:30:00Z }
sources:
  - id: config
    resource: config/freenove-case.php
    title: Config file
  - id: factory
    resource: src/Concerns/ConjuresFreenoveCase.php
    title: ConjuresFreenoveCase
  - id: provider
    resource: src/Providers/FreenoveCaseServiceProvider.php
    title: FreenoveCaseServiceProvider
---

# Config and factory

`config/circuits/freenove-case.php`, merged under `circuits.freenove-case`, published with tag `freenove-case-config`; with `circuit` bound the provider adds `freenove-case`.[^provider] `conjure('freenove-case')` passes the `default_config` entry's keys to `i2c()`; a test holds the two lists equal.[^factory]

| Key | Default | Meaning |
|---|---|---|
| `driver` | `'none'` | `native` (Linux) |
| `device` | `''` | bus number; 1 on a Pi 5 |
| `slave` | `0x21` | the expansion board |
| `oled` | enabled, `0x3C`, contrast 191, not inverted | `enabled`, `slave`, `contrast`, `invert_display`; no other key |
| `boot_now` | `true` | |

# The OLED

The factory gets the board's transport from `gpio.i2c`, connecting the bus if the app has not, then calls `SSD1306::i2c()` with the same driver and device and `boot_now` false. That call finds the bus connected and shares it. The case's `_boot()` boots the panel after the board has been identified, so a wrong board never has its OLED written to.

The glass is fixed in `glass()`: 128×64, `SSD1306Orientation::NORMAL`. Angel watched the bench's panel on 2026-12-27: a block F sent with `ROTATED_180`, which Freenove's own code uses, showed upside down, and the same F sent with `NORMAL` he confirmed upright. Config sets only `contrast` and `invert_display`; any other `oled` key (`panel`, `width`, `height`, `orientation`) throws `notAnOledSetting` before the bus is connected. `oled.enabled` false builds a case whose `oled()` throws.[^config]

# No settings object

The board reports every setting but the power-on check, so the package keeps none: there is no configuration class and there are no magic properties. A setting is a setter that writes the board and a getter that reads it.

[^config]: Config file
[^factory]: ConjuresFreenoveCase
[^provider]: FreenoveCaseServiceProvider
