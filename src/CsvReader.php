<?php

declare(strict_types=1);

namespace CsvReport;

final class CsvReader
{
    private const HEADER = ['date', 'description', 'amount', 'balance'];

    /** @return list<Transaction> */
    public function read(string $file): iterable
    {
        $fh = @fopen($file, 'r');
        if ($fh === false) {
            throw new InputError("cannot open $file");
        }
        $header = fgetcsv($fh, null, ',', '"', '');
        if ($header === false || array_map(fn ($h) => strtolower(trim((string) $h)), $header) !== self::HEADER) {
            fclose($fh);
            throw new InputError("$file: expected the header Date,Description,Amount,Balance");
        }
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
                $transaction = new Transaction($date, trim($cols[1]), Money::parse($cols[2]),
                    trim($cols[3]) === '' ? null : Money::parse($cols[3]));
                yield $transaction;
            } catch (InputError $e) {
                fclose($fh);
                throw new InputError("$file:$line: " . $e->getMessage());
            }
        }
        fclose($fh);

    }
}
