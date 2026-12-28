<?php

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanDuties;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanFollowRange;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanSpeeds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanThresholds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\LedColor;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FanMode;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseFirmware;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\LedMode;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeFreenoveBoard;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Actuator;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;

// --- boot --------------------------------------------------------------------------------------------------------

it('boots by reading the maker and the version, and writes nothing to the board', function () {
    [$case, $board] = freenoveCase(boot: false);

    $case->boot();

    expect($case->connected())->toBeTrue()
        ->and($case)->toBeInstanceOf(Actuator::class)->toBeInstanceOf(Sensor::class)
        ->and($board->log)->toBe(['read 0xFD 9', 'read 0xFE 14']);
});

it('boots the OLED with the case', function () {
    [$case, , , $glass] = freenoveCase(boot: false);

    expect($case->oled()->hasBooted())->toBeFalse()->and($glass->writes)->toBe([]);

    $case->boot();

    expect($case->oled()->hasBooted())->toBeTrue()->and($glass->writes)->not->toBe([]);
});

it('knows both FNK0107 firmware versions', function (string $version, FreenoveCaseFirmware $firmware) {
    $board = new FakeFreenoveBoard;
    $board->version = $version;

    [$case] = freenoveCase($board);

    expect($case->firmware())->toBe($firmware)->and($case->version())->toBe($version);
})->with([
    'V1.0' => ['20251015_V1.0', FreenoveCaseFirmware::FNK0107_V1_0],
    'V2.1' => ['20251125_V2.1', FreenoveCaseFirmware::FNK0107_V2_1],
]);

it('refuses an FNK0100 board by name, before the OLED is touched', function (string $version) {
    $board = new FakeFreenoveBoard;
    $board->version = $version;
    [$case, , , $glass] = freenoveCase($board, boot: false);

    expect(fn () => $case->boot())->toThrow(FreenoveCaseException::class, "answers as an FNK0100 [{$version}]")
        ->and($case->connected())->toBeFalse()
        ->and($glass->writes)->toBe([]);
})->with(['20250317_V1.0', '20250724_V1.1']);

it('refuses firmware it does not know, naming what it read', function () {
    $board = new FakeFreenoveBoard;
    $board->version = '20270101_V9.9';

    expect(fn () => freenoveCase($board))->toThrow(FreenoveCaseException::class, 'firmware [20270101_V9.9] is not one this package knows');
});

it('refuses a device that does not name Freenove as its maker', function () {
    $board = new FakeFreenoveBoard;
    $board->brand = 'SOMEONE';

    expect(fn () => freenoveCase($board))->toThrow(FreenoveCaseException::class, 'names its maker [SOMEONE]');
});

it('throws when no board answers', function () {
    $board = new FakeFreenoveBoard;
    $board->present = false;

    expect(fn () => freenoveCase($board))->toThrow(FreenoveCaseException::class, 'read of BRAND: the bus did not take it');
});

it('reads the firmware once', function () {
    [$case, $board] = freenoveCase();

    $case->firmware();
    $case->firmware();

    expect($board->log)->toBe([]);
});

// --- the OLED ----------------------------------------------------------------------------------------------------

it('hands out its OLED, and says so when it has none', function () {
    [$with] = freenoveCase();
    [$without] = freenoveCase(oled: false);

    expect($with->hasOled())->toBeTrue()
        ->and($with->oled()->width())->toBe(128)
        ->and($without->hasOled())->toBeFalse()
        ->and(fn () => $without->oled())->toThrow(FreenoveCaseException::class, 'built without its OLED');
});

// --- identity ----------------------------------------------------------------------------------------------------

it('reads its maker, version and address', function () {
    [$case, $board] = freenoveCase();

    expect($case->brand())->toBe('FREENOVE')
        ->and($case->version())->toBe('20251015_V1.0')
        ->and($case->address())->toBe(0x21)
        ->and($board->log)->toBe(['read 0xFD 9', 'read 0xFE 14', 'read 0xF3 1']);
});

// --- lights ------------------------------------------------------------------------------------------------------

it('sets and reads the LED mode', function (LedMode $mode) {
    [$case, $board] = freenoveCase();

    $case->setLedMode($mode);

    expect($board->led_mode)->toBe($mode->value)
        ->and($case->ledMode())->toBe($mode)
        ->and($board->log)->toBe([sprintf('write 0x03 %02x', $mode->value), 'read 0xF6 1']);
})->with(LedMode::cases());

it('gives every light one color', function () {
    [$case, $board] = freenoveCase();

    $case->setLeds(new LedColor(255, 128, 1));

    expect($board->log)->toBe(['write 0x02 ff8001'])
        ->and($case->leds())->toHaveCount(6)->each->toEqual(new LedColor(255, 128, 1));
});

it('gives one light its color, and reads it back from a read of all six without writing', function () {
    [$case, $board, $bus] = freenoveCase();

    $case->setLed(4, new LedColor(1, 2, 3));
    $color = $case->led(4);

    expect($color)->toEqual(new LedColor(1, 2, 3))
        ->and($board->log)->toBe(['write 0x01 04010203', 'read 0xF5 18'])
        ->and($bus->shapes())->toBe(['write', 'write read'])
        ->and($case->led(0))->toEqual(new LedColor(0, 0, 50))
        ->and($board->leds[4])->toBe("\x01\x02\x03");
});

it('reads all six lights, light 0 first', function () {
    [$case, $board] = freenoveCase();
    $board->leds[0] = "\x0A\x0B\x0C";
    $board->leds[5] = "\x01\x02\x03";

    $leds = $case->leds();

    expect($leds)->toHaveCount(6)
        ->and($leds[0])->toEqual(new LedColor(10, 11, 12))
        ->and($leds[5])->toEqual(new LedColor(1, 2, 3))
        ->and($board->log)->toBe(['read 0xF5 18']);
});

it('refuses a light the case does not have, before the bus is used', function (int $led) {
    [$case, $board] = freenoveCase();

    expect(fn () => $case->setLed($led, new LedColor))->toThrow(FreenoveCaseException::class, "LED {$led} is outside 0 to 5")
        ->and(fn () => $case->led($led))->toThrow(FreenoveCaseException::class, "LED {$led} is outside 0 to 5")
        ->and($board->log)->toBe([]);
})->with([-1, 6]);

// --- fans --------------------------------------------------------------------------------------------------------

it('sets and reads the fan mode', function (FanMode $mode) {
    [$case, $board] = freenoveCase();

    $case->setFanMode($mode);

    expect($board->fan_mode)->toBe($mode->value)
        ->and($case->fanMode())->toBe($mode)
        ->and($board->log)->toBe([sprintf('write 0x04 %02x', $mode->value), 'read 0xF7 1']);
})->with(FanMode::cases());

it('throws for a mode the board reports that it has no name for', function () {
    [$case, $board] = freenoveCase();
    [$board->fan_mode, $board->led_mode] = [4, 9];

    expect(fn () => $case->fanMode())->toThrow(FreenoveCaseException::class, 'fan mode reads 0x04')
        ->and(fn () => $case->ledMode())->toThrow(FreenoveCaseException::class, 'LED mode reads 0x09');
});

it('switches the fans power', function () {
    [$case, $board] = freenoveCase();

    $case->setFanPower(false);

    expect($case->fanPower())->toBeFalse()->and($board->log)->toBe(['write 0x0A 00', 'read 0xF0 1']);

    $case->setFanPower(true);

    expect($case->fanPower())->toBeTrue();
});

it('sends the fan frequency least significant byte first', function () {
    [$case, $board] = freenoveCase();

    expect($case->fanFrequency())->toBe(50_000);

    $case->setFanFrequency(25_000);

    expect($board->log)->toBe(['read 0xF8 4', 'write 0x05 a8610000'])
        ->and($case->fanFrequency())->toBe(25_000);
});

it('refuses a fan frequency outside Freenove\'s bounds', function (int $frequency) {
    [$case, $board] = freenoveCase();

    expect(fn () => $case->setFanFrequency($frequency))->toThrow(FreenoveCaseException::class, 'outside 100 to 1000000')
        ->and($board->log)->toBe([]);
})->with([99, 1_000_001]);

it('sets and reads the manual duties, one a fan group', function () {
    [$case, $board] = freenoveCase();

    $case->setFanDuties(new FanDuties(10, 128, 255));

    expect($board->log)->toBe(['write 0x06 0a80ff'])
        ->and($case->fanDuties())->toEqual(new FanDuties(10, 128, 255));
});

it('sets and reads the temperature thresholds, speeds and follow range', function () {
    [$case, $board] = freenoveCase();

    expect($case->fanThresholds())->toEqual(new FanThresholds(30, 50, 3))
        ->and($case->fanSpeeds())->toEqual(new FanSpeeds(75, 125, 175))
        ->and($case->fanFollowRange())->toEqual(new FanFollowRange(0, 150));

    $board->log = [];
    $case->setFanThresholds(new FanThresholds(35, 55, 4));
    $case->setFanSpeeds(new FanSpeeds(60, 120, 240));
    $case->setFanFollowRange(new FanFollowRange(20, 200));

    expect($board->log)->toBe(['write 0x07 233704', 'write 0x09 3c78f0', 'write 0x0B 14c8'])
        ->and($case->fanThresholds())->toEqual(new FanThresholds(35, 55, 4))
        ->and($case->fanSpeeds())->toEqual(new FanSpeeds(60, 120, 240))
        ->and($case->fanFollowRange())->toEqual(new FanFollowRange(20, 200));
});

it('sets the power-on check', function () {
    [$case, $board] = freenoveCase();

    $case->setPowerOnCheck(false);

    expect($board->power_on_check)->toBe(0)->and($board->log)->toBe(['write 0x08 00']);
});

// --- readings ----------------------------------------------------------------------------------------------------

it('reads the case temperature in whole degrees', function () {
    [$case, $board] = freenoveCase();
    $board->temperature = 41;

    expect($case->temperature())->toBe(41)->and($board->log)->toBe(['read 0xFC 1']);
});

it('reads the five tachometers, fan 1 first', function () {
    [$case, $board] = freenoveCase();

    $speeds = $case->tachometers();

    expect($speeds->speeds)->toBe([2640, 3300, 2580, 2760, 0])
        ->and($speeds->fan(1))->toBe(2640)
        ->and($speeds->fan(5))->toBe(0)
        ->and(fn () => $speeds->fan(6))->toThrow(FreenoveCaseException::class, 'fan 6 is outside 1 to 5')
        ->and($board->log)->toBe(['read 0xF2 10']);
});

// --- keeping -----------------------------------------------------------------------------------------------------

it('saves to flash with one write', function () {
    [$case, $board, $bus] = freenoveCase();

    $case->save();

    expect($board->saves)->toBe(1)
        ->and($board->log)->toBe(['write 0xFF 01'])
        ->and($bus->shapes())->toBe(['write']);
});

it('releases the OLED on close and leaves the board as it was set', function () {
    [$case, $board] = freenoveCase();

    $case->close();

    expect($board->log)->toBe([]);
});
