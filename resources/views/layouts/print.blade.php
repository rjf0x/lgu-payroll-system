<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Print') | {{ $systemSettings['system_name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Two payslips per A4 portrait sheet, one in each half. Declared after the app styles to override their page margin. --}}
    <style>
        @media screen {
            .payslip-slot + .payslip-slot { margin-top: 2rem; padding-top: 2rem; border-top: 1px dashed var(--color-line); }
        }
        @media print {
            @page { size: A4 portrait; margin: 0; }
            .no-print { display: none !important; }
            /* A payslip too long for its half grows and pushes the next one to a new sheet. */
            .payslip-slot { box-sizing: border-box; min-height: 148mm; padding: 7mm 8mm; break-inside: avoid; }
            .payslip-slot:nth-of-type(even) { border-top: 1px dashed #999; }
        }
    </style>
</head>
<body class="bg-canvas font-sans text-ink antialiased">
    <div class="no-print mx-auto flex max-w-3xl items-center flex-wrap justify-between gap-2 px-4 sm:px-6 py-4">
        <x-button icon="back" :href="route('payroll-runs.payslips', $run)">Back to payslips</x-button>
        <x-button icon="print" onclick="window.print()" variant="accent">Print or save as PDF</x-button>
    </div>

    <x-page-loader class="mx-auto max-w-3xl px-4" />
    <main data-page-content class="print-document mx-auto my-4 min-w-0 max-w-3xl bg-white p-4 shadow-sm sm:p-8">
        @yield('content')
    </main>
</body>
</html>
