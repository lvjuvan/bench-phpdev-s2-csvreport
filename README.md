# csvreport

Turns a bank account export (CSV) into a monthly spending report per category.

    bin/csvreport report examples/account.csv --rules examples/rules.ini
    bin/csvreport report examples/account.csv --rules examples/rules.ini --month 2026-11

Input: a header line `Date,Description,Amount,Balance`, dates `YYYY-MM-DD`, amounts
with a dot as decimal sign (`-123.45`). Categories come from an INI file: each
section is a category with `match[] = "PATTERN"` lines (shell-style wildcards, case
insensitive, matched against the description). Unmatched rows are `Uncategorized`.

Exit codes: 0 ok, 1 bad input, 2 bad usage.

    composer install && vendor/bin/phpunit
