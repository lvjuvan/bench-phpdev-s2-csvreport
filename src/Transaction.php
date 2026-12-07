<?php

declare(strict_types=1);

namespace CsvReport;

/** One account row. Amounts are in minor units (öre) to avoid float drift. */
final class Transaction
{
    public function __construct(
        public readonly \DateTimeImmutable $date,
        public readonly string $description,
        public readonly int $amount,
        public readonly ?int $balance = null,
    ) {
    }

    public function month(): string
    {
        return $this->date->format('Y-m');
    }
}
