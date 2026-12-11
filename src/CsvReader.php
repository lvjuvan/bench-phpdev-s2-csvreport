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
        // Detect and strip UTF-8 BOM if present
        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            throw new InputError("$file: empty file");
        }
        // Remove BOM
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        // Determine delimiter based on first line (comma or semicolon)
        $delimiter = strpos($firstLine, ';') !== false ? ';' : ',';
        // Parse header using detected delimiter
        $header = str_getcsv($firstLine, $delimiter, '"', '');
        // Normalize header names to lower case without whitespace
        $normalizedHeader = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        // Accept both English and Swedish header names
        $expectedEnglish = ['date', 'description', 'amount', 'balance'];
        $expectedSwedish = ['datum', 'text', 'belopp', 'saldo'];
        if ($normalizedHeader !== $expectedEnglish && $normalizedHeader !== $expectedSwedish) {
            fclose($fh);
            throw new InputError("$file: expected the header Date,Description,Amount,Balance or Datum,Text,Belopp,Saldo");
        }
        // If Swedish, map to English order (they are already in same order)
        // Continue reading rows with same delimiter
        $rows = [];
        $line = 1; // header line counted as line 1
        while (($cols = fgetcsv($fh, null, $delimiter, '"', '')) !== false) {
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
            try {
                $rows[] = new Transaction($date, trim($cols[1]), Money::parse($cols[2]),
                    trim($cols[3]) === '' ? null : Money::parse($cols[3]));
            } catch (InputError $e) {
                fclose($fh);
                throw new InputError("$file:$line: " . $e->getMessage());
            }
        }
        fclose($fh);
        return $rows;

        $rows = [];
        $line = 1;
        while (($cols = fgetcsv($fh, null, ',', '"', '')) !== false) {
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
            try {
                $rows[] = new Transaction($date, trim($cols[1]), Money::parse($cols[2]),
                    trim($cols[3]) === '' ? null : Money::parse($cols[3]));
            } catch (InputError $e) {
                fclose($fh);
                throw new InputError("$file:$line: " . $e->getMessage());
            }
        }
        fclose($fh);
        return $rows;
    }
}
