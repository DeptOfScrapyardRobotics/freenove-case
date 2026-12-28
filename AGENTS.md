# Agent guidelines — dept-of-scrapyard-robotics/freenove-case

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport, transaction and adapter semantics belong to `scrapyard-io/framework`'s bundle, and the OLED's to the ssd1306 package's; point there, do not restate them here.

The rules for every package in this folder are in [`../AGENTS.md`](../AGENTS.md).

## Where this package sits

`ext-posi`, `ext-chardev` → `microscrap/scrapyard-linux` → `scrapyard-io/framework` (protocol managers, transports, transactions, the circuit catalog) → `dept-of-scrapyard-robotics/ssd1306` (the OLED) → **`dept-of-scrapyard-robotics/freenove-case`** (the expansion board, holding the OLED) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/freenove-case` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Actuators\FreenoveCase\` → `src/`.
- **Requires split components only**: `dept-of-scrapyard-robotics/ssd1306`, `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework` or `venusian/framework`. `gpio/i2c` and the adapter are `suggest`; requires follow imports.
- **FNK0107 only.** `FreenoveCaseFirmware` lists the version strings of both boards; `supported()` is true for the FNK0107's. Boot refuses an FNK0100 by name and unknown firmware by its string. A new board is a new set of registers proven on that board, not a branch here on a guess.
- **Boot reads, and writes nothing.** `_boot()` reads BRAND and VERSION, refuses what is not an FNK0107, then boots the OLED. The board's settings are its own; boot never resets them.
- **`FreenoveCase` = `Bootable` + `Actuator` + `Sensor`**, holding a `FreenoveCaseTransport` and an optional `SSD1306`. The OLED is the ssd1306 package's object unchanged, reached through `oled()`; nothing of it is wrapped or re-exposed.
- **The board is the truth.** Every getter reads the board. Nothing is cached but the firmware. There is no configuration object and there are no magic properties: the board reports every setting but the power-on check.
- **Every register conversation is one checked transaction** in `Transports\FreenoveCaseTransport`: `write()` is the register and its bytes, `read()` the register, a repeated START and the bytes. Never call the bus's own `write()` or `read()`. A refusal throws `refused`, a short read `wrongLength`, a bus that cannot perform a segment `busCannotSend`. Nothing is answered in place of a failed read.
- **Registers are two enums**: `FreenoveCaseCommand` (writes, 0x00 to 0x0B and 0xFF) and `FreenoveCaseReading` (reads, 0xF0 to 0xFE, each with its `length()`). Values are Freenove's; a test holds them.
- **More than one byte is a breakout**: `LedColor`, `FanDuties`, `FanThresholds`, `FanSpeeds`, `FanFollowRange`, `FanTachometers`, each `readonly`, fields named for what they do, `fromBytes()` then `toBytes()` giving the bytes back, and a test proving it. They are not `DataRegister`s, which are one byte.
- **Two registers are named and not used.** `FreenoveCaseCommand::I2C_ADDRESS` would move the board off its address. `FreenoveCaseReading::LED` answers zeros on V1.0, and choosing a light for it turns the light black; `led()` reads `ALL_LEDS`.
- **Freenove's code is a source of facts, not of code.** Register numbers and byte layouts come from `api_expansion.py`; that file is CC BY-NC-SA and nothing is ported from it. Where it and the board differ, the board wins and `.okf/board.md` records it.
- **Factory is the config shape.** `ConjuresFreenoveCase::i2c()` parameters are exactly a `circuits.freenove-case.configs.*` entry's keys, and a test holds the two lists equal. The bus is connected once; the OLED comes from `SSD1306::i2c()` on the same driver and device, unbooted, and boots with the case.
- **The OLED's glass is the case's, not config's.** `glass()` fixes 128×64 and `SSD1306Orientation::NORMAL`, the way the case mounts it: Angel confirmed it on the bench's glass. Config's `oled` takes `enabled`, `slave`, `contrast` and `invert_display` and nothing else; another key throws `notAnOledSetting` before the bus is connected. A new `oled` key is one the case really leaves open, with its test.
- **Reach the framework through the container.** The factory resolves `gpio.i2c` from `ControlPanel::getInstance()`; apps call `app('circuit')->conjure('freenove-case')`.
- **Config** merges under `circuits.freenove-case`; publish tag `freenove-case-config` → `config/circuits/freenove-case.php`. Package defaults are `driver => 'none'`.
- **Exceptions** are `FreenoveCaseException` → `CircuitException` → `GPIOLevelException`.
- Enums int- or string-backed, FULLY UPPERCASE cases. No class constants. `is_null($x)` over `$x === null`.

## Verification

```bash
vendor/bin/pest            # a model of the board behind a fake I2C bus; no hardware
```

Run it as `.okf/runbooks/testing.md` describes: a fresh copy, dependencies from Packagist. CI runs it on Ubuntu 24.04, PHP 8.4 to 8.6. Suites stay hardware-free.

Hardware truth: an FNK0107 case (firmware `20251015_V1.0`) on a Raspberry Pi 5's I2C bus 1, the board at `0x21` and the OLED at `0x3C`. `.okf/runbooks/hardware-smoke.md` has the script's shape and what was proven. Fans and readings are proven by the tachometers; lights and the OLED only when someone watched them.
