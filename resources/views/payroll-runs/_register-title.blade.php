{{-- Identifies a printed register: repeated with the column headings on every page. --}}
<div class="register-organization">{{ $systemSettings['organization_name'] }}</div>
<div class="register-title-meta">Payroll Register · {{ $run->payrollPeriod->period_name }} · Run #{{ $run->run_number }}</div>
<div class="register-title-meta">Coverage {{ $run->payrollPeriod->start_date?->format('M d, Y') }} – {{ $run->payrollPeriod->end_date?->format('M d, Y') }} · Pay date {{ $run->payrollPeriod->pay_date?->format('M d, Y') }} · Status: {{ \Illuminate\Support\Str::headline(strtolower($run->status)) }} · Generated <x-local-time :value="now()" show-timezone /> · Amounts in PHP</div>
@if ($run->status !== 'FINALIZED')
    <div class="register-title-meta register-not-final">NOT FINAL: working copy. Figures may change until this payroll run is finalized.</div>
@endif
