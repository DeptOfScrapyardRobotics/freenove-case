# dept-of-scrapyard-robotics/freenove-case Update Log

## 2026-12-27
* **Creation**: bundle seeded for 0.12.0 — [overview](/overview.md), [the expansion board](/board.md), [wiring config](/wiring-config.md), [testing](/runbooks/testing.md), [hardware smoke](/runbooks/hardware-smoke.md).
* **Update**: first bench run on an FNK0107 V1.0. [The board](/board.md) records what it does that Freenove's code and docs do not say: six lights, the one-light read that answers zeros and blacks the light, the fan groups, tachometers one answer behind, the five bands of case-temperature mode, a save that needs no wait. `led()` reads `ALL_LEDS`; `save()` is one write.
* **Update**: the OLED's glass is fixed in the package, 128×64 and `NORMAL`, after the bench's panel showed `ROTATED_180` upside down; Angel confirmed `NORMAL` upright on the glass. Config's `oled` takes `enabled`, `slave`, `contrast`, `invert_display` only. [wiring config](/wiring-config.md), [hardware smoke](/runbooks/hardware-smoke.md).
