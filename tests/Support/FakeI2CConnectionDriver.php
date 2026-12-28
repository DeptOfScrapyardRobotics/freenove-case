<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support;

use GeneralPurposeIO\I2C\I2CConnectionDriver;
use GeneralPurposeIO\I2C\I2CConnectionFactory;
use GeneralPurposeIO\I2C\I2CTransport;

/** One bus with the case on it: the board where $boards has one, keyed device:address, and an OLED anywhere else. */
final class FakeI2CConnectionDriver extends I2CConnectionDriver
{
    /** @var list<string|int> every bus connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeFreenoveBoard> */
    public array $boards = [];

    /** @var array<string, FakeOledOnI2C> every OLED handed out */
    public array $oleds = [];

    protected function newConnection(int|string $device): I2CConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeI2CConnectionFactory($device, $this);
    }

    protected function getTransport(string|int $device, int $slave_address): I2CTransport
    {
        $key = "{$device}:{$slave_address}";

        return isset($this->boards[$key])
            ? new FakeBoardOnI2C($this->boards[$key], $slave_address)
            : $this->oleds[$key] ??= new FakeOledOnI2C($slave_address);
    }

    protected function closeConnection(mixed $handle): void {}
}
