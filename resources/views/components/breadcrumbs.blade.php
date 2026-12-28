@php
    $routeName = request()->route()?->getName();
    $resource = explode('.', $routeName ?? '')[0];
    $parentResource = match ($resource) {
        'payroll-details', 'payslips' => 'payroll-runs',
        'blockchain-anchors' => 'blockchain',
        default => $resource,
    };
    $parentRoute = $parentResource.'.index';
    $hasParent = $routeName !== $parentRoute && \Illuminate\Support\Facades\Route::has($parentRoute);
    $parentLabel = match ($parentResource) {
        'payroll-runs' => 'Monthly Payroll',
        'audit-logs' => 'Audit trail',
        'blockchain' => 'Payroll Verification',
        default => \Illuminate\Support\Str::headline($parentResource),
    };
    $run = request()->route('payroll_run');
    $run = $run instanceof \App\Models\PayrollRun && $run->payrollPeriod ? $run : null;
    $runLabel = $run ? $run->payrollPeriod->period_name.' · Run #'.$run->run_number : null;
@endphp

@if ($routeName !== 'dashboard')
    <nav aria-label="Breadcrumb" class="ui-breadcrumbs mb-5 text-base text-muted sm:text-[22px]">
        <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <li><a href="{{ route('dashboard') }}" class="font-semibold text-brand hover:underline">Dashboard</a></li>
            @if ($hasParent)
                <li aria-hidden="true" class="text-muted">/</li>
                <li><a href="{{ route($parentRoute) }}" class="font-semibold text-brand hover:underline">{{ $parentLabel }}</a></li>
            @endif
            <li aria-hidden="true" class="text-muted">/</li>
            @if ($run && $routeName !== 'payroll-runs.show')
                <li><a href="{{ route('payroll-runs.show', $run) }}" class="font-semibold text-brand hover:underline">{{ $runLabel }}</a></li>
                <li aria-hidden="true" class="text-muted">/</li>
            @endif
            <li aria-current="page">@if ($routeName === 'payroll-runs.show' && $run){{ $runLabel }}@else @yield('title', 'Current page')@endif</li>
        </ol>
    </nav>
@endif
