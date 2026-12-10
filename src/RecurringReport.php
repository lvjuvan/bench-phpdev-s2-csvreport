<?php

declare(strict_types=1);

namespace CsvReport;

use DateTimeImmutable;

final class RecurringReport
{
    /** @var array<string, list<Transaction>> */
    private array $groups = [];

    public function addAll(iterable $transactions): self
    {
        foreach ($transactions as $t) {
            if ($t->amount >= 0) {
                continue; // only expenses
            }
            $key = $this->normalize($t->description);
            $this->groups[$key][] = $t;
        }
        return $this;
    }

    /** @return list<array{counterparty:string,cadence:string,amount:string,count:int,last:string,next:string}> */
    public function rows(): array
    {
        $out = [];
        foreach ($this->groups as $counterparty => $transactions) {
            if (count($transactions) < 3) {
                continue;
            }
            usort($transactions, fn($a, $b) => $a->date <=> $b->date);
            $gaps = [];
            $prev = null;
            foreach ($transactions as $t) {
                if ($prev !== null) {
                    $gaps[] = $t->date->diff($prev->date)->days;
                }
                $prev = $t;
            }
            $cadence = null;
            if (array_reduce($gaps, fn($c,$g)=>$c && $g >= 27 && $g <= 33, true)) {
                $cadence = 'monthly';
            } elseif (array_reduce($gaps, fn($c,$g)=>$c && $g >= 6 && $g <= 8, true)) {
                $cadence = 'weekly';
            }
            if ($cadence === null) {
                continue;
            }
            $amounts = array_map(fn($t) => $t->amount, $transactions);
            sort($amounts, SORT_NUMERIC);
            $n = count($amounts);
            if ($n % 2 === 1) {
                $median = $amounts[intdiv($n, 2)];
            } else {
                $median = intdiv($amounts[$n/2 - 1] + $amounts[$n/2], 2);
            }
            // check 10% tolerance
            $within = true;
            foreach ($amounts as $amt) {
                if (abs($amt - $median) > 0.1 * abs($median)) {
                    $within = false;
                    break;
                }
            }
            if (!$within) {
                continue;
            }
            $last = end($transactions)->date;
            $meanGap = (int) round(array_sum($gaps) / count($gaps));
            $nextDate = $last->add(new \DateInterval('P' . $meanGap . 'D'));
            $out[] = [
                'counterparty' => $counterparty,
                'cadence' => $cadence,
                'amount' => Money::format($median),
                'count' => count($transactions),
                'last' => $last->format('Y-m-d'),
                'next' => $nextDate->format('Y-m-d'),
            ];
        }
        usort($out, fn($a,$b)=>strcmp($a['counterparty'], $b['counterparty']));
        return $out;
    }

    private function normalize(string $desc): string
    {
        $desc = strtolower($desc);
        $words = preg_split('/\s+/', $desc);
        $months = ['januari','februari','mars','april','maj','juni','juli','augusti','september','oktober','november','december','january','february','march','april','may','june','july','august','september','october','november','december'];
        $filtered = [];
        foreach ($words as $w) {
            if ($w === '' ) continue;
            if (preg_match('/\d/', $w)) continue;
            if (in_array($w, $months, true)) continue;
            $filtered[] = $w;
        }
        return trim(preg_replace('/\s+/', ' ', implode(' ', $filtered)));
    }
}
?>