<?php

declare(strict_types=1);

namespace CsvReport\Tests;

use CsvReport\Cli;
use PHPUnit\Framework\TestCase;

final class RecurringTest extends TestCase
{
    private function run_(string ...$args): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $code = (new Cli())->run($args, $out, $err);
        rewind($out);
        rewind($err);
        return [$code, stream_get_contents($out), stream_get_contents($err)];
    }

    public function testNoRecurring(): void
    {
        [$code, $out] = $this->run_('recurring', __DIR__ . '/fixtures/account.csv');
        self::assertSame(0, $code);
        self::assertStringContainsString('No recurring payments.', $out);
    }

    public function testJsonEmpty(): void
    {
        [$code, $out] = $this->run_('recurring', __DIR__ . '/fixtures/account.csv', '--format=json');
        self::assertSame(0, $code);
        self::assertSame("[]\n", $out);
    }
}
?>