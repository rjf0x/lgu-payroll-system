<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Wording shown in place of stored codes. Display only: stored values, form values,
 * filters and exports keep the code itself.
 */
class DisplayLabel
{
    private const PHRASES = [
        'DIRECT_RATE' => 'Direct rate',
        'FIXED' => 'Fixed amount',
        'GRADE_STEP' => 'Salary grade and step',
        'MANUAL' => 'Manual entry',
    ];

    /** Words that are not ordinary English and keep their own capitals. */
    private const WORDS = [
        'BIR' => 'BIR',
        'DBP' => 'DBP',
        'GABE' => 'GABE',
        'GSIS' => 'GSIS',
        'HDMF' => 'HDMF',
        'IP' => 'IP',
        'LBP' => 'LBP',
        'MPL' => 'MPL',
        'PAGIBIG' => 'Pag-IBIG',
        'PERA' => 'PERA',
        'PHILHEALTH' => 'PhilHealth',
        'PLI' => 'PLI',
        'RATA' => 'RATA',
        'SSS' => 'SSS',
    ];

    /**
     * Sentence case for a code such as GSIS_LOAN. Text that a person typed in
     * ordinary capitals is returned unchanged.
     */
    public static function for(?string $code): string
    {
        $code = trim((string) $code);
        if (isset(self::PHRASES[$code])) {
            return self::PHRASES[$code];
        }
        if (preg_match('/^[A-Z0-9]+(?:_[A-Z0-9]+)*$/', $code) !== 1) {
            return $code;
        }

        return ucfirst(implode(' ', array_map(
            fn (string $word): string => self::WORDS[$word] ?? strtolower($word),
            explode('_', $code),
        )));
    }

    /** A stored network identifier in plain words. Unknown identifiers are shown as stored. */
    public static function network(?string $network): string
    {
        return match (true) {
            str_starts_with((string) $network, 'simulated:') => 'Simulated (local only)',
            str_starts_with((string) $network, 'besu:') => 'Hyperledger Besu',
            default => (string) $network,
        };
    }

    /** Wording of a status badge, shared with the filters that select by status. */
    public static function status(?string $status): string
    {
        return Str::headline(strtolower((string) $status));
    }

    /** A stored table name and key as a record reference, such as "Payroll run #4". */
    public static function record(?string $table, int|string|null $key): string
    {
        if ((string) $table === '') {
            return 'Not applicable';
        }

        $name = ucfirst(Str::singular(str_replace('_', ' ', $table)));

        return $key === null ? $name : $name.' #'.$key;
    }
}
