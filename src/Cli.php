<?php

declare(strict_types=1);

namespace CsvReport;

final class Cli
{
    /** @param list<string> $argv without the program name */
    public function run(array $argv, $stdout = STDOUT, $stderr = STDERR): int
    {
        $command = array_shift($argv);
        if ($command === 'report') {
            // Parse report options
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
        } elseif ($command === 'recurring') {
            // Parse recurring options
            $format = 'table';
            $file = null;
            while ($argv !== []) {
                $a = array_shift($argv);
                if (str_starts_with($a, '--')) {
                    [$name, $value] = str_contains($a, '=') ? explode('=', substr($a, 2), 2) : [substr($a, 2), array_shift($argv)];
                    if ($name === 'format') {
                        if (!in_array($value, ['table', 'json'], true)) {
                            fwrite($stderr, "unknown format: $value\n");
                            return 2;
                        }
                        $format = $value;
                    } else {
                        fwrite($stderr, "unknown option: $a\n");
                        return 2;
                    }
                } elseif ($file === null) {
                    $file = $a;
                } else {
                    fwrite($stderr, "unexpected argument: $a\n");
                    return 2;
                }
            }
            if ($file === null) {
                fwrite($stderr, "usage: csvreport recurring FILE [--format=table|json]\n");
                return 2;
            }
            try {
                $transactions = (new CsvReader())->read($file);
                $recurring = (new RecurringReport())->findRecurring($transactions);
                if ($format === 'json') {
                    // format amount as string with two decimals, no thousands separator
                    $jsonData = array_map(function($r) {
                        $amount = $r['amount'];
                        $sign = $amount < 0 ? '-' : '';
                        $abs = abs($amount);
                        $formatted = $sign . number_format($abs / 100, 2, '.', '');
                        $r['amount'] = $formatted;
                        return $r;
                    }, $recurring);
                    fwrite($stdout, json_encode($jsonData, JSON_PRETTY_PRINT));
                } else {
                    // simple table output
                    $out = sprintf("%-30s %-8s %14s %6s %-10s %-10s\n", 'Counterparty', 'Cadence', 'Amount', 'Count', 'Last', 'Next');
                    foreach ($recurring as $r) {
                        $out .= sprintf(
                            "%-30s %-8s %14s %6d %-10s %-10s\n",
                            $r['counterparty'],
                            $r['cadence'],
                            Money::format($r['amount']),
                            $r['count'],
                            $r['last'],
                            $r['next']
                        );
                    }
                    fwrite($stdout, $out);
                }
                return 0;
            } catch (InputError $e) {
                fwrite($stderr, 'error: ' . $e->getMessage() . "\n");
                return 1;
            }
        } else {
            fwrite($stderr, "usage: csvreport [report|recurring] FILE [options]\n");
            return 2;
        }
    }
}
