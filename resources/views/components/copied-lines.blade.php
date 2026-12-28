@props(['detail'])

@php
    /* Until this period's inputs are confirmed, anything not generated from an assignment came from an earlier run. */
    $copied = collect();
    if ($detail->input_confirmed_at === null) {
        $copied = $detail->earnings->toBase()->where('from_assignment', false)
            ->map(fn ($line): array => [$line->earning_name_snapshot, $line->amount])
            ->concat($detail->deductions->toBase()->where('from_assignment', false)
                ->reject(fn ($line): bool => (bool) $line->deductionType?->is_statutory)
                ->map(fn ($line): array => [$line->deduction_name_snapshot, $line->amount]))
            ->when((float) $detail->lbp_loan_deduction > 0, fn ($lines) => $lines->push(['LBP loan', $detail->lbp_loan_deduction]))
            ->map(fn (array $line): string => $line[0].' ₱'.number_format((float) $line[1], 2));
    }
@endphp

@if ($copied->isNotEmpty())
    <div {{ $attributes->class('whitespace-normal text-sm text-warning-ink') }}>Copied from an earlier run, check: {{ $copied->implode(', ') }}</div>
@endif
