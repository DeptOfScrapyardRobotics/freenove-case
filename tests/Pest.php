<?php

/*
| Proven against FakeFreenoveBoard, the FNK0107 expansion board's registers as Freenove's code and a board on the
| bench describe them, behind a fake I2C bus that keeps each transaction it is handed; the OLED is a bus that records
| what it is sent. Nothing here touches a bus. The live check is an FNK0107 case on a Raspberry Pi 5's I2C bus 1.
*/

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCase;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeBoardOnI2C;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeFreenoveBoard;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeI2CConnectionDriver;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeOledOnI2C;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Transports\FreenoveCaseTransport;
use DeptOfScrapyardRobotics\Displays\SSD1306\SSD1306;
use DeptOfScrapyardRobotics\Displays\SSD1306\SSD1306Configuration;
use DeptOfScrapyardRobotics\Displays\SSD1306\Transports\SSD1306I2CTransport;
use GeneralPurposeIO\I2C\I2CConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up: config, the circuit catalog, and the I2C manager with a 'fake' driver.
 *
 * @return array{i2c: FakeI2CConnectionDriver, app: ConfigPathVessel}
 */
function fakeBench(array $config = []): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = ['i2c' => new FakeI2CConnectionDriver, 'app' => $app];
    $app->registerInstance('gpio.i2c', (new I2CConnectionManager($app))->extend('fake', fn () => $bench['i2c']));

    return $bench;
}

/**
 * A case on the board model, booted unless told not to, its boot traffic cleared.
 *
 * @return array{FreenoveCase, FakeFreenoveBoard, FakeBoardOnI2C, ?FakeOledOnI2C}
 */
function freenoveCase(?FakeFreenoveBoard $board = null, bool $oled = true, bool $boot = true): array
{
    $bus = new FakeBoardOnI2C($board ?? new FakeFreenoveBoard);
    $glass = $oled ? new FakeOledOnI2C : null;
    $panel = $oled ? new SSD1306(new SSD1306I2CTransport($glass), new SSD1306Configuration) : null;
    $case = new FreenoveCase(new FreenoveCaseTransport($bus), $panel, $boot);
    [$bus->board->log, $bus->transactions] = [[], []];

    return [$case, $bus->board, $bus, $glass];
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);
