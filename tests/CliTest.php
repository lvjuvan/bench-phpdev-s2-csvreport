<?php

declare(strict_types=1);

namespace CsvReport\Tests;

use CsvReport\Cli;
use PHPUnit\Framework\TestCase;

final class CliTest extends TestCase
{
    /** @return array{int, string, string} */
    private function run_(string ...$args): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $code = (new Cli())->run($args, $out, $err);
        rewind($out);
        rewind($err);
        return [$code, stream_get_contents($out), stream_get_contents($err)];
    }

    public function testReport(): void
    {
        [$code, $out] = $this->run_('report', __DIR__ . '/fixtures/account.csv', '--rules', __DIR__ . '/fixtures/rules.ini');
        self::assertSame(0, $code);
        self::assertStringContainsString('2026-10   Groceries', $out);
        self::assertMatchesRegularExpression('/2026-11\s+Groceries\s+0\.00\s+-2 090\.65\s+-2 090\.65/', $out);
        self::assertMatchesRegularExpression('/Total\s+65 250\.00\s+-24 335\.95\s+40 914\.05/', $out);
    }

    public function testSwedishFormat(): void
    {
        [$code, $out] = $this->run_('report', __DIR__ . '/fixtures/account_se.csv', '--rules', __DIR__ . '/fixtures/rules.ini');
        self::assertSame(0, $code);
        // Output should be identical to the English CSV report
        self::assertStringContainsString('2026-10   Groceries', $out);
        self::assertMatchesRegularExpression('/2026-11\s+Groceries\s+0\.00\s+-2 090\.65\s+-2 090\.65/', $out);
        self::assertMatchesRegularExpression('/Total\s+65 250\.00\s+-24 335\.95\s+40 914\.05/', $out);
    }

    public function testMonthFilterAndUncategorized(): void
    {
        [$code, $out] = $this->run_('report', __DIR__ . '/fixtures/account.csv', '--month=2026-11');
        self::assertSame(0, $code);
        self::assertStringNotContainsString('2026-10', $out);
        self::assertStringContainsString('Uncategorized', $out);
    }

    public function testErrors(): void
    {
        self::assertSame(2, $this->run_('report')[0]);
        self::assertSame(2, $this->run_('report', 'x.csv', '--month', 'november')[0]);
        self::assertSame(2, $this->run_('report', 'x.csv', '--colour', 'red')[0]);
        [$code, , $err] = $this->run_('report', '/nonexistent.csv');
        self::assertSame(1, $code);
        self::assertStringContainsString('cannot open', $err);
    }
}
