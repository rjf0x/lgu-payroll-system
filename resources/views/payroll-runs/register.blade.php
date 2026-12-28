@extends('layouts.app')

@section('title', 'Payroll Register')
@section('heading', 'Payroll Register · '.$run->payrollPeriod->period_name.' #'.$run->run_number)

@section('content')
    <x-report-scope :run="$run" :organization-name="$systemSettings['organization_name']" />
    <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">{{ $run->details->count() }} employee(s) · monthly payroll register.</p>
        <div class="flex flex-wrap gap-3">
            <x-button icon="back" variant="secondary" href="{{ route('payroll-runs.show', $run) }}">Back to run</x-button>
            <x-button icon="document" variant="secondary" href="{{ route('payroll-runs.payslips', $run) }}">Payslips</x-button>
            @can('reports.export')
                <x-button icon="download" variant="primary" href="{{ route('payroll-runs.register.download', $run) }}">Save as PDF</x-button>
            @endcan
        </div>
    </div>

    <div class="register-print min-w-0">
        @isset($reportNotes)
            <p class="no-print mb-3 max-w-3xl text-sm text-muted">{{ $reportNotes }}</p>
        @endisset
        <x-table label="Payroll Register records" class="ui-table-register">
            <thead class="bg-canvas uppercase tracking-wide text-muted">
                <tr class="register-title">
                    <th colspan="{{ count($headers) }}">@include('payroll-runs._register-title')</th>
                </tr>
                <tr class="register-groups no-print">
                    @foreach ($columnGroups as $group)
                        <th scope="colgroup" colspan="{{ $group['span'] }}">
                            @if ($group['label'] === '') <span class="sr-only">Employee</span> @else <span class="register-group-label">{{ $group['label'] }}</span> @endif
                        </th>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col" class="px-3 py-3 {{ $loop->index < 4 ? 'text-left' : 'text-right tabular-nums' }} {{ $loop->index === 2 ? 'ui-table-primary' : '' }}">{{ $headings[$loop->index]['name'] }}@if ($headings[$loop->index]['showsIdentifier']){{ $headings[$loop->index]['identifier'] }}@endif</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td class="px-3 py-2 {{ $loop->index < 4 ? 'text-left' : 'text-right font-mono tabular-nums' }} {{ $loop->index === 2 ? 'ui-table-primary' : '' }}">
                                {{ is_float($cell) ? number_format($cell, 2) : $cell }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headers) }}" class="px-3 py-8 text-center text-muted">No payroll details.</td></tr>
                @endforelse
            </tbody>
            @if (! empty($rows))
                <tfoot class="bg-panel-hover font-semibold">
                    <tr>
                        @foreach ($totals as $cell)
                            <td class="px-3 py-3 {{ $loop->index < 4 ? 'text-left' : 'text-right font-mono tabular-nums' }} {{ $loop->index === 2 ? 'ui-table-primary' : '' }}">
                                {{ is_float($cell) ? number_format($cell, 2) : $cell }}@if ($loop->index === 2)<span class="no-print">Total</span>@endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </x-table>
    </div>
@endsection

@push('print-styles')
    <style>
        .register-title { display: none; }

        @media print {
            /* No top or bottom page margin leaves the browser no room for its own title and address. */
            @page { size: 13in 8.5in; margin: 0 6mm; }

            /* Stands in for the page margin, repeated on every page. */
            .register-print { padding: 8mm 0; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
            .register-title { display: table-row; }
            .register-print .ui-table thead .register-groups { display: none; }
            .register-print .ui-table thead .register-title th {
                border-width: 0 0 0.5pt;
                padding: 0 0 3mm;
                font-size: 13pt;
                background: white !important;
            }

            /* Only the register table goes to paper. */
            .app-header, [data-page-content] > :not(.register-print) { display: none !important; }

            .register-print .ui-table-scroll { border: 0; border-radius: 0; padding: 0 0.5pt; }
            .register-print .ui-table { font-family: var(--font-sans); font-size: 6pt; line-height: 1.2; font-variant-numeric: tabular-nums; }
            .register-print .ui-table :is(th, td) {
                border: 0.5pt solid #475569;
                padding: 1.2mm 0.4mm;
                font-family: inherit;
                font-size: inherit;
                vertical-align: middle;
                overflow-wrap: normal;
                word-break: normal;
            }
            .register-print .ui-table th { font-weight: 700; letter-spacing: normal; text-transform: none; text-align: center; }
            .register-print .ui-table thead .register-title .register-title-meta { font-size: 8pt; font-weight: 400; margin-top: 1mm; }
            .register-print .ui-table thead .register-title .register-not-final { font-size: 9pt; font-weight: 700; }
            .register-print .ui-table th:is(:first-child, :nth-child(4)) { width: 16mm; }
            .register-print .ui-table th:nth-child(3) { width: 20mm; }
            .register-print .ui-table td.text-right,
            .register-print .ui-table td:nth-child(2) { white-space: nowrap !important; }
            .register-print .ui-table tfoot td { border-top: 1.5pt solid black; font-weight: 700; }
            .register-print .ui-table :is(thead th, tfoot td) {
                background: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
@endpush
