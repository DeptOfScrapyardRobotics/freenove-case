<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Providers;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCase;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * The case's wiring config lives under the circuits tree: config('circuits.freenove-case'), published to
 * config/circuits/freenove-case.php, which the config loader keys the same way.
 */
class FreenoveCaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/freenove-case.php', 'circuits.freenove-case');
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__, 2).'/config/freenove-case.php' => $this->app->configPath('circuits/freenove-case.php'),
        ], 'freenove-case-config');

        // With the GPIO catalog installed, the case is conjurable by slug: app('circuit')->conjure('freenove-case').
        if ($this->app->isBound('circuit')) {
            $this->app->make('circuit')->addCircuit('freenove-case', FreenoveCase::class);
        }
    }
}
