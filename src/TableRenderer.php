<?php

declare(strict_types=1);

namespace CsvReport;

final class TableRenderer
{
    /** @param list<array{month: string, category: string, income: int, expenses: int, net: int}> $rows */
    public function render(array $rows): string
    {
        if ($rows === []) {
            return "No transactions.\n";
        }
        $out = sprintf("%-8s  %-20s %14s %14s %14s\n", 'Month', 'Category', 'Income', 'Expenses', 'Net');
        $month = null;
        $total = ['income' => 0, 'expenses' => 0, 'net' => 0];
        foreach ($rows as $r) {
            if ($month !== null && $r['month'] !== $month) {
                $out .= "\n";
            }
            $out .= sprintf("%-8s  %-20s %14s %14s %14s\n", $r['month'] === $month ? '' : $r['month'],
                mb_strimwidth($r['category'], 0, 20, '…'), Money::format($r['income']),
                Money::format($r['expenses']), Money::format($r['net']));
            $month = $r['month'];
            foreach ($total as $k => $_) {
                $total[$k] += $r[$k];
            }
        }
        $out .= str_repeat('-', 74) . "\n";
        $out .= sprintf("%-8s  %-20s %14s %14s %14s\n", 'Total', '', Money::format($total['income']),
            Money::format($total['expenses']), Money::format($total['net']));
        return $out;
    }
}
