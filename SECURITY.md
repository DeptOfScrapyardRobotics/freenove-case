# Security Policy

## Supported versions

freenove-case is pre-1.0. No 0.x release receives security fixes or advisories; fixes land
in the next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, the adapter and hardware in use, and steps to
reproduce. Reports are read and weighed for the release line in development; before 1.0 there is
no response-time commitment.

## Security model

freenove-case is plain PHP. It reads and writes the case's expansion board over the I2C transport
`scrapyard-io/framework` hands it, drives the OLED through `dept-of-scrapyard-robotics/ssd1306`,
and holds no native code of its own.
What a PHP process may touch is decided below it: the adapter (`microscrap/scrapyard-linux` over
ext-posi and ext-chardev) and the operating system's permissions on the I2C device. Grant those
through the `i2c` group or a udev rule scoped to the bus, not by running PHP as root.

- **Configuration is trusted input.** `conjure()` connects whatever bus and addresses the
  `circuits.freenove-case` config names. Keep that config under the app's control.
- **Bus results are checked.** Every register conversation is one checked transaction; a refused
  or short one throws instead of returning partial data.
- **Boot writes nothing.** The board is identified by what it reads back before anything is
  written to it or to the OLED.
- **The address register is never written.** The board can be moved to another I2C address; this
  package names that register and has no call that sends it.
- **Fans are a safety matter for the hardware.** `FanMode::OFF`, `setFanPower(false)` and a low
  threshold above the case's temperature all stop the fans. An app that exposes fan control to
  others decides who may reach those.

A report is in scope when this package writes a register it was not asked to, or lets a
well-formed call leave the case in a state the call does not describe. Weaknesses in an adapter,
an extension or the board's own firmware belong to their own maintainers.
