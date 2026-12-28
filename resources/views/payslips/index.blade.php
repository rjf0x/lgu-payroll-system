@extends('layouts.app')

@section('title', 'Payslips')
@section('heading', 'Payslips · '.$run->payrollPeriod->period_name.' #'.$run->run_number)

@section('content')
    @php
        $published = $run->details->filter(fn ($detail) => $detail->payslip?->isViewableFor($run) === true);
        $allPublished = $run->details->isNotEmpty() && $published->count() === $run->details->count();
        $hasPublished = $published->isNotEmpty();
    @endphp
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        @if ($allPublished)
            <p class="text-sm font-semibold text-success">All {{ $published->count() }} payslips published · <x-local-time :value="$published->max(fn ($detail) => $detail->payslip->published_at)" /></p>
        @else
            <p class="text-sm text-muted">{{ $canGenerate ? 'Generation publishes payslips immediately.' : 'Payslips can be generated once this payroll run is finalized.' }}</p>
        @endif
        <div class="flex flex-wrap gap-3">
            <x-button icon="back" variant="secondary" href="{{ route('payroll-runs.show', $run) }}">Back to run</x-button>
            @if ($canPrint)
                <x-button icon="print" variant="secondary" href="{{ route('payroll-runs.payslips.print', $run) }}">Print all (2 per sheet)</x-button>
            @endif
            @can('reports.generate')
                <form method="POST" action="{{ route('payroll-runs.payslips.generate', $run) }}" data-submit-feedback
                    @if ($canGenerate && ! $allPublished)
                        data-confirm data-confirm-title="Publish payslips?" data-confirm-label="Generate and publish"
                        data-confirm-description="Payslips are published as soon as they are generated."
                        data-confirm-context="{{ $run->payrollPeriod->period_name.' · Run #'.$run->run_number.' · '.($run->details->count() - $published->count()).' payslip(s) to publish' }}"
                        onsubmit="return window.payrollConfirmationReady || confirm(this.dataset.confirmDescription + '\n' + this.dataset.confirmContext)"
                    @endif
                >
                    @csrf
                    <x-button icon="document" type="submit" :disabled="! $canGenerate" :variant="$allPublished ? 'secondary' : 'primary'">
                        Generate and publish payslips
                    </x-button>
                </form>
            @endcan
        </div>
    </div>

    <div class="min-w-0">
        <x-table label="Payslips records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Employee</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Net Pay (PHP)</th>
                    <th scope="col" class="px-4 py-3 text-left">Payslip No.</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    @if ($hasPublished)
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($run->details as $detail)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">{{ $detail->employee_name_snapshot }}</td>
                        <td class="px-4 py-3 text-right"><x-money :value="$detail->net_pay" /></td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $detail->payslip?->payslip_number ?? '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if ($detail->payslip)
                                <x-status :value="$detail->payslip->isViewableFor($run) ? 'PUBLISHED' : 'WITHDRAWN'" />
                            @else
                                <span class="text-xs text-muted">Not generated</span>
                            @endif
                        </td>
                        @if ($hasPublished)
                            <td class="px-4 py-3 text-right ui-table-actions">
                                @if ($detail->payslip?->isViewableFor($run))
                                    <x-button icon="view" class="ui-button-compact" :href="route('payslips.show', $detail->payslip)" :aria-label="'View payslip for '.$detail->employee_name_snapshot" :title="'View payslip for '.$detail->employee_name_snapshot">View</x-button>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-semibold">
                    <th scope="row" class="px-4 py-3 text-left ui-table-primary">Total ({{ $run->details->count() }} {{ \Illuminate\Support\Str::plural('employee', $run->details->count()) }})</th>
                    <td class="px-4 py-3 text-right"><x-money :value="$run->details->sum('net_pay')" /></td>
                    <td colspan="2"></td>
                    @if ($hasPublished)
                        <td class="ui-table-actions"></td>
                    @endif
                </tr>
            </tfoot>
        </x-table>
    </div>
@endsection
