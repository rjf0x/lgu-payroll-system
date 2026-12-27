@extends('layouts.print')

@section('title', 'Payslip')

@section('content')
    @php($detail = $payslip->payrollDetail)
    @php($period = $detail->payrollRun->payrollPeriod)

    <div class="border-b border-line pb-4 text-center">
        <div class="text-sm font-semibold text-brand">Payroll statement · Amounts in PHP</div>
        <h1 class="mt-1 text-xl font-bold">Employee Payslip</h1>
        @unless ($isPublished)
            <p class="text-sm font-semibold">PREVIEW — This payslip has not been published for finalized payroll.</p>
        @endunless
        <p class="text-sm text-muted">{{ $period->period_name }} · Pay date {{ $period->pay_date?->format('M d, Y') }}</p>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 print:grid-cols-2">
        <div>
            <div class="text-xs uppercase tracking-wide text-muted">Employee</div>
            <div class="font-semibold">{{ $detail->employee_name_snapshot }}</div>
            <div class="text-muted">{{ $detail->employee_number_snapshot }}</div>
        </div>
        <div class="break-words sm:text-right print:text-right">
            <div class="text-xs uppercase tracking-wide text-muted">Payslip No.</div>
            <div class="font-mono text-xs">{{ $payslip->payslip_number }}</div>
            <div class="text-muted">{{ $detail->position_snapshot }}</div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 text-sm sm:grid-cols-2 print:grid-cols-2">
        <div class="min-w-0">
            <h2 class="mb-2 border-b border-line pb-1 text-xs font-bold uppercase tracking-wide text-navy">Earnings</h2>
            <div role="region" aria-label="Payslip earnings" tabindex="0" class="min-w-0 max-w-full overflow-x-auto print:overflow-visible">
                <table class="w-full min-w-80 print:min-w-0">
                    <caption class="sr-only">Payslip earnings in PHP</caption>
                    <tbody>
                        <tr><td class="py-1">Basic Pay</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $detail->basic_pay, 2) }}</td></tr>
                        @foreach ($detail->earnings as $earning)
                            <tr><td class="py-1">{{ $register->label($earning) }}</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $earning->amount, 2) }}</td></tr>
                        @endforeach
                        <tr class="border-t border-line font-semibold"><td class="py-1">Gross / Total Compensation</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $detail->gross_pay, 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="min-w-0">
            <h2 class="mb-2 border-b border-line pb-1 text-xs font-bold uppercase tracking-wide text-navy">Deductions</h2>
            <div role="region" aria-label="Payslip deductions" tabindex="0" class="min-w-0 max-w-full overflow-x-auto print:overflow-visible">
                <table class="w-full min-w-80 print:min-w-0">
                    <caption class="sr-only">Payslip deductions in PHP</caption>
                    <tbody>
                        @foreach ($detail->deductions as $deduction)
                            <tr><td class="py-1">{{ $register->label($deduction) }}</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $deduction->amount, 2) }}</td></tr>
                        @endforeach
                        <tr class="border-t border-line font-semibold"><td class="py-1">Total Deductions</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $detail->total_deductions, 2) }}</td></tr>
                        <tr><td class="py-1">NTHP Before LBP</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $detail->nthp_before_lbp, 2) }}</td></tr>
                        <tr><td class="py-1">LBP Loan Deduction</td><td class="py-1 font-mono text-right tabular-nums">{{ number_format((float) $detail->lbp_loan_deduction, 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6 flex items-center justify-between rounded-lg bg-brand-soft px-4 py-3 text-navy">
        <span class="text-sm font-semibold text-brand">Net Take-Home Pay</span>
        <span class="font-mono text-lg font-bold text-brand">₱{{ number_format((float) $detail->net_pay, 2) }}</span>
    </div>

    @if ($detail->employerContributions->isNotEmpty())
        <div class="mt-6 text-xs text-muted">
            <span class="font-semibold uppercase tracking-wide">Employer contributions (not deducted):</span>
            @foreach ($detail->employerContributions as $contribution)
                {{ $register->label($contribution) }} ₱{{ number_format((float) $contribution->amount, 2) }}@if (! $loop->last) · @endif
            @endforeach
        </div>
    @endif

    <p class="mt-8 text-center text-xs text-muted">
        Generated <x-local-time :value="$payslip->generated_at" /> · Status: {{ $isPublished ? 'PUBLISHED' : 'PREVIEW' }}
        @if ($isPublished)
            · Published <x-local-time :value="$payslip->published_at" />
        @endif
    </p>
@endsection
