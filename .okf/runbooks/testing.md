---
type: Runbook
title: Testing
description: The suite on a model of the FNK0107 board behind a fake bus; how to run it the way CI installs; the workflow.
tags: [testing, pest, ci]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-27T07:30:00Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
  - id: model
    resource: tests/Support/FakeFreenoveBoard.php
    title: FakeFreenoveBoard
---

# Rule

No hardware. `tests/Support/FakeFreenoveBoard` is the board's registers, starting as it ships, behind `FakeBoardOnI2C`, which keeps every transaction. Where Freenove's code and the bench differ the model is the bench: a light's number alone on `0x01` turns the light black and `0xF4` answers zeros.[^model] The OLED is `FakeOledOnI2C`, a bus that records writes. `freenoveCase()` builds a booted case with its boot traffic cleared; `fakeBench()` is the container an app would have, with a `fake` I2C driver handing out the board where one is placed and an OLED anywhere else.[^pest]

# Running it

In a scratch copy of the working tree (`rsync`, not `git archive`), with each PHP under test: `composer update --prefer-stable`, then `vendor/bin/pest --order-by=random`. Every dependency comes from Packagist: no path repositories. 2026-12-27: 101 tests, 273 assertions, on PHP 8.4.29, 8.5.14 and 8.6.1, each NTS and ZTS, on macOS; `gpio/*` 0.12.2, `ssd1306` 0.12.0, `venusian-voyager/*` 0.12.0.

# CI

`.github/workflows/tests.yml`: Ubuntu 24.04, PHP 8.4, 8.5 and 8.6, one job each, as the workspace rule for this folder has it. Branch pushes, pull requests, manual runs; on `main` a job reuses the development branch's successful run at the same commit. It needs no extension beyond PHP's own. It has not run yet: the repository is not on GitHub.

[^pest]: tests/Pest.php
[^model]: FakeFreenoveBoard
