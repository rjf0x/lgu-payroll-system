<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payroll Register · {{ $run->payrollPeriod->period_name }} #{{ $run->run_number }}</title>
    <style>
        @page { margin: {{ $margin }}pt; }
        body { margin: 0; font-family: {{ $font }}; font-size: {{ $fontSize }}pt; line-height: 1.1; color: black; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #475569; padding: {{ $fontSize / 2 }}pt {{ $fontSize * $cellPadding }}pt; vertical-align: middle; }
        th { background: #e2e8f0; text-align: center; }
        .title th { border-width: 0 0 0.5pt; background: white; font-size: 12pt; padding: 0 0 6pt; }
        .register-title-meta { font-size: 8pt; font-weight: normal; margin-top: 2pt; }
        .register-not-final { font-size: 9pt; font-weight: bold; }
        .number { text-align: right; white-space: nowrap; }
        .employee-number { white-space: nowrap; }
        .totals td { background: #e2e8f0; border-top: 1.5pt solid black; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr class="title">
                <th colspan="{{ count($headings) }}">@include('payroll-runs._register-title')</th>
            </tr>
            <tr>
                @foreach ($headings as $heading)
                    <th @if (isset($minColumnEms[$loop->index])) style="width: {{ $minColumnEms[$loop->index] * $fontSize }}pt" @endif>{{ $heading['name'] }}@if ($heading['showsIdentifier']){{ $heading['identifier'] }}@endif</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td @class(['number' => $loop->index >= 4, 'employee-number' => $loop->index === 1])>{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">No payroll details.</td></tr>
            @endforelse
            @if (! empty($rows))
                {{-- A body row, not a table footer, so the totals appear once at the end. --}}
                <tr class="totals">
                    @foreach ($totals as $cell)
                        <td @class(['number' => $loop->index >= 4])>{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
