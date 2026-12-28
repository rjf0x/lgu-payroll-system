@php
    $detail = $payslip->payrollDetail;
    $period = $detail->payrollRun->payrollPeriod;
    $quincena = $detail->quincenaNetPay();
    $money = fn (string|float|null $amount): string => number_format((float) $amount, 2);
    // Identifiers are printed only when two saved components would otherwise share a name.
    $names = fn ($lines) => array_map(
        fn (array $heading): string => $heading['showsIdentifier'] ? $heading['name'].$heading['identifier'] : $heading['name'],
        $register->headings($lines->map(fn ($line) => $register->label($line))->values()->all()),
    );
    $earningNames = $names($detail->earnings);
    $deductionNames = $names($detail->deductions);
    $contributionNames = $names($detail->employerContributions);
    $labelCell = 'pr-2 text-left font-normal';
    $amountCell = 'whitespace-nowrap text-right align-top tabular-nums';
    $sectionHeading = 'border-b border-black pb-0.5 font-sans text-[8pt] font-bold uppercase tracking-wide text-black';
@endphp

<div class="payslip-slot">
    <article class="text-[8pt] leading-tight text-black">
        <div class="break-words text-center">
            <p class="font-serif text-[12pt] font-bold uppercase">{{ $systemSettings['organization_name'] }}</p>
            @if ($systemSettings['organization_address'])
                <p class="font-serif">{{ $systemSettings['organization_address'] }}</p>
            @endif
            <h1 class="mt-1 font-serif text-[10pt] font-bold tracking-[0.2em] text-black">PAYROLL PAYMENT SLIP</h1>
        </div>

        <dl class="mt-1.5 grid grid-cols-[auto_minmax(0,1fr)_auto_auto] gap-x-3 gap-y-0.5 border-y border-black py-1">
            <dt>Payroll Period:</dt>
            <dd class="font-semibold">{{ $period->period_name }} ({{ $period->start_date->format('M d') }} – {{ $period->end_date->format('M d, Y') }})</dd>
            <dt>Payslip No.:</dt>
            <dd class="text-right">{{ $payslip->payslip_number }}</dd>
            <dt>Name:</dt>
            <dd class="break-words text-[9pt] font-bold uppercase">{{ $detail->employee_name_snapshot }}</dd>
            <dt>Employee No.:</dt>
            <dd class="text-right">{{ $detail->employee_number_snapshot }}</dd>
            <dt>Position:</dt>
            <dd class="break-words">{{ $detail->position_snapshot }}</dd>
            <dt>Pay Date:</dt>
            <dd class="text-right">{{ $period->pay_date?->format('M d, Y') }}</dd>
        </dl>

        <div class="mt-1.5 grid grid-cols-1 gap-x-8 gap-y-2 sm:grid-cols-2 print:grid-cols-2">
            <section class="flex min-w-0 flex-col">
                <h2 class="{{ $sectionHeading }}">Earnings</h2>
                <table class="w-full text-[7.5pt] leading-[1.2]">
                    <caption class="sr-only">Payslip earnings in PHP</caption>
                    <tbody>
                        <tr><th scope="row" class="{{ $labelCell }}">Salary (Basic)</th><td class="{{ $amountCell }}">{{ $money($detail->basic_pay) }}</td></tr>
                        @foreach ($detail->earnings->values() as $index => $earning)
                            <tr><th scope="row" class="{{ $labelCell }}">{{ $earningNames[$index] }}</th><td class="{{ $amountCell }}">{{ $money($earning->amount) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-auto flex justify-between gap-2 border-t border-black pt-0.5 text-[9pt] font-bold uppercase">
                    <span>Amount Accrued</span><span class="tabular-nums">{{ $money($detail->gross_pay) }}</span>
                </p>
            </section>

            <section class="flex min-w-0 flex-col">
                <h2 class="{{ $sectionHeading }}">Deductions</h2>
                <table class="w-full text-[7.5pt] leading-[1.2]">
                    <caption class="sr-only">Payslip deductions in PHP</caption>
                    <tbody>
                        @foreach ($detail->deductions->values() as $index => $deduction)
                            <tr><th scope="row" class="{{ $labelCell }}">{{ $deductionNames[$index] }}</th><td class="{{ $amountCell }}">{{ $money($deduction->amount) }}</td></tr>
                        @endforeach
                        <tr><th scope="row" class="{{ $labelCell }}">LBP Loan</th><td class="{{ $amountCell }}">{{ $money($detail->lbp_loan_deduction) }}</td></tr>
                    </tbody>
                </table>
                <p class="mt-auto flex justify-between gap-2 border-t border-black pt-0.5 text-[9pt] font-bold uppercase">
                    <span>Total Deductions</span><span class="tabular-nums">{{ $money((float) $detail->total_deductions + (float) $detail->lbp_loan_deduction) }}</span>
                </p>
            </section>
        </div>

        <div class="print-keep mt-1.5 border-y-[3px] border-double border-black py-1">
            <p class="flex justify-between gap-2 text-[10pt] font-bold uppercase">
                <span>Net Pay</span><span class="tabular-nums">₱{{ $money($detail->net_pay) }}</span>
            </p>
            <dl class="mt-0.5 grid grid-cols-2 gap-x-8">
                <div class="flex justify-between gap-2"><dt>First Quincena</dt><dd class="font-semibold tabular-nums">{{ $money($quincena['first']) }}</dd></div>
                <div class="flex justify-between gap-2"><dt>Last Quincena</dt><dd class="font-semibold tabular-nums">{{ $money($quincena['last']) }}</dd></div>
            </dl>
        </div>

        <footer class="print-keep mt-1.5 flex items-end justify-between gap-6">
            <div class="min-w-0 text-[6.5pt]">
                @if ($detail->employerContributions->isNotEmpty())
                    <p>
                        Employer share (not deducted):
                        @foreach ($detail->employerContributions->values() as $index => $contribution)
                            {{ $contributionNames[$index] }} {{ $money($contribution->amount) }}@if (! $loop->last); @endif
                        @endforeach
                    </p>
                @endif
                <p class="mt-0.5">
                    Generated <x-local-time :value="$payslip->generated_at" /> · Status: PUBLISHED · Published <x-local-time :value="$payslip->published_at" />
                </p>
            </div>
            <div class="w-56 shrink-0 break-words text-center">
                <p class="text-left">Certified correct:</p>
                <p class="mt-4 min-h-3 border-b border-black text-[9pt] font-bold uppercase">{{ $systemSettings['payslip_signatory_name'] }}</p>
                <p>{{ $systemSettings['payslip_signatory_name'] ? 'Authorized Officer' : 'Signature over printed name' }}</p>
                <p class="font-semibold">{{ $systemSettings['payslip_signatory_designation'] ?: 'Designation: ______________________' }}</p>
            </div>
        </footer>
    </article>
</div>
