<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Tests\Support;

use GeneralPurposeIO\Contracts\I2C\I2CException;
use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transacts;
use GeneralPurposeIO\I2C\I2CTransport;

/**
 * The board at its I2C address. A write's first byte is the register, the rest its data; a read takes bytes from
 * the register last written. Each transaction it is handed is kept.
 */
final class FakeBoardOnI2C extends I2CTransport implements Transacts
{
    /** @var list<Transaction> */
    public array $transactions = [];

    /** A bus that cannot perform what it is handed. */
    public bool $unable = false;

    public function __construct(public readonly FakeFreenoveBoard $board = new FakeFreenoveBoard, int $address = 0x21)
    {
        parent::__construct($address);
    }

    public function transact(Transaction $transaction): TransactionOutcome
    {
        $this->transactions[] = $transaction;

        if ($this->unable) {
            throw I2CException::segmentUnsupported(SegmentKind::WAIT->value, self::class);
        }

        if (! $this->board->present) {
            return TransactionOutcome::refused(0);
        }

        $register = null;
        $reads = [];

        foreach ($transaction->segments() as $position => $segment) {
            if ($segment->kind === SegmentKind::WRITE) {
                $register = ord($segment->bytes[0]);

                if (! $this->board->write($register, substr($segment->bytes, 1))) {
                    return TransactionOutcome::refused($position, $reads);
                }
            } elseif ($segment->kind === SegmentKind::READ) {
                $reads[] = $this->board->read($register, $segment->length);
            }
        }

        return TransactionOutcome::completed($reads);
    }

    /** @return list<string> each transaction's segment kinds, as SegmentKind values */
    public function shapes(): array
    {
        return array_map(
            fn (Transaction $transaction): string => implode(' ', array_map(fn ($segment): string => $segment->kind->value, $transaction->segments())),
            $this->transactions,
        );
    }

    public function handle(): string
    {
        return 'fake';
    }

    public function probe(): bool
    {
        return $this->board->present;
    }

    public function read(int $len): array|false
    {
        return false;
    }

    public function write(array|string $data): int
    {
        return -1;
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        return false;
    }

    public function bulkWrite(array|string $messages): array|false
    {
        return false;
    }

    protected function release(): void {}
}
