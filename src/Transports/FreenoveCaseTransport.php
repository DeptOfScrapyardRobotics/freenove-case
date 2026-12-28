<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Transports;

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseCommand;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseReading;
use DeptOfScrapyardRobotics\Actuators\FreenoveCase\FreenoveCaseException;
use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;

/**
 * The expansion board's registers over I2C. Every call is one checked transaction. A write is the register, then its
 * bytes. A read is the register, then a repeated START and the bytes, the way Freenove's own code reads it. A bus
 * that refuses any part throws; nothing is answered in its place.
 */
class FreenoveCaseTransport
{
    public function __construct(
        protected readonly I2CTransport $bus,
    ) {}

    public function bus(): I2CTransport
    {
        return $this->bus;
    }

    /** @throws FreenoveCaseException when the bus does not take it, or gives another number of bytes */
    public function read(FreenoveCaseReading $register): string
    {
        $bytes = $this->run((new Transaction)->write(chr($register->value))->read($register->length()), "read of {$register->name}")[0] ?? '';

        if (strlen($bytes) !== $register->length()) {
            throw FreenoveCaseException::wrongLength("read of {$register->name}", $register->length(), strlen($bytes));
        }

        return $bytes;
    }

    /** @throws FreenoveCaseException when the bus does not take it */
    public function write(FreenoveCaseCommand $command, string $bytes): void
    {
        $this->run((new Transaction)->write(chr($command->value).$bytes), "write of {$command->name}");
    }

    /** @return list<string> what the transaction's reads brought in */
    private function run(Transaction $transaction, string $what): array
    {
        try {
            $outcome = TransactionRunner::run($this->bus, $transaction);
        } catch (GPIOLevelException $refusal) {
            throw FreenoveCaseException::busCannotSend($this->bus::class, $refusal);
        }

        return $outcome->completed ? $outcome->reads : throw FreenoveCaseException::refused($what);
    }
}
