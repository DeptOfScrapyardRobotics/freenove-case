<?php

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseI2CAddress;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCase;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Providers\FreenoveCaseServiceProvider;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\ConfigPathVessel;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('registers the config under circuits.freenove-case, keeping anything the app already set', function () {
    $vessel = new ConfigPathVessel;
    $vessel->registerInstance('config', new Repository(['circuits' => ['freenove-case' => ['default_config' => 'bench']]]));

    (new FreenoveCaseServiceProvider($vessel))->register();

    $config = $vessel->make('config');

    expect($config->get('circuits.freenove-case.default_config'))->toBe('bench')
        ->and($config->get('circuits.freenove-case.configs.i2c.slave'))->toBe(FreenoveCaseI2CAddress::DEFAULT->value)
        ->and($config->get('circuits.freenove-case.configs.i2c.oled.enabled'))->toBeTrue()
        ->and($config->get('circuits.freenove-case.configs.i2c.oled.slave'))->toBe(0x3C)
        ->and($config->get('circuits.freenove-case.configs.i2c.oled.contrast'))->toBe(191)
        ->and($config->get('circuits.freenove-case.configs.i2c.driver'))->toBe('none')
        ->and($config->has('freenove-case'))->toBeFalse();
});

it('leaves other circuits config beside its own key untouched', function () {
    $vessel = new ConfigPathVessel;
    $vessel->registerInstance('config', new Repository(['circuits' => ['ssd1306' => ['default_config' => 'spi']]]));

    (new FreenoveCaseServiceProvider($vessel))->register();

    $config = $vessel->make('config');

    expect($config->get('circuits.ssd1306'))->toBe(['default_config' => 'spi'])
        ->and($config->get('circuits.freenove-case.default_config'))->toBe('i2c');
});

it('publishes the config file into config/circuits under the freenove-case-config tag', function () {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', new Repository);

    $provider = new FreenoveCaseServiceProvider($app);
    $provider->register();
    $provider->boot();

    $root = dirname(__DIR__, 2);

    expect(ServiceProvider::pathsToPublish(FreenoveCaseServiceProvider::class, 'freenove-case-config'))->toBe([
        "{$root}/config/freenove-case.php" => '/app/config/circuits/freenove-case.php',
    ]);
});

it('adds the case to the circuit catalog when one is bound', function () {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);
    $app->registerInstance('circuit', $catalog = new CircuitRegistry);

    $provider = new FreenoveCaseServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect($catalog->listCircuits())->toBe(['freenove-case' => FreenoveCase::class]);
});
