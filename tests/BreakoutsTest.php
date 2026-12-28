<?php

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanDuties;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanFollowRange;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanSpeeds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanTachometers;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\FanThresholds;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Breakouts\LedColor;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseCommand;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseFirmware;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseReading;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;

it('gives the bytes back: fromBytes() then toBytes()', function (string $class, string $bytes) {
    expect($class::fromBytes($bytes)->toBytes())->toBe($bytes);
})->with([
    'a color' => [LedColor::class, "\xFF\x00\x7F"],
    'duties' => [FanDuties::class, "\x00\x80\xFF"],
    'thresholds' => [FanThresholds::class, "\x1E\x2D\x03"],
    'speeds' => [FanSpeeds::class, "\x4B\x7D\xAF"],
    'a follow range' => [FanFollowRange::class, "\x00\xFF"],
    'tachometers' => [FanTachometers::class, "\x50\x0A\xE4\x0C\x14\x0A\xC8\x0A\x00\x00"],
]);

it('refuses the wrong number of bytes', function (string $class, int $expected) {
    expect(fn () => $class::fromBytes(str_repeat("\0", $expected + 1)))
        ->toThrow(FreenoveCaseException::class, "is {$expected} bytes; got ".($expected + 1));
})->with([
    [LedColor::class, 3],
    [FanDuties::class, 3],
    [FanThresholds::class, 3],
    [FanSpeeds::class, 3],
    [FanFollowRange::class, 2],
    [FanTachometers::class, 10],
]);

it('reads tachometers as 16-bit counts, least significant byte first', function () {
    expect(FanTachometers::fromBytes("\x50\x0A\xE4\x0C\x14\x0A\xC8\x0A\x00\x00")->speeds)->toBe([2640, 3300, 2580, 2760, 0]);
});

it('refuses a value that does not fit a byte', function (Closure $make) {
    expect($make)->toThrow(FreenoveCaseException::class, 'is outside 0 to 255');
})->with([
    'a color part' => [fn () => new LedColor(0, 256, 0)],
    'a negative color part' => [fn () => new LedColor(-1)],
    'a duty' => [fn () => new FanDuties(0, 0, 256)],
    'a threshold' => [fn () => new FanThresholds(30, 256)],
    'a speed' => [fn () => new FanSpeeds(-1)],
    'a follow duty' => [fn () => new FanFollowRange(0, 256)],
]);

it('refuses a low above its high', function () {
    expect(fn () => new FanThresholds(50, 30))->toThrow(FreenoveCaseException::class, 'low 50 is above high 30')
        ->and(fn () => new FanFollowRange(200, 100))->toThrow(FreenoveCaseException::class, 'least 200 is above most 100');
});

it('sets every fan group to one duty', function () {
    expect(FanDuties::all(128))->toEqual(new FanDuties(128, 128, 128));
});

it('starts where the board ships', function () {
    expect(new FanThresholds)->toEqual(new FanThresholds(30, 50, 3))
        ->and(new FanSpeeds)->toEqual(new FanSpeeds(75, 125, 175));
});

it('holds Freenove\'s register numbers', function () {
    $commands = array_column(FreenoveCaseCommand::cases(), 'value', 'name');
    $readings = array_column(FreenoveCaseReading::cases(), 'value', 'name');

    expect($commands)->toBe([
        'I2C_ADDRESS' => 0x00, 'LED' => 0x01, 'ALL_LEDS' => 0x02, 'LED_MODE' => 0x03, 'FAN_MODE' => 0x04,
        'FAN_FREQUENCY' => 0x05, 'FAN_DUTIES' => 0x06, 'FAN_THRESHOLDS' => 0x07, 'POWER_ON_CHECK' => 0x08,
        'FAN_SPEEDS' => 0x09, 'FAN_POWER' => 0x0A, 'FAN_FOLLOW_RANGE' => 0x0B, 'SAVE' => 0xFF,
    ])->and($readings)->toBe([
        'FAN_POWER' => 0xF0, 'FAN_SPEEDS' => 0xF1, 'TACHOMETERS' => 0xF2, 'I2C_ADDRESS' => 0xF3, 'LED' => 0xF4,
        'ALL_LEDS' => 0xF5, 'LED_MODE' => 0xF6, 'FAN_MODE' => 0xF7, 'FAN_FREQUENCY' => 0xF8, 'FAN_DUTIES' => 0xF9,
        'FAN_FOLLOW_RANGE' => 0xFA, 'FAN_THRESHOLDS' => 0xFB, 'TEMPERATURE' => 0xFC, 'BRAND' => 0xFD, 'VERSION' => 0xFE,
    ]);
});

it('tells the two boards apart by their firmware', function () {
    expect(FreenoveCaseFirmware::FNK0107_V1_0->supported())->toBeTrue()
        ->and(FreenoveCaseFirmware::FNK0107_V2_1->supported())->toBeTrue()
        ->and(FreenoveCaseFirmware::FNK0100_V1_0->supported())->toBeFalse()
        ->and(FreenoveCaseFirmware::FNK0100_V1_1->supported())->toBeFalse()
        ->and(FreenoveCaseFirmware::FNK0100_V1_1->board())->toBe('FNK0100')
        ->and(FreenoveCaseFirmware::FNK0107_V2_1->board())->toBe('FNK0107');
});
