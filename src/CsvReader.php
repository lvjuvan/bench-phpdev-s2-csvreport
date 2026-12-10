<?php

declare(strict_types=1);

namespace CsvReport;

final class CsvReader
{
    private const HEADER = ['date', 'description', 'amount', 'balance'];

    /** @return list<Transaction> */
    public function read(string $file): array
    {
        $fh = @fopen($file, 'r');
        if ($fh === false) {
            throw new InputError("cannot open $file");
        }
        // Read first line to detect delimiter and header language
        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            throw new InputError("$file: empty file");
        }
        // Remove UTF-8 BOM if present
        if (str_starts_with($firstLine, "\xEF\xBB\xBF")) {
            $firstLine = substr($firstLine, 3);
        }
        $firstLine = rtrim($firstLine, "\r\n");
        $delim = str_contains($firstLine, ';') ? ';' : ',';
        $header = str_getcsv($firstLine, $delim, '"', '');
        $headerNorm = array_map(fn($h)=>strtolower(trim((string)$h)), $header);
        $english = ['date','description','amount','balance'];
        $swedish = ['datum','text','belopp','saldo'];
        if ($headerNorm !== $english && $headerNorm !== $swedish) {
            fclose($fh);
            throw new InputError("$file: expected the header Date,Description,Amount,Balance or Datum,Text,Belopp,Saldo");
        }
        // Continue using detected delimiter
        $expectedDelimiter = $delim;
        // Process rows using the same delimiter
        $rows = [];
        $line = 1;
        while (($cols = fgetcsv($fh, null, $expectedDelimiter, '"', '')) !== false) {
            $line++;
            if ($cols === [null]) {
                continue;                                   // blank line
            }
            if (count($cols) !== 4) {
                fclose($fh);
                throw new InputError("$file:$line: expected 4 columns, got " . count($cols));
            }
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($cols[0]));
            if ($date === false) {
                fclose($fh);
                throw new InputError("$file:$line: not a date: '{$cols[0]}'");
            }
            // Normalize amount strings: remove spaces (including non‑breaking) and replace comma with dot
            $normAmount = str_replace([' ', "\xC2\xA0"], '', $cols[2]);
            $normAmount = str_replace(',', '.', $normAmount);
            $normBalance = $cols[3] === '' ? '' : str_replace([' ', "\xC2\xA0"], '', $cols[3]);
            $normBalance = $normBalance === '' ? '' : str_replace(',', '.', $normBalance);
            try {
                $rows[] = new Transaction($date, trim($cols[1]), Money::parse($normAmount),
                    trim($normBalance) === '' ? null : Money::parse($normBalance));
            } catch (InputError $e) {
                fclose($fh);
                throw new InputError("$file:$line: " . $e->getMessage());
            }
        }
        fclose($fh);
        return $rows;

    }
}
