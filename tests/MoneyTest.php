<?php

declare(strict_types=1);

namespace CsvReport\Tests;

use CsvReport\InputError;
use CsvReport\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testParse(): void
    {
        self::assertSame(-123450, Money::parse('-1234.50'));
        self::assertSame(5, Money::parse('0.05'));
        self::assertSame(1200, Money::parse(' 12 '));
        self::assertSame(1230, Money::parse('12.3'));
    }

    public function testParseSwedishValid(): void
    {
        // Swedish format with space thousands separator and comma decimal
        self::assertSame(1230, Money::parse('12,30'));
        self::assertSame(1250000, Money::parse('12 500,00'));
    }

    public function testParseRejects(): void
    {
        $this->expectException(InputError::class);
        Money::parse('12,3a');
    }

    public function testFormat(): void
    {
        self::assertSame('-1 234.50', Money::format(-123450));
        self::assertSame('0.05', Money::format(5));
        self::assertSame('1 000 000.00', Money::format(100000000));
    }
}
