<?php

declare(strict_types=1);

namespace CsvReport;

final class Cli
{
    /** @param list<string> $argv without the program name */
    public function run(array $argv, $stdout = STDOUT, $stderr = STDERR): int
    {
        $command = array_shift($argv);
        if ($command !== 'report') {
            fwrite($stderr, "usage: csvreport report FILE [--rules FILE] [--month YYYY-MM]\n");
            return 2;
        }
        $file = null;
        $opts = ['rules' => null, 'month' => null];
        while ($argv !== []) {
            $a = array_shift($argv);
            if (str_starts_with($a, '--')) {
                [$name, $value] = str_contains($a, '=') ? explode('=', substr($a, 2), 2) : [substr($a, 2), array_shift($argv)];
                if (!array_key_exists($name, $opts) || $value === null) {
                    fwrite($stderr, "unknown or incomplete option: $a\n");
                    return 2;
                }
                $opts[$name] = $value;
            } elseif ($file === null) {
                $file = $a;
            } else {
                fwrite($stderr, "unexpected argument: $a\n");
                return 2;
            }
        }
        if ($file === null) {
            fwrite($stderr, "usage: csvreport report FILE [--rules FILE] [--month YYYY-MM]\n");
            return 2;
        }
        if ($opts['month'] !== null && !preg_match('/^\d{4}-\d{2}$/', $opts['month'])) {
            fwrite($stderr, "--month must be YYYY-MM\n");
            return 2;
        }
        try {
            $categorizer = $opts['rules'] ? Categorizer::fromIni($opts['rules']) : new Categorizer();
            $report = (new MonthlyReport($categorizer))->addAll((new CsvReader())->read($file), $opts['month']);
            fwrite($stdout, (new TableRenderer())->render($report->rows()));
            return 0;
        } catch (InputError $e) {
            fwrite($stderr, 'error: ' . $e->getMessage() . "\n");
            return 1;
        }
    }
}
