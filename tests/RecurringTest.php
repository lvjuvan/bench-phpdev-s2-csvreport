<?php

declare(strict_types=1);

namespace CsvReport\Tests;

use CsvReport\Cli;
use PHPUnit\Framework\TestCase;

final class RecurringTest extends TestCase
{
    private function runCli(array $args): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $code = (new Cli())->run($args, $out, $err);
        rewind($out);
        rewind($err);
        return [$code, stream_get_contents($out), stream_get_contents($err)];
    }

    public function testRecurringJson(): void
    {
        [$code, $out, $err] = $this->runCli(['recurring', __DIR__ . '/fixtures/recurring.csv', '--format=json']);
        self::assertSame(0, $code, "CLI returned error: $err");
        $data = json_decode($out, true);
        self::assertIsArray($data);
        // Expect one group for "rent"
        $found = false;
        foreach ($data as $group) {
            if (strpos($group['counterparty'], 'rent') !== false) {
                $found = true;
                self::assertSame('monthly', $group['cadence']);
                self::assertSame(3, $group['count']);
                // amount should be formatted as string with two decimals
                self::assertMatchesRegularExpression('/^-?\d+\.\d{2}$/', $group['amount']);
                break;
            }
        }
        self::assertTrue($found, 'Expected recurring rent group not found');
    }

    public function testRecurringTable(): void
    {
        [$code, $out, $err] = $this->runCli(['recurring', __DIR__ . '/fixtures/recurring.csv']);
        self::assertSame(0, $code, "CLI returned error: $err");
        self::assertStringContainsString('Counterparty', $out);
        self::assertStringContainsString('monthly', $out);
    }
}

?>