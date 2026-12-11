<?php

declare(strict_types=1);

namespace CsvReport;

final class RecurringReport
{
    private const MONTH_NAMES_EN = [
        'january','february','march','april','may','june','july','august','september','october','november','december',
    ];
    private const MONTH_NAMES_SV = [
        'januari','februari','mars','april','maj','juni','juli','augusti','september','oktober','november','december',
    ];

    /**
     * @param iterable<Transaction> $transactions
     * @return list<array{counterparty:string,cadence:string,amount:int,count:int,last:string,next:string}>
     */
    public function findRecurring(iterable $transactions): array
    {
        $groups = [];
        foreach ($transactions as $t) {
            // Only consider expenses (negative amounts)
            if ($t->amount >= 0) {
                continue;
            }
            $norm = $this->normalizeDescription($t->description);
            $date = $t->date;
            $groups[$norm][] = ['date' => $date, 'amount' => $t->amount];
        }
        $result = [];
        foreach ($groups as $counterparty => $items) {
            if (count($items) < 3) {
                continue;
            }
            // sort by date
            usort($items, fn($a,$b) => $a['date'] <=> $b['date']);
            // compute gaps in days
            $gaps = [];
            for ($i = 1; $i < count($items); $i++) {
                $diff = $items[$i]['date']->diff($items[$i-1]['date'])->days;
                $gaps[] = $diff;
            }
            $monthly = array_reduce($gaps, fn($carry,$g) => $carry && $g >= 27 && $g <= 33, true);
            $weekly = array_reduce($gaps, fn($carry,$g) => $carry && $g >= 6 && $g <= 8, true);
            if (!($monthly || $weekly)) {
                continue;
            }
            // median amount (use absolute values)
            $amounts = array_map(fn($i) => abs($i['amount']), $items);
            sort($amounts);
            $cnt = count($amounts);
            if ($cnt % 2 === 1) {
                $median = $amounts[intdiv($cnt, 2)];
            } else {
                $mid = $cnt / 2;
                $median = intdiv($amounts[$mid - 1] + $amounts[$mid], 2);
            }
            // filter by 10% tolerance
            $toleranceLow = $median * 0.9;
            $toleranceHigh = $median * 1.1;
            foreach ($items as $it) {
                $abs = abs($it['amount']);
                if ($abs < $toleranceLow || $abs > $toleranceHigh) {
                    continue 2; // skip this group
                }
            }
            // compute cadence string
            $cadence = $monthly ? 'monthly' : 'weekly';
            // compute median amount in minor units (use median of signed amounts)
            $signedAmounts = array_map(fn($i) => $i['amount'], $items);
            sort($signedAmounts);
            if ($cnt % 2 === 1) {
                $medianSigned = $signedAmounts[intdiv($cnt, 2)];
            } else {
                $mid = $cnt / 2;
                $medianSigned = intdiv($signedAmounts[$mid - 1] + $signedAmounts[$mid], 2);
            }
            // last date
            $lastDate = end($items)['date'];
            // mean gap
            $meanGap = array_sum($gaps) / count($gaps);
            $meanGapRounded = (int) round($meanGap, 0, PHP_ROUND_HALF_UP);
            $nextDate = (clone $lastDate)->modify("+{$meanGapRounded} days")->format('Y-m-d');
            $result[] = [
                'counterparty' => $counterparty,
                'cadence' => $cadence,
                'amount' => $medianSigned,
                'count' => $cnt,
                'last' => $lastDate->format('Y-m-d'),
                'next' => $nextDate,
            ];
        }
        // sort by counterparty
        usort($result, fn($a,$b) => $a['counterparty'] <=> $b['counterparty']);
        return $result;
    }

    private function normalizeDescription(string $desc): string
    {
        $words = preg_split('/\s+/', strtolower($desc));
        $filtered = [];
        foreach ($words as $w) {
            if ($w === '' ) continue;
            if (preg_match('/\d/', $w)) {
                continue;
            }
            if (in_array($w, self::MONTH_NAMES_EN, true) || in_array($w, self::MONTH_NAMES_SV, true)) {
                continue;
            }
            $filtered[] = $w;
        }
        return implode(' ', $filtered);
    }
}
?>