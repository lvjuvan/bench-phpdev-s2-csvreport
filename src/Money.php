<?php

declare(strict_types=1);

namespace CsvReport;

final class Money
{
    /** "-1234.50" -> -123450. Throws InputError on anything else. */
    public static function parse(string $text): int
    {
        $t = trim($text);
        // Remove spaces (including non‑breaking) used as thousand separators and convert comma decimal to dot
        $t = preg_replace('/[\s\xC2\xA0]+/', '', $t);
        $t = str_replace(',', '.', $t);
        if (!preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $t, $m)) {
            throw new InputError("not an amount: '$text'");
        }
        $minor = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '0', 2, '0');
        return $m[1] === '-' ? -$minor : $minor;
    }

    /** -123450 -> "-1 234.50" */
    public static function format(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $abs = abs($minor);
        return $sign . number_format(intdiv($abs, 100), 0, '.', ' ') . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
