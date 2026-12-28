<?php

namespace App\Services;

/**
 * Turns the saved before and after values of an audit event into field-by-field changes.
 * It only presents what was recorded; pass it values that have already been redacted.
 */
class AuditChangeSummary
{
    /** Bookkeeping that is shown elsewhere on the page or only in the full record. */
    private const IGNORED = ['audit_actor', 'audit_context', 'deleted', 'created_at', 'updated_at', 'computation_fingerprint'];

    /** Saved payroll line items: relation => [label, name column, type column]. */
    private const LINES = [
        'earnings' => ['Earning', 'earning_name_snapshot', 'earning_type_id'],
        'deductions' => ['Deduction', 'deduction_name_snapshot', 'deduction_type_id'],
        'employerContributions' => ['Employer share', 'contribution_type_snapshot', 'contribution_rate_id'],
    ];

    private const LINE_IDENTIFIERS = ['payroll_earning_id', 'payroll_deduction_id', 'employer_contribution_id', 'payroll_detail_id'];

    private const MONEY = '/(_pay|_earnings|_deductions|_deduction|_lbp|_before_lbp|_amount|_salary|_income|_tax|^amount|^basic_rate)$/';

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @return array{reasons: list<string>, groups: list<array{title: string, rows: list<array{field: string, before: ?string, after: ?string}>, unchanged: int}>, unchangedEmployees: int}
     */
    public function summarize(?array $before, ?array $after): array
    {
        $reasons = [];
        if (! isset($before['reason'])) {
            $reasons = $this->text($after['reason'] ?? null);
            unset($after['reason']);
        }
        /* The operation's own description only adds something when the event states no reason, or a person typed one. */
        if ($reasons === [] || ($after['audit_context']['reason_source'] ?? null) === 'user') {
            $reasons = array_merge($reasons, $this->text($after['audit_context']['reason'] ?? null));
        }

        $oldDetails = $this->details($before);
        $newDetails = $this->details($after);
        unset($before['details'], $after['details']);

        $groups = [];
        $record = $this->compare($before ?? [], $after ?? []);
        $unchangedEmployees = 0;
        if ($record['rows'] !== []) {
            $title = $this->employee($after) ?? $this->employee($before) ?? ($oldDetails + $newDetails === [] ? 'Record' : 'Run totals');
            $groups[] = ['title' => $title] + $record;
        }
        foreach (array_keys($oldDetails + $newDetails) as $key) {
            $old = $oldDetails[$key] ?? [];
            $new = $newDetails[$key] ?? [];
            $comparison = $this->compare($old, $new);
            if ($comparison['rows'] === []) {
                $unchangedEmployees++;

                continue;
            }
            $suffix = match (true) {
                $old === [] && $before !== null && $before !== [] => ' (added)',
                $new === [] => ' (removed)',
                default => '',
            };
            $groups[] = ['title' => ($this->employee($new) ?? $this->employee($old) ?? 'Payroll detail').$suffix] + $comparison;
        }

        return ['reasons' => array_values(array_unique($reasons)), 'groups' => $groups, 'unchangedEmployees' => $unchangedEmployees];
    }

    /** @return list<string> */
    private function text(mixed $value): array
    {
        return is_string($value) && trim($value) !== '' ? [trim($value)] : [];
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<int|string, array<string, mixed>>
     */
    private function details(?array $values): array
    {
        $details = [];
        foreach (is_array($values['details'] ?? null) ? $values['details'] : [] as $index => $detail) {
            if (is_array($detail)) {
                $details[$detail['employee_id'] ?? $detail['payroll_detail_id'] ?? 'row-'.$index] = $detail;
            }
        }

        return $details;
    }

    /** @param  array<string, mixed>|null  $values */
    private function employee(?array $values): ?string
    {
        if (! is_string($values['employee_name_snapshot'] ?? null)) {
            return null;
        }

        return $values['employee_name_snapshot'].(isset($values['employee_number_snapshot']) ? ' · '.$values['employee_number_snapshot'] : '');
    }

    /**
     * A null value was recorded as empty; a missing one was not recorded on that side.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{rows: list<array{field: string, before: ?string, after: ?string}>, unchanged: int}
     */
    private function compare(array $before, array $after): array
    {
        $old = $this->flatten($before);
        $new = $this->flatten($after);
        $rows = [];
        $unchanged = 0;
        foreach (array_keys($old + $new) as $key) {
            $was = $old[$key] ?? null;
            $is = $new[$key] ?? null;
            /* A line that exists on only one side is summed up by its amount. */
            if (($was === null && $is['detailOfLine'] && ! isset($old[$is['line']]))
                || ($is === null && $was['detailOfLine'] && ! isset($new[$was['line']]))) {
                continue;
            }
            if (($was['value'] ?? null) === ($is['value'] ?? null)) {
                $unchanged++;

                continue;
            }
            $rows[] = ['field' => ($is ?? $was)['label'], 'before' => $was === null ? null : ($was['value'] ?? 'None'), 'after' => $is === null ? null : ($is['value'] ?? 'None')];
        }

        return ['rows' => $rows, 'unchanged' => $unchanged];
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<string, array{label: string, value: ?string, line: string, detailOfLine: bool}>
     */
    private function flatten(array $values, string $path = '', string $prefix = ''): array
    {
        $flat = [];
        foreach ($values as $key => $value) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }
            if (isset(self::LINES[$key]) && is_array($value)) {
                $flat += $this->lines($value, ...self::LINES[$key]);

                continue;
            }
            $label = $prefix.(is_int($key) ? '#'.($key + 1) : $this->label($key));
            if (is_array($value) && $value !== [] && ! $this->isListOfValues($value)) {
                $flat += $this->flatten($value, $path.$key.'.', $label.' · ');

                continue;
            }
            $flat[$path.$key] = ['label' => $label, 'value' => $this->value((string) $key, $value), 'line' => $path.$key, 'detailOfLine' => false];
        }

        return $flat;
    }

    /**
     * Line items are matched by component, because recomputation can replace their rows.
     *
     * @param  array<int, mixed>  $lines
     * @return array<string, array{label: string, value: ?string, line: string, detailOfLine: bool}>
     */
    private function lines(array $lines, string $kind, string $nameColumn, string $typeColumn): array
    {
        $flat = [];
        $seen = [];
        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }
            $type = $line[$typeColumn] ?? '?';
            $name = trim((string) ($line[$nameColumn] ?? ''));
            $identity = $kind.':'.$type.':'.$name;
            $seen[$identity] = ($seen[$identity] ?? 0) + 1;
            $key = $identity.':'.$seen[$identity];
            $label = $kind.': '.($name !== '' ? $name : '#'.$type).($seen[$identity] > 1 ? ' ('.$seen[$identity].')' : '');

            $flat[$key] = ['label' => $label, 'value' => $this->value('amount', $line['amount'] ?? null), 'line' => $key, 'detailOfLine' => false];
            foreach ($line as $column => $value) {
                if ($column === 'amount' || $column === $nameColumn || $column === $typeColumn
                    || in_array($column, self::LINE_IDENTIFIERS, true) || in_array($column, self::IGNORED, true)) {
                    continue;
                }
                $flat[$key.'.'.$column] = ['label' => $label.' · '.$this->label($column), 'value' => $this->value($column, $value), 'line' => $key, 'detailOfLine' => true];
            }
        }

        return $flat;
    }

    /** @param  array<int|string, mixed>  $value */
    private function isListOfValues(array $value): bool
    {
        return array_is_list($value) && array_all($value, fn (mixed $item): bool => ! is_array($item));
    }

    private function label(string $key): string
    {
        $words = ucfirst(str_replace('_', ' ', $key));

        return preg_replace(
            ['/\bnthp\b/i', '/\blbp\b/i', '/\bid\b/i', '/\bgsis\b/i', '/\btin\b/i'],
            ['NTHP', 'LBP', 'ID', 'GSIS', 'TIN'],
            $words,
        ) ?? $words;
    }

    /** Equal amounts must compare equal however they were cast when saved, so money is formatted first. */
    private function value(string $key, mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            return implode(', ', array_map(fn (mixed $item): string => $this->value($key, $item) ?? 'None', $value));
        }
        if (is_numeric($value) && preg_match(self::MONEY, $key) === 1) {
            return number_format((float) $value, 2);
        }
        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        }

        return (string) $value;
    }
}
