<?php

declare(strict_types=1);

namespace CsvReport;

final class Categorizer
{
    public const DEFAULT = 'Uncategorized';

    /** @param array<string, list<string>> $rules category => wildcard patterns, first match wins */
    public function __construct(private array $rules = [])
    {
    }

    public static function fromIni(string $file): self
    {
        $data = @parse_ini_file($file, true, INI_SCANNER_RAW);
        if ($data === false) {
            throw new InputError("cannot read rules from $file");
        }
        $rules = [];
        foreach ($data as $category => $section) {
            $rules[$category] = array_values((array) ($section['match'] ?? []));
        }
        return new self($rules);
    }

    public function categorize(Transaction $t): string
    {
        foreach ($this->rules as $category => $patterns) {
            foreach ($patterns as $p) {
                if (fnmatch(strtolower($p), strtolower($t->description))) {
                    return $category;
                }
            }
        }
        return self::DEFAULT;
    }
}
