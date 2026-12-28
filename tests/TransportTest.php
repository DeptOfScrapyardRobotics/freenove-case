<?php

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseCommand;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseReading;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support\FakeBoardOnI2C;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Transports\FreenoveCaseTransport;

it('reads a register as its byte, a repeated START, and the bytes', function () {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);

    expect($transport->read(FreenoveCaseReading::BRAND))->toBe("FREENOVE\0")
        ->and($bus->shapes())->toBe(['write read'])
        ->and($bus->transactions[0]->segments()[0]->bytes)->toBe("\xFD")
        ->and($transport->bus())->toBe($bus);
});

it('writes a register and its bytes as one message', function () {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);

    $transport->write(FreenoveCaseCommand::FAN_DUTIES, "\x01\x02\x03");

    expect($bus->shapes())->toBe(['write'])
        ->and($bus->transactions[0]->segments()[0]->bytes)->toBe("\x06\x01\x02\x03");
});

it('asks for every reading the number of bytes the board gives for it', function (FreenoveCaseReading $register) {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);

    expect(strlen($transport->read($register)))->toBe($register->length())
        ->and($bus->board->log)->toBe([sprintf('read 0x%02X %d', $register->value, $register->length())]);
})->with(FreenoveCaseReading::cases());

it('throws when the board refuses a write, naming the register', function () {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);
    $bus->board->refuses = FreenoveCaseCommand::LED_MODE->value;

    expect(fn () => $transport->write(FreenoveCaseCommand::LED_MODE, "\x01"))
        ->toThrow(FreenoveCaseException::class, 'write of LED_MODE: the bus did not take it');
});

it('throws when the board is off the bus, and answers nothing in its place', function () {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);
    $bus->board->present = false;

    expect(fn () => $transport->read(FreenoveCaseReading::TEMPERATURE))
        ->toThrow(FreenoveCaseException::class, 'read of TEMPERATURE: the bus did not take it');
});

it('throws when a read comes back short', function () {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);
    $bus->board->short_reads = 2;

    expect(fn () => $transport->read(FreenoveCaseReading::TACHOMETERS))
        ->toThrow(FreenoveCaseException::class, 'read of TACHOMETERS is 10 bytes; got 2');
});

it('throws when the bus cannot perform the transaction', function () {
    $transport = new FreenoveCaseTransport($bus = new FakeBoardOnI2C);
    $bus->unable = true;

    expect(fn () => $transport->write(FreenoveCaseCommand::SAVE, "\x01"))
        ->toThrow(FreenoveCaseException::class, 'cannot talk on its bus');
});
