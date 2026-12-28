---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/freenove-case

A Freenove FNK0107 computer case for the Raspberry Pi 5, for `scrapyard-io/framework` 0.12: the expansion board that runs the fans and lights and reports temperature and fan speeds, and the SSD1306 OLED beside it, as one object conjured from config.

Read this index first, open only the concepts the task needs. Every concept `status: draft` until a human verifies it. The OLED's own knowledge lives in the ssd1306 package's bundle.

# Concepts

* [Package](overview.md) - identity, requires, classes, boot, errors.
* [The expansion board](board.md) - registers, byte layouts, and what a V1.0 board does that Freenove's code and docs do not say.
* [Wiring config](wiring-config.md) - circuits.freenove-case keys, the i2c() factory, the provider.

# Runbooks

* [Testing](runbooks/testing.md) - the board model, the fake bus, Pest as CI installs it, the workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - the scratch project on the Pi, the checks, what was proven.

# Log

* [log.md](log.md)
