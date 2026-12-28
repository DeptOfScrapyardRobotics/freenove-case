<?php

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCase;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Providers\FreenoveCaseServiceProvider;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeFreenoveBoard;
use DeptOfScrapyardRobotics\Displays\SSD1306\Enums\SSD1306Orientation;

/** The provider's config with the app's wiring over it, booted onto the bench's catalog, a board at 0x21 on bus 1. */
function caseBench(array $i2c = []): array
{
    $bench = fakeBench(['circuits' => ['freenove-case' => ['default_config' => 'i2c', 'configs' => ['i2c' => [
        'driver' => 'fake', 'device' => 1, ...$i2c,
    ]]]]]);
    $bench['i2c']->boards['1:33'] = new FakeFreenoveBoard;
    $provider = new FreenoveCaseServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

it('conjures a booted case: the board at 0x21 and the OLED at 0x3C on one bus, connected once', function () {
    $bench = caseBench();

    $case = $bench['app']->make('circuit')->conjure('freenove-case');

    expect($case)->toBeInstanceOf(FreenoveCase::class)
        ->and($case->connected())->toBeTrue()
        ->and($bench['i2c']->opened)->toBe([1])
        ->and($bench['i2c']->boards['1:33']->log)->toBe(['read 0xFD 9', 'read 0xFE 14'])
        ->and(array_keys($bench['i2c']->oleds))->toBe(['1:60'])
        ->and($case->oled()->hasBooted())->toBeTrue()
        ->and($bench['i2c']->oleds['1:60']->writes)->not->toBe([]);
});

it('shares an I2C bus the app already connected', function () {
    $bench = caseBench();
    $bench['app']->make('gpio.i2c')->driver('fake')->connectTo(1)->register();

    $bench['app']->make('circuit')->conjure('freenove-case');

    expect($bench['i2c']->opened)->toBe([1]);
});

it('builds the OLED as the case has it: 128×64, scanning the way it is mounted', function () {
    $oled = caseBench()['app']->make('circuit')->conjure('freenove-case')->oled();

    expect($oled->width())->toBe(128)
        ->and($oled->height())->toBe(64)
        ->and($oled->orientation)->toBe(SSD1306Orientation::NORMAL)
        ->and($oled->contrast)->toBe(191)
        ->and($oled->invert_display)->toBeFalse();
});

it('takes the OLED\'s contrast and inversion from config', function () {
    $oled = caseBench(['oled' => ['contrast' => 64, 'invert_display' => true]])['app']->make('circuit')->conjure('freenove-case')->oled();

    expect($oled->contrast)->toBe(64)
        ->and($oled->invert_display)->toBeTrue()
        ->and($oled->width())->toBe(128)
        ->and($oled->orientation)->toBe(SSD1306Orientation::NORMAL);
});

it('refuses an OLED setting that is the case\'s own, before the bus is connected', function (string $key, mixed $value) {
    $bench = caseBench(['oled' => [$key => $value]]);

    expect(fn () => $bench['app']->make('circuit')->conjure('freenove-case'))
        ->toThrow(FreenoveCaseException::class, "oled config has no [{$key}]")
        ->and($bench['i2c']->opened)->toBe([]);
})->with([
    'a panel' => ['panel', ['width' => 128, 'height' => 32]],
    'a width' => ['width', 96],
    'a height' => ['height', 32],
    'an orientation' => ['orientation', SSD1306Orientation::ROTATED_180],
]);

it('finds the board and the OLED at the addresses config names', function () {
    $bench = caseBench(['slave' => 0x22, 'oled' => ['slave' => 0x3D]]);
    $bench['i2c']->boards['1:34'] = new FakeFreenoveBoard;

    $case = $bench['app']->make('circuit')->conjure('freenove-case');

    expect($case->connected())->toBeTrue()
        ->and($bench['i2c']->boards['1:34']->log)->toBe(['read 0xFD 9', 'read 0xFE 14'])
        ->and($bench['i2c']->boards['1:33']->log)->toBe([])
        ->and(array_keys($bench['i2c']->oleds))->toBe(['1:61']);
});

it('builds a case with no OLED when config turns it off', function () {
    $bench = caseBench(['oled' => ['enabled' => false]]);

    $case = $bench['app']->make('circuit')->conjure('freenove-case');

    expect($case->hasOled())->toBeFalse()->and($bench['i2c']->oleds)->toBe([]);
});

it('builds without booting when boot_now is false', function () {
    $bench = caseBench(['boot_now' => false]);

    $case = $bench['app']->make('circuit')->conjure('freenove-case');

    expect($case->connected())->toBeFalse()
        ->and($case->oled()->hasBooted())->toBeFalse()
        ->and($bench['i2c']->boards['1:33']->log)->toBe([])
        ->and($bench['i2c']->oleds['1:60']->writes)->toBe([]);
});

it('builds straight from the factory', function () {
    $bench = caseBench();

    $case = FreenoveCase::i2c('fake', 1);

    expect($case->connected())->toBeTrue()->and($case->oled()->orientation)->toBe(SSD1306Orientation::NORMAL);
});

it('has a factory parameter for every key of the published config, and no other', function () {
    $config = require dirname(__DIR__, 2).'/config/freenove-case.php';
    $parameters = array_map(fn (ReflectionParameter $parameter): string => $parameter->getName(), (new ReflectionMethod(FreenoveCase::class, 'i2c'))->getParameters());

    expect($parameters)->toBe(array_keys($config['configs']['i2c']));
});

it('publishes only the OLED settings the factory takes', function () {
    $config = require dirname(__DIR__, 2).'/config/freenove-case.php';

    expect(array_keys($config['configs']['i2c']['oled']))->toBe(['enabled', 'slave', 'contrast', 'invert_display']);
});
