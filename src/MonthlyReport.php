<?php

declare(strict_types=1);

namespace CsvReport;

final class MonthlyReport
{
    /** @var array<string, array<string, array{income: int, expenses: int}>> month => category => sums */
    private array $sums = [];

    public function __construct(private Categorizer $categorizer)
    {
    }

    /** @param iterable<Transaction> $transactions */
    public function addAll(iterable $transactions, ?string $onlyMonth = null): self
    {
        foreach ($transactions as $t) {
            if ($onlyMonth !== null && $t->month() !== $onlyMonth) {
                continue;
            }
            $cat = $this->categorizer->categorize($t);
            $this->sums[$t->month()][$cat] ??= ['income' => 0, 'expenses' => 0];
            $this->sums[$t->month()][$cat][$t->amount >= 0 ? 'income' : 'expenses'] += $t->amount;
        }
        return $this;
    }

    /** @return list<array{month: string, category: string, income: int, expenses: int, net: int}> */
    public function rows(): array
    {
        $out = [];
        $months = array_keys($this->sums);
        sort($months);
        foreach ($months as $month) {
            $cats = $this->sums[$month];
            ksort($cats, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($cats as $cat => $s) {
                $out[] = ['month' => $month, 'category' => $cat, 'income' => $s['income'],
                          'expenses' => $s['expenses'], 'net' => $s['income'] + $s['expenses']];
            }
        }
        return $out;
    }
}
